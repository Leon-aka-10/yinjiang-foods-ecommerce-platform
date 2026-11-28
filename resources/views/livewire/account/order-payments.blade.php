<div style="margin-top:1rem">
    <h3 style="margin:0 0 .5rem">{{ __('Payment') }}</h3>

    @if ($error)<p class="issue">{{ $error }}</p>@endif
    @if ($notice)<p style="color:var(--ok)">{{ $notice }}</p>@endif
    @if (request()->query('paid') && $order->payment_status !== \App\Domain\Orders\Enums\PaymentStatus::Paid)
        <p class="muted">{{ __('We are confirming your payment. This page updates when it is confirmed.') }}</p>
    @endif

    <div class="summary-row"><span>{{ __('Paid so far') }}</span><strong>{{ $paid->format() }}</strong></div>
    <div class="summary-row"><span>{{ __('Balance') }}</span><strong>{{ $outstanding->format() }}</strong></div>

    @if ($canPay)
        <p style="margin:.6rem 0 .3rem"><strong>{{ __('Amount due now') }}: {{ $dueNow->format() }}</strong></p>

        @if ($processing)
            <p class="muted">{{ __('A payment is already being processed.') }}</p>
        @else
            <div style="display:flex;gap:.6rem;flex-wrap:wrap">
                @if ($onlineEnabled)
                    <button class="btn btn-primary btn-sm" wire:click="payOnline" wire:loading.attr="disabled">{{ __('Pay online') }}</button>
                @endif
                @if ($bank && ! $openBank)
                    <button class="btn btn-outline btn-sm" wire:click="startBankTransfer">{{ __('Pay by bank transfer') }}</button>
                @endif
            </div>
        @endif
    @endif

    @if ($openBank && $bank)
        <div class="panel" style="margin-top:.8rem">
            <h3 style="margin-top:0">{{ __('Bank transfer details') }}</h3>
            <p style="margin:0">
                {{ __('Amount') }}: <strong>{{ $openBank->amount()->format() }}</strong> ({{ $openBank->kind->label() }})<br>
                {{ __('Account name') }}: <strong>{{ $bank['account_name'] ?? '' }}</strong><br>
                {{ __('Bank name') }}: {{ $bank['bank_name'] ?? '' }} {{ $bank['bank_address'] ?? '' }}<br>
                {{ __('Account number') }}: <strong>{{ $bank['account_number'] ?? '' }}</strong> &middot; {{ __('SWIFT/BIC') }}: {{ $bank['swift'] ?? '' }}<br>
                {{ __('Use this reference') }}: <strong>{{ $order->reference }}</strong>
            </p>

            @if ($openBank->rejection_note)
                <p class="issue">{{ __('Proof rejected') }}: {{ $openBank->rejection_note }}</p>
            @endif

            @if ($openBank->status === \App\Domain\Payments\Enums\PaymentRecordStatus::Processing)
                <p class="muted">{{ __('We received your proof. Our finance team will confirm your payment; this can take 1-2 business days.') }}</p>
            @else
                <form wire:submit="submitProof" style="margin-top:.7rem">
                    <label class="label">{{ __('Upload proof of payment') }} (PDF, JPG, PNG)</label>
                    <input type="file" wire:model="proofFile" wire:change="$set('proofPaymentId', {{ $openBank->id }})" accept=".pdf,.jpg,.jpeg,.png">
                    @error('proofFile')<p class="error">{{ $message }}</p>@enderror
                    <button class="btn btn-primary btn-sm" style="margin-top:.5rem" type="submit" wire:loading.attr="disabled">{{ __('Submit proof') }}</button>
                    <button class="linklike" type="button" style="margin-left:.6rem" wire:click="cancelAttempt({{ $openBank->id }})" wire:confirm="{{ __('Cancel this payment attempt?') }}">{{ __('Cancel payment') }}</button>
                </form>
            @endif
        </div>
    @endif

    @if ($payments->isNotEmpty())
        <h4 style="margin:1rem 0 .3rem">{{ __('Payment history') }}</h4>
        <div class="table-wrap">
            <table class="table">
                <tbody>
                    @foreach ($payments as $payment)
                        <tr wire:key="pay-{{ $payment->id }}">
                            <td>{{ $payment->created_at->isoFormat('LL') }}</td>
                            <td>{{ $payment->method->label() }} &middot; {{ $payment->kind->label() }}</td>
                            <td>{{ ($payment->received() ?? $payment->amount())->format() }}</td>
                            <td><span class="badge">{{ $payment->status->label() }}</span></td>
                            <td>
                                @foreach ($payment->proofs as $proof)
                                    <a class="small" href="{{ route('documents.payment-proofs.show', $proof) }}">{{ $proof->original_name }}</a><br>
                                @endforeach
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div style="margin-top:.8rem;display:flex;gap:.6rem;flex-wrap:wrap">
        <a class="btn btn-outline btn-sm" href="{{ route('documents.orders.proforma', $order) }}">{{ __('Download proforma invoice') }}</a>
        @if ($order->invoice)
            <a class="btn btn-primary btn-sm" href="{{ route('documents.orders.invoice', $order) }}">{{ __('Download invoice') }}</a>
        @endif
    </div>
</div>
