<?php

namespace App\Livewire\Account;

use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Actions\CancelPaymentAttempt;
use App\Domain\Payments\Actions\StartBankTransfer;
use App\Domain\Payments\Actions\StartOnlinePayment;
use App\Domain\Payments\Actions\SubmitBankProof;
use App\Domain\Payments\Enums\PaymentMethod;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Exceptions\PaymentException;
use App\Domain\Payments\Gateways\PaymentGatewayManager;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Services\BankDetails;
use App\Domain\Payments\Services\PaymentGuard;
use App\Domain\Payments\Services\PaymentPlan;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithFileUploads;

class OrderPayments extends Component
{
    use WithFileUploads;

    public Order $order;
    public $proofFile = null;
    public ?int $proofPaymentId = null;
    public string $error = '';
    public string $notice = '';

    public function mount(Order $order): void
    {
        Gate::authorize('view', $order);

        $this->order = $order;
    }

    public function payOnline(StartOnlinePayment $action)
    {
        $this->resetFeedback();
        $this->authorizeOwner();

        try {
            [, $session] = $action->handle($this->order, auth()->user());
        } catch (PaymentException $e) {
            $this->error = $e->getMessage();

            return;
        }

        // Off to the provider's hosted checkout. Coming back does not mean paid: the webhook decides.
        return redirect()->away($session->url);
    }

    public function startBankTransfer(StartBankTransfer $action): void
    {
        $this->resetFeedback();
        $this->authorizeOwner();

        try {
            $action->handle($this->order, auth()->user());
        } catch (PaymentException $e) {
            $this->error = $e->getMessage();
        }
    }

    public function cancelAttempt(int $paymentId, CancelPaymentAttempt $action): void
    {
        $this->resetFeedback();
        $this->authorizeOwner();

        try {
            $action->handle(Payment::where('order_id', $this->order->id)->findOrFail($paymentId), auth()->user());
            $this->notice = __('Payment attempt cancelled.');
        } catch (PaymentException $e) {
            $this->error = $e->getMessage();
        }
    }

    public function submitProof(SubmitBankProof $action): void
    {
        $this->resetFeedback();
        $this->authorizeOwner();

        $this->validate([
            'proofFile' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:' . config('payments.bank_transfer.proof_max_kb')],
            'proofPaymentId' => ['required', 'integer'],
        ], ['proofFile.mimes' => __('Payment proof must be a PDF, JPG or PNG file.')]);

        $payment = Payment::where('order_id', $this->order->id)->findOrFail($this->proofPaymentId);

        try {
            $action->handle($payment, auth()->user(), $this->proofFile);
            $this->notice = __('We received your proof. Our finance team will confirm your payment; this can take 1-2 business days.');
            $this->proofFile = null;
        } catch (PaymentException $e) {
            $this->error = $e->getMessage();
        }
    }

    public function render()
    {
        $this->order->refresh()->load('payments');

        $payments = $this->order->payments;
        $openBank = $payments->first(fn ($p) => $p->method === PaymentMethod::BankTransfer && $p->isOpen());

        $canPay = true;

        try {
            PaymentGuard::assertPayable($this->order, auth()->user());
        } catch (PaymentException) {
            $canPay = false;
        }

        return view('livewire.account.order-payments', [
            'payments' => $payments,
            'openBank' => $openBank,
            'bank' => BankDetails::forCurrency($this->order->currency),
            'canPay' => $canPay,
            'processing' => $payments->contains(fn ($p) => $p->status === PaymentRecordStatus::Processing),
            'onlineEnabled' => app(PaymentGatewayManager::class)->onlineEnabled(),
            'paid' => $this->order->money(PaymentPlan::netPaidMinor($this->order)),
            'dueNow' => $this->order->money(PaymentPlan::dueNowMinor($this->order)),
            'outstanding' => $this->order->money(PaymentPlan::outstandingMinor($this->order)),
        ]);
    }

    private function authorizeOwner(): void
    {
        abort_unless($this->order->user_id === auth()->id(), 403);
    }

    private function resetFeedback(): void
    {
        $this->error = '';
        $this->notice = '';
        $this->resetErrorBag();
    }
}
