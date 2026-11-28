<?php

namespace App\Livewire\Admin\Payments;

use App\Domain\Payments\Actions\ConfirmPayment;
use App\Domain\Payments\Actions\RecordRefund;
use App\Domain\Payments\Actions\RejectBankProof;
use App\Domain\Payments\Enums\PaymentMethod;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Exceptions\PaymentException;
use App\Domain\Payments\Models\Payment;
use App\Support\Money;
use App\Support\MoneyParser;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class PaymentShow extends Component
{
    public Payment $payment;

    public string $receivedAmount = '';
    public string $bankReference = '';
    public string $rejectReason = '';
    public string $refundAmount = '';
    public string $refundReason = '';
    public string $refundReference = '';
    public string $error = '';

    public function mount(Payment $payment): void
    {
        Gate::authorize('payments.view');

        $this->payment = $payment;
        $this->receivedAmount = Money::fromSnapshot($payment->amount_minor, $payment->currency, $payment->currency_precision)->toDecimalString();
    }

    /** Finance confirms the money is in the bank. Only this (or a verified webhook) can mark a payment paid. */
    public function verify(ConfirmPayment $confirm): void
    {
        Gate::authorize('payments.verify');
        $this->error = '';

        $this->validate([
            'receivedAmount' => ['required', 'regex:/^\d+(\.\d+)?$/'],
            'bankReference' => ['nullable', 'string', 'max:191'],
        ]);

        if ($this->payment->method !== PaymentMethod::BankTransfer || ! $this->payment->isOpen()) {
            $this->error = 'Only an open bank transfer can be verified here.';

            return;
        }

        try {
            $received = MoneyParser::toMinor($this->receivedAmount, $this->payment->currency);

            $confirm->handle(
                payment: $this->payment,
                receivedMinor: $received,
                transactionReference: $this->bankReference !== '' ? $this->bankReference : 'bank-' . $this->payment->public_id,
                provider: 'bank',
                verifier: auth()->user(),
                bankReference: $this->bankReference !== '' ? $this->bankReference : null,
            );

            session()->flash('status', 'Payment verified and recorded.');
        } catch (PaymentException|\InvalidArgumentException $e) {
            $this->error = $e->getMessage();
        } catch (UniqueConstraintViolationException) {
            $this->error = 'That bank transaction reference has already been recorded.';
        }

        $this->payment->refresh();
    }

    public function rejectProof(RejectBankProof $reject): void
    {
        Gate::authorize('payments.verify');
        $this->error = '';

        $this->validate(['rejectReason' => ['required', 'string', 'max:500']]);

        try {
            $reject->handle($this->payment, auth()->user(), $this->rejectReason);
            $this->rejectReason = '';
            session()->flash('status', 'Proof rejected. The customer can upload another.');
        } catch (PaymentException $e) {
            $this->error = $e->getMessage();
        }

        $this->payment->refresh();
    }

    public function refund(RecordRefund $record): void
    {
        Gate::authorize('refunds.manage');
        $this->error = '';

        $this->validate([
            'refundAmount' => ['required', 'regex:/^\d+(\.\d+)?$/'],
            'refundReason' => ['required', 'string', 'max:500'],
            'refundReference' => ['nullable', 'string', 'max:191'],
        ]);

        try {
            $record->handle(
                $this->payment,
                MoneyParser::toMinor($this->refundAmount, $this->payment->currency),
                $this->refundReason,
                auth()->user(),
                $this->refundReference !== '' ? $this->refundReference : null,
            );

            $this->reset(['refundAmount', 'refundReason', 'refundReference']);
            session()->flash('status', 'Refund recorded.');
        } catch (PaymentException|\InvalidArgumentException $e) {
            $this->error = $e->getMessage();
        }

        $this->payment->refresh();
    }

    public function render()
    {
        $this->payment->load(['order.items', 'proofs', 'transactions', 'refunds', 'verifier']);

        return view('livewire.admin.payments.payment-show', [
            'awaiting' => $this->payment->status === PaymentRecordStatus::Processing,
        ]);
    }
}
