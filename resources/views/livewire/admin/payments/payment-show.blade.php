<div>
    <div class="page-title">
        <h1>Payment for {{ $payment->order->reference }}</h1>
        <a class="btn btn-outline" href="{{ route('admin.payments.index') }}">Back to payments</a>
    </div>

    @if ($error)<div class="flash" style="background:#fbeceb;color:var(--accent);border-color:#f0c9c5">{{ $error }}</div>@endif

    <div class="panel">
        <span class="badge">{{ $payment->status->label() }}</span>
        <span class="badge">{{ $payment->method->label() }}{{ $payment->provider ? ' (' . $payment->provider . ')' : '' }}</span>
        <span class="badge">{{ $payment->kind->label() }}</span>
        <p style="margin:.7rem 0 0">
            Requested: <strong>{{ $payment->amount()->format('en') }}</strong>
            @if ($payment->received())&middot; Received: <strong>{{ $payment->received()->format('en') }}</strong>@endif
            @if ($payment->verifier)&middot; Verified by {{ $payment->verifier->name }} on {{ $payment->verified_at->isoFormat('LLL') }}@endif
        </p>
        @if ($payment->failure_reason)<p class="small muted" style="margin:.4rem 0 0">Reason: {{ $payment->failure_reason }}</p>@endif
        @if ($payment->rejection_note)<p class="small muted" style="margin:.4rem 0 0">Proof rejected: {{ $payment->rejection_note }}</p>@endif
        <p class="small muted" style="margin:.4rem 0 0">
            Order total {{ $payment->order->total()->format('en') }} &middot; customer {{ $payment->order->customer_email }}
            &middot; order {{ $payment->order->status->label() }} / {{ $payment->order->payment_status->label() }}
        </p>
    </div>

    @if ($payment->method === \App\Domain\Payments\Enums\PaymentMethod::BankTransfer)
        <div class="panel">
            <h2>Proofs of payment</h2>
            @forelse ($payment->proofs as $proof)
                <p style="margin:.2rem 0">
                    <a href="{{ route('documents.payment-proofs.show', $proof) }}">{{ $proof->original_name }}</a>
                    <span class="small muted">({{ $proof->size_kb }} KB, {{ $proof->created_at->isoFormat('LLL') }}, {{ $proof->status }})</span>
                </p>
            @empty
                <p class="muted">No proof uploaded yet.</p>
            @endforelse
        </div>

        @can('payments.verify')
            @if ($payment->isOpen())
                <div class="panel">
                    <h2>Verify against the bank statement</h2>
                    <p class="small muted">Mark this paid only after the money is visible in the company bank account. A screenshot alone is not proof.</p>
                    <div class="field-grid">
                        <div>
                            <label class="label">Amount received ({{ $payment->currency }})</label>
                            <input class="input" type="text" inputmode="decimal" wire:model="receivedAmount">
                            @error('receivedAmount')<p class="error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="label">Bank transaction reference</label>
                            <input class="input" type="text" wire:model="bankReference">
                            @error('bankReference')<p class="error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <button class="btn btn-primary btn-sm" style="margin-top:.7rem" wire:click="verify" wire:confirm="Confirm that this money is in the bank account?">Mark as paid</button>

                    @if ($awaiting)
                        <hr style="margin:1rem 0;border:0;border-top:1px solid var(--line)">
                        <label class="label">Reject the proof (reason shown to the customer)</label>
                        <input class="input" type="text" wire:model="rejectReason">
                        @error('rejectReason')<p class="error">{{ $message }}</p>@enderror
                        <button class="btn btn-danger btn-sm" style="margin-top:.5rem" wire:click="rejectProof" wire:confirm="Reject this proof?">Reject proof</button>
                    @endif
                </div>
            @endif
        @endcan
    @endif

    @can('refunds.manage')
        @if ($payment->status === \App\Domain\Payments\Enums\PaymentRecordStatus::Paid)
            <div class="panel">
                <h2>Record a refund</h2>
                <p class="small muted">Send the money back through the bank or the provider's dashboard first, then record it here. This system does not move money.</p>
                <div class="field-grid">
                    <div><label class="label">Amount ({{ $payment->currency }})</label><input class="input" type="text" inputmode="decimal" wire:model="refundAmount">@error('refundAmount')<p class="error">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Reason</label><input class="input" type="text" wire:model="refundReason">@error('refundReason')<p class="error">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Bank or provider reference</label><input class="input" type="text" wire:model="refundReference"></div>
                </div>
                <button class="btn btn-outline btn-sm" style="margin-top:.7rem" wire:click="refund" wire:confirm="Record this refund?">Record refund</button>
            </div>
        @endif
    @endcan

    @if ($payment->refunds->isNotEmpty())
        <div class="panel">
            <h2>Refunds</h2>
            @foreach ($payment->refunds as $refund)
                <p style="margin:.2rem 0">{{ $refund->amount()->format('en') }} &middot; {{ $refund->reason }} <span class="small muted">({{ $refund->created_at->isoFormat('LLL') }})</span></p>
            @endforeach
        </div>
    @endif

    <div class="panel">
        <h2>Transactions</h2>
        @forelse ($payment->transactions as $tx)
            <p style="margin:.2rem 0"><strong>{{ $tx->type }}</strong> {{ $tx->provider }} {{ $tx->transaction_reference }} &middot; {{ \App\Support\Money::fromSnapshot($tx->amount_minor, $tx->currency, $payment->currency_precision)->format('en') }} <span class="small muted">{{ $tx->occurred_at->isoFormat('LLL') }}</span></p>
        @empty
            <p class="muted">None yet.</p>
        @endforelse
    </div>
</div>
