<?php

use App\Domain\Orders\Actions\CancelOrder;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Enums\PaymentStatus;
use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Actions\ConfirmPayment;
use App\Domain\Payments\Actions\RecordRefund;
use App\Domain\Payments\Actions\RejectBankProof;
use App\Domain\Payments\Actions\StartBankTransfer;
use App\Domain\Payments\Actions\StartOnlinePayment;
use App\Domain\Payments\Actions\SubmitBankProof;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Exceptions\PaymentException;
use App\Domain\Payments\Gateways\SandboxGateway;
use App\Domain\Payments\Gateways\SignatureScheme;
use App\Domain\Payments\Models\Invoice;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Models\PaymentTransaction;
use App\Domain\Payments\Models\PaymentWebhookEvent;
use App\Livewire\Account\OrderPayments;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\FinanceRoleSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([CurrencySeeder::class, RoleSeeder::class, FinanceRoleSeeder::class]);
    Storage::fake(config('commerce.documents_disk'));

    config([
        'payments.online_provider' => 'sandbox',
        'payments.providers.sandbox.webhook_secret' => 'test-secret',
        'payments.bank_transfer.accounts' => ['*' => ['account_name' => 'Yinjiang Test', 'bank_name' => 'Test Bank', 'account_number' => '123', 'swift' => 'TESTXXXX']],
    ]);
});

/** Sends a sandbox webhook for a payment, signed the way the real endpoint expects. */
function sandboxEvent($test, Payment $payment, array $override = [], ?string $signature = null)
{
    $payload = json_encode(array_replace([
        'id' => 'evt_' . uniqid(), 'type' => 'payment_succeeded', 'payment_id' => $payment->public_id,
        'reference' => $payment->provider_reference, 'amount_minor' => $payment->amount_minor, 'currency' => $payment->currency,
    ], $override));

    $signature ??= SignatureScheme::sign($payload, 'test-secret');

    return [$test->call('POST', '/webhooks/payments/sandbox', [], [], [], [
        'HTTP_X_SANDBOX_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json',
    ], $payload), $payload];
}

function onlinePayment(?Order $order = null): array
{
    [$order, , $user] = $order ? [$order, null, $order->user] : placedOrder(quantity: 1);
    [$payment] = app(StartOnlinePayment::class)->handle($order, $user);

    return [$payment, $order, $user];
}

it('starts an online payment for exactly the amount due and holds stock until the link expires', function () {
    [$order, , $user] = placedOrder(quantity: 1);

    [$payment, $session] = app(StartOnlinePayment::class)->handle($order, $user);

    expect($payment->status)->toBe(PaymentRecordStatus::Pending)
        ->and($payment->amount_minor)->toEqual(1399)
        ->and($payment->provider_reference)->toBe($session->reference)
        ->and($order->fresh()->reservation_expires_at->gte($session->expiresAt))->toBeTrue();
});

it('marks a payment paid only on a validly signed webhook, and starts the order', function () {
    [$payment, $order] = onlinePayment();

    [$response] = sandboxEvent($this, $payment);
    $response->assertOk();

    expect($payment->fresh()->status)->toBe(PaymentRecordStatus::Paid)
        ->and($payment->fresh()->received_minor)->toEqual(1399)
        ->and($order->fresh()->status)->toBe(OrderStatus::Processing)
        ->and($order->fresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and($order->fresh()->reservation_expires_at)->toBeNull()
        ->and(Invoice::where('order_id', $order->id)->count())->toBe(1);
});

it('rejects a webhook with a bad signature and changes nothing', function () {
    [$payment, $order] = onlinePayment();

    [$response] = sandboxEvent($this, $payment, signature: 't=' . time() . ',v1=' . str_repeat('0', 64));
    $response->assertStatus(400);

    expect($payment->fresh()->status)->toBe(PaymentRecordStatus::Pending)
        ->and($order->fresh()->status)->toBe(OrderStatus::PendingPayment)
        ->and(PaymentWebhookEvent::count())->toBe(0);
});

it('rejects a webhook whose timestamp is too old (replay protection)', function () {
    [$payment] = onlinePayment();
    $payload = json_encode(['id' => 'evt_old', 'type' => 'payment_succeeded', 'payment_id' => $payment->public_id, 'amount_minor' => $payment->amount_minor, 'currency' => 'USD']);

    $response = $this->call('POST', '/webhooks/payments/sandbox', [], [], [], [
        'HTTP_X_SANDBOX_SIGNATURE' => SignatureScheme::sign($payload, 'test-secret', time() - 3600),
    ], $payload);

    $response->assertStatus(400);
    expect($payment->fresh()->status)->toBe(PaymentRecordStatus::Pending);
});

it('processes a delivered event once, however many times the provider repeats it', function () {
    [$payment, $order] = onlinePayment();

    [$first, $payload] = sandboxEvent($this, $payment, ['id' => 'evt_same']);
    $second = $this->call('POST', '/webhooks/payments/sandbox', [], [], [], [
        'HTTP_X_SANDBOX_SIGNATURE' => SignatureScheme::sign($payload, 'test-secret'),
    ], $payload);

    $first->assertOk();
    $second->assertOk();

    expect(PaymentWebhookEvent::where('event_id', 'evt_same')->count())->toBe(1)
        ->and(PaymentTransaction::where('payment_id', $payment->id)->count())->toBe(1)
        ->and(Invoice::count())->toBe(1)
        ->and($order->fresh()->history->where('to_status', 'processing')->count())->toBe(1);
});

it('never marks a payment paid when the amount in the event does not match', function () {
    [$payment, $order] = onlinePayment();

    sandboxEvent($this, $payment, ['amount_minor' => $payment->amount_minor - 1])[0]->assertOk();

    expect($payment->fresh()->status)->toBe(PaymentRecordStatus::Failed)
        ->and($payment->fresh()->failure_reason)->toContain('amount mismatch')
        ->and($order->fresh()->status)->toBe(OrderStatus::PendingPayment);
});

it('records a failed payment from the provider and leaves the order payable', function () {
    [$payment, $order, $user] = onlinePayment();

    sandboxEvent($this, $payment, ['type' => 'payment_failed'])[0]->assertOk();

    expect($payment->fresh()->status)->toBe(PaymentRecordStatus::Failed);

    [$retry] = app(StartOnlinePayment::class)->handle($order->fresh(), $user);
    expect($retry->id)->not->toBe($payment->id);
});

it('acknowledges events for unknown payments without error', function () {
    $payload = json_encode(['id' => 'evt_x', 'type' => 'payment_succeeded', 'payment_id' => 'nope', 'amount_minor' => 1, 'currency' => 'USD']);

    $this->call('POST', '/webhooks/payments/sandbox', [], [], [], [
        'HTTP_X_SANDBOX_SIGNATURE' => SignatureScheme::sign($payload, 'test-secret'),
    ], $payload)->assertOk();
});

it('returns 404 for an unknown provider', function () {
    $this->postJson('/webhooks/payments/nobody', [])->assertNotFound();
});

it('does not let one customer pay for another customers order', function () {
    [$order] = placedOrder();

    app(StartOnlinePayment::class)->handle($order, User::factory()->create());
})->throws(PaymentException::class);

it('refuses to pay an order that is already fully paid', function () {
    [$payment, $order, $user] = onlinePayment();
    sandboxEvent($this, $payment);

    app(StartOnlinePayment::class)->handle($order->fresh(), $user);
})->throws(PaymentException::class);

it('keeps the sandbox gateway out of production', function () {
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => app(SandboxGateway::class))->toThrow(PaymentException::class);
});

it('creates a Stripe checkout for the exact amount and verifies Stripe-style signatures', function () {
    config([
        'payments.online_provider' => 'stripe',
        'payments.providers.stripe.secret_key' => 'sk_test_x',
        'payments.providers.stripe.webhook_secret' => 'whsec_test',
    ]);

    $stripeSession = 0;

    Http::fake([
        'api.stripe.com/*' => function () use (&$stripeSession) {
            $id = 'cs_test_' . ++$stripeSession;

            return Http::response([
                'id' => $id,
                'url' => 'https://checkout.stripe.test/c/' . $id,
                'expires_at' => time() + 3600,
            ]);
        },
    ]);

    [$order, , $user] = placedOrder(quantity: 1);
    [$payment, $session] = app(StartOnlinePayment::class)->handle($order, $user);

    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/v1/checkout/sessions')
        && (int) $r['line_items'][0]['price_data']['unit_amount'] === 1399
        && $r['line_items'][0]['price_data']['currency'] === 'usd'
        && $r['metadata']['payment_id'] === $payment->public_id);

    expect($session->url)->toBe('https://checkout.stripe.test/c/cs_test_1');

    $payload = json_encode([
        'id' => 'evt_stripe_1', 'type' => 'checkout.session.completed',
        'data' => ['object' => ['id' => 'cs_test_1', 'payment_status' => 'paid', 'amount_total' => 1399, 'currency' => 'usd', 'metadata' => ['payment_id' => $payment->public_id]]],
    ]);

    $this->call('POST', '/webhooks/payments/stripe', [], [], [], [
        'HTTP_STRIPE_SIGNATURE' => SignatureScheme::sign($payload, 'whsec_test'),
    ], $payload)->assertOk();

    expect($payment->fresh()->status)->toBe(PaymentRecordStatus::Paid);

    // A completed session whose money is not collected yet (delayed method) must NOT count as paid.
    [$order2, , $user2] = placedOrder(quantity: 1);
    [$payment2] = app(StartOnlinePayment::class)->handle($order2, $user2);
    $unpaid = json_encode([
        'id' => 'evt_stripe_2', 'type' => 'checkout.session.completed',
        'data' => ['object' => ['id' => 'cs_test_2', 'payment_status' => 'unpaid', 'amount_total' => 1399, 'currency' => 'usd', 'metadata' => ['payment_id' => $payment2->public_id]]],
    ]);

    $this->call('POST', '/webhooks/payments/stripe', [], [], [], [
        'HTTP_STRIPE_SIGNATURE' => SignatureScheme::sign($unpaid, 'whsec_test'),
    ], $unpaid)->assertOk();

    expect($payment2->fresh()->status)->toBe(PaymentRecordStatus::Pending);
});

it('rejects Stripe webhooks signed with the wrong secret', function () {
    config(['payments.providers.stripe.webhook_secret' => 'whsec_test']);
    $payload = json_encode(['id' => 'evt_bad', 'type' => 'checkout.session.completed', 'data' => ['object' => []]]);

    $this->call('POST', '/webhooks/payments/stripe', [], [], [], [
        'HTTP_STRIPE_SIGNATURE' => SignatureScheme::sign($payload, 'someone-elses-secret'),
    ], $payload)->assertStatus(400);
});

it('starts a bank transfer, reuses the open instruction and extends the stock hold', function () {
    [$order, , $user] = placedOrder(quantity: 1);
    $before = $order->fresh()->reservation_expires_at;

    $first = app(StartBankTransfer::class)->handle($order, $user);
    $again = app(StartBankTransfer::class)->handle($order->fresh(), $user);

    expect($again->id)->toBe($first->id)
        ->and(Payment::count())->toBe(1)
        ->and($order->fresh()->reservation_expires_at->gt($before))->toBeTrue();
});

it('moves a bank payment to processing on proof upload and NEVER to paid', function () {
    [$order, , $user] = placedOrder(quantity: 1);
    $payment = app(StartBankTransfer::class)->handle($order, $user);

    app(SubmitBankProof::class)->handle($payment, $user, UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf'));

    expect($payment->fresh()->status)->toBe(PaymentRecordStatus::Processing)
        ->and($order->fresh()->payment_status)->toBe(PaymentStatus::Processing)
        ->and($order->fresh()->status)->toBe(OrderStatus::PendingPayment)
        ->and(Invoice::count())->toBe(0);

    Storage::disk(config('commerce.documents_disk'))->assertExists($payment->proofs()->first()->path);
});

it('rejects proof files of the wrong type', function () {
    [$order, , $user] = placedOrder(quantity: 1);
    $payment = app(StartBankTransfer::class)->handle($order, $user);

    app(SubmitBankProof::class)->handle($payment, $user, UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'));
})->throws(PaymentException::class);

it('keeps stock held while a proof awaits verification, but releases an unpaid order that expires', function () {
    [$order, , $user] = placedOrder(quantity: 1);
    [$other, , $otherUser] = placedOrder(quantity: 1);

    $payment = app(StartBankTransfer::class)->handle($order, $user);
    app(SubmitBankProof::class)->handle($payment, $user, UploadedFile::fake()->create('r.pdf', 50, 'application/pdf'));

    $order->update(['reservation_expires_at' => now()->subMinute()]);
    $other->update(['reservation_expires_at' => now()->subMinute()]);

    $this->artisan('orders:release-expired')->assertSuccessful();

    expect($order->fresh()->status)->toBe(OrderStatus::PendingPayment)   // proof awaiting verification
        ->and($other->fresh()->status)->toBe(OrderStatus::Cancelled);    // nothing submitted
});

it('lets only finance mark a bank transfer as paid', function () {
    [$order, , $user] = placedOrder(quantity: 1);
    $payment = app(StartBankTransfer::class)->handle($order, $user);

    $sales = staffWithRole('sales_manager');
    $finance = staffWithRole('finance_manager');

    $this->actingAs($sales)->get(route('admin.payments.show', $payment))->assertForbidden();

    \Livewire\Livewire::actingAs($sales)->test(\App\Livewire\Admin\Payments\PaymentShow::class, ['payment' => $payment])->assertForbidden();

    \Livewire\Livewire::actingAs($finance)->test(\App\Livewire\Admin\Payments\PaymentShow::class, ['payment' => $payment])
        ->set('receivedAmount', '13.99')
        ->set('bankReference', 'TXN-0001')
        ->call('verify')
        ->assertHasNoErrors();

    expect($payment->fresh()->status)->toBe(PaymentRecordStatus::Paid)
        ->and($payment->fresh()->verified_by)->toBe($finance->id)
        ->and($order->fresh()->status)->toBe(OrderStatus::Processing)
        ->and($order->fresh()->payment_status)->toBe(PaymentStatus::Paid);
});

it('treats an under-payment as partially paid and does not start the order', function () {
    [$order, , $user] = placedOrder(quantity: 1);
    $payment = app(StartBankTransfer::class)->handle($order, $user);

    app(ConfirmPayment::class)->handle($payment, 500, 'TXN-LOW', 'bank', staffWithRole('finance_manager'));

    expect($order->fresh()->payment_status)->toBe(PaymentStatus::PartiallyPaid)
        ->and($order->fresh()->status)->toBe(OrderStatus::PendingPayment)
        ->and(Invoice::count())->toBe(0);
});

it('lets finance reject a proof and the customer upload another', function () {
    [$order, , $user] = placedOrder(quantity: 1);
    $payment = app(StartBankTransfer::class)->handle($order, $user);
    app(SubmitBankProof::class)->handle($payment, $user, UploadedFile::fake()->create('a.pdf', 50, 'application/pdf'));

    app(RejectBankProof::class)->handle($payment->fresh(), staffWithRole('finance_manager'), 'No matching credit');

    expect($payment->fresh()->status)->toBe(PaymentRecordStatus::Pending)
        ->and($payment->fresh()->rejection_note)->toBe('No matching credit');

    app(SubmitBankProof::class)->handle($payment->fresh(), $user, UploadedFile::fake()->create('b.pdf', 50, 'application/pdf'));

    expect($payment->fresh()->status)->toBe(PaymentRecordStatus::Processing);
});

it('does not record the same bank transaction twice', function () {
    [$order, , $user] = placedOrder(quantity: 1);
    $payment = app(StartBankTransfer::class)->handle($order, $user);

    app(ConfirmPayment::class)->handle($payment, 1399, 'TXN-7', 'bank', staffWithRole('finance_manager'));
    app(ConfirmPayment::class)->handle($payment->fresh(), 1399, 'TXN-7', 'bank', staffWithRole('finance_manager'));

    expect(PaymentTransaction::where('transaction_reference', 'TXN-7')->count())->toBe(1);
});

it('takes a wholesale deposit first, then the balance, then issues the invoice', function () {
    [$order, , $user] = placedOrder(quantity: 1);
    $order->update(['order_type' => 'wholesale', 'deposit_percent' => 30, 'reservation_expires_at' => null]);

    $deposit = app(StartBankTransfer::class)->handle($order->fresh(), $user);

    // 30% of 1399 rounded up = 420
    expect($deposit->amount_minor)->toEqual(420)->and($deposit->kind->value)->toBe('deposit');

    app(ConfirmPayment::class)->handle($deposit, 420, 'TXN-D', 'bank', staffWithRole('finance_manager'));

    expect($order->fresh()->status)->toBe(OrderStatus::Processing)
        ->and($order->fresh()->payment_status)->toBe(PaymentStatus::PartiallyPaid)
        ->and(Invoice::count())->toBe(0);

    $balance = app(StartBankTransfer::class)->handle($order->fresh(), $user);

    expect($balance->amount_minor)->toEqual(979)->and($balance->kind->value)->toBe('balance');

    app(ConfirmPayment::class)->handle($balance, 979, 'TXN-B', 'bank', staffWithRole('finance_manager'));

    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and(Invoice::count())->toBe(1);
});

it('issues sequential invoice numbers with no gaps', function () {
    [$a] = placedOrder(quantity: 1);
    [$b] = placedOrder(quantity: 1);

    foreach ([$a, $b] as $order) {
        $payment = app(StartBankTransfer::class)->handle($order, $order->user);
        app(ConfirmPayment::class)->handle($payment, 1399, 'TXN-' . $order->id, 'bank', staffWithRole('finance_manager'));
    }

    $numbers = Invoice::orderBy('id')->pluck('number')->all();
    $year = now()->format('Y');

    expect($numbers)->toBe(["INV-$year-000001", "INV-$year-000002"]);
});

it('records a full refund and flips the order to refunded', function () {
    [$order, , $user] = placedOrder(quantity: 1);
    $payment = app(StartBankTransfer::class)->handle($order, $user);
    app(ConfirmPayment::class)->handle($payment, 1399, 'TXN-R', 'bank', staffWithRole('finance_manager'));

    app(RecordRefund::class)->handle($payment->fresh(), 1399, 'Customer cancelled', staffWithRole('finance_manager'));

    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Refunded);
});

it('rejects a refund larger than what was paid', function () {
    [$order, , $user] = placedOrder(quantity: 1);
    $payment = app(StartBankTransfer::class)->handle($order, $user);
    app(ConfirmPayment::class)->handle($payment, 1399, 'TXN-R2', 'bank', staffWithRole('finance_manager'));

    app(RecordRefund::class)->handle($payment->fresh(), 5000, 'Too much', staffWithRole('finance_manager'));
})->throws(PaymentException::class);

it('records money that arrives after the order was cancelled and flags it for a refund', function () {
    [$payment, $order, $user] = onlinePayment();

    app(CancelOrder::class)->handle($order->fresh(), 'changed my mind', $user);
    expect($payment->fresh()->status)->toBe(PaymentRecordStatus::Cancelled);

    sandboxEvent($this, $payment->fresh())[0]->assertOk();

    expect($payment->fresh()->status)->toBe(PaymentRecordStatus::Paid)
        ->and($order->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($order->fresh()->history->pluck('note')->join(' '))->toContain('refund required')
        ->and(Invoice::count())->toBe(0);

    $finance = staffWithRole('finance_manager');
    $this->actingAs($finance)->get(route('admin.payments.index', ['filter' => 'attention']))->assertOk();
});

it('shows the payment panel to the order owner and bank details only for an open transfer', function () {
    [$order, , $user] = placedOrder(quantity: 1);

    Livewire::actingAs($user)->test(OrderPayments::class, ['order' => $order])
        ->assertSee('Pay online')
        ->call('startBankTransfer')
        ->assertSee('Yinjiang Test');

    Livewire::actingAs(User::factory()->create())->test(OrderPayments::class, ['order' => $order])->assertForbidden();
});

it('hides online payment when only bank transfer is configured', function () {
    config(['payments.online_provider' => 'none']);
    [$order, , $user] = placedOrder(quantity: 1);

    Livewire::actingAs($user)->test(OrderPayments::class, ['order' => $order])
        ->assertDontSee('Pay online')
        ->assertSee('Pay by bank transfer');
});

it('serves payment proofs only to their owner and to finance', function () {
    [$order, , $user] = placedOrder(quantity: 1);
    $payment = app(StartBankTransfer::class)->handle($order, $user);
    $proof = app(SubmitBankProof::class)->handle($payment, $user, UploadedFile::fake()->create('r.pdf', 50, 'application/pdf'));

    $this->actingAs($user)->get(route('documents.payment-proofs.show', $proof))->assertOk();
    $this->actingAs(staffWithRole('finance_manager'))->get(route('documents.payment-proofs.show', $proof))->assertOk();
    $this->actingAs(User::factory()->create())->get(route('documents.payment-proofs.show', $proof))->assertForbidden();
});

it('serves invoices and proforma invoices only to the order owner', function () {
    [$order, , $user] = placedOrder(quantity: 1);
    $payment = app(StartBankTransfer::class)->handle($order, $user);
    app(ConfirmPayment::class)->handle($payment, 1399, 'TXN-I', 'bank', staffWithRole('finance_manager'));

    $this->actingAs($user)->get(route('documents.orders.invoice', $order))->assertOk();
    $this->actingAs($user)->get(route('documents.orders.proforma', $order))->assertOk();
    $this->actingAs(User::factory()->create())->get(route('documents.orders.invoice', $order))->assertForbidden();
});
