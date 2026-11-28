<?php

use App\Domain\Orders\Actions\PlaceRetailOrder;
use App\Domain\Payments\Actions\StartBankTransfer;
use App\Domain\Payments\Actions\SubmitBankProof;
use App\Domain\Quotations\Actions\RespondToQuotation;
use App\Domain\Shipping\Actions\CreateShipment;
use App\Domain\Shipping\Actions\MarkShipmentShipped;
use App\Models\EmailLog;
use App\Notifications\NewRfqNotification;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\PaymentConfirmedNotification;
use App\Notifications\ProofSubmittedNotification;
use App\Notifications\QuotationRespondedNotification;
use App\Notifications\RfqReceivedNotification;
use App\Notifications\ShipmentUpdatedNotification;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\FinanceRoleSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed([CurrencySeeder::class, RoleSeeder::class, FinanceRoleSeeder::class]);
    Storage::fake(config('commerce.documents_disk'));
});

it('emails the customer when an order is placed, in their saved language', function () {
    Notification::fake();

    $variant = sellableVariant(stock: 10);
    shippingZone('SG');
    [$user, $address] = checkoutUser('SG');
    $user->preference()->updateOrCreate([], ['locale' => 'zh_CN']);
    $cart = cartWith($user, $variant, 1);

    $order = app(PlaceRetailOrder::class)->handle($user, $cart, $address, $address, 'k-zh');

    Notification::assertSentOnDemand(
        OrderPlacedNotification::class,
        fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === $order->customer_email
            && $notification->locale === 'zh_CN',
    );
});

it('emails the customer when a payment is confirmed and when a shipment ships', function () {
    Notification::fake();

    [$order, , $user] = paidOrder(quantity: 1);

    Notification::assertSentOnDemand(PaymentConfirmedNotification::class, fn ($n, $c, $notifiable) => $notifiable->routes['mail'] === $user->email);

    $staff = staffWithRole('order_manager');
    $shipment = app(CreateShipment::class)->handle($order, $order->items->mapWithKeys(fn ($i) => [$i->id => $i->quantity])->all(), 'DHL', 'TRK1', null, $staff);
    app(MarkShipmentShipped::class)->handle($shipment, $staff);

    Notification::assertSentOnDemand(ShipmentUpdatedNotification::class, fn ($n, $c, $notifiable) => $n->kind === 'shipped' && $notifiable->routes['mail'] === $user->email);
});

it('alerts sales staff to a new RFQ and acknowledges the customer', function () {
    Notification::fake();

    $sales = staffWithRole('sales_manager');
    $inventory = staffWithRole('inventory_manager');

    [$rfq, $customer] = submittedRfq();

    Notification::assertSentTo($sales, NewRfqNotification::class);
    Notification::assertNotSentTo($inventory, NewRfqNotification::class);
    Notification::assertSentOnDemand(RfqReceivedNotification::class, fn ($n, $c, $notifiable) => $notifiable->routes['mail'] === $rfq->contact_email);
});

it('alerts sales staff when a customer answers a quotation', function () {
    Notification::fake();
    Mail::fake();

    $sales = staffWithRole('sales_manager');
    [$quotation, $customer] = sentQuotation();

    app(RespondToQuotation::class)->handle($quotation, $customer, RespondToQuotation::REJECT, 'Too expensive');

    Notification::assertSentTo($sales, QuotationRespondedNotification::class, fn ($n) => $n->decision === 'reject');
});

it('alerts finance, and only finance, when a bank proof is uploaded', function () {
    Notification::fake();
    config(['payments.bank_transfer.accounts' => ['*' => ['account_name' => 'T', 'bank_name' => 'B', 'account_number' => '1', 'swift' => 'X']]]);

    $finance = staffWithRole('finance_manager');
    $sales = staffWithRole('sales_manager');

    [$order, , $user] = placedOrder(quantity: 1);
    $payment = app(StartBankTransfer::class)->handle($order, $user);
    app(SubmitBankProof::class)->handle($payment, $user, UploadedFile::fake()->create('r.pdf', 50, 'application/pdf'));

    Notification::assertSentTo($finance, ProofSubmittedNotification::class);
    Notification::assertNotSentTo($sales, ProofSubmittedNotification::class);
});

it('keeps a log of every email sent', function () {
    Mail::raw('Hello', fn ($message) => $message->to('someone@example.test')->subject('Test subject'));

    $log = EmailLog::first();

    expect($log->recipient)->toBe('someone@example.test')
        ->and($log->subject)->toBe('Test subject')
        ->and($log->status)->toBe('sent');
});
