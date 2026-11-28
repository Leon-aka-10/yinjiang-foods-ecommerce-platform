<div>
    <div class="page-title"><h1>Payments</h1></div>

    <div class="filters">
        <input class="input" type="search" wire:model.live.debounce.300ms="search" placeholder="Search order reference, email or bank reference">
        <select class="input" wire:model.live="filter">
            <option value="">All payments</option>
            <option value="awaiting">Bank transfers awaiting verification</option>
            <option value="attention">Needs attention (paid, order cancelled)</option>
            <option value="pending">Pending</option>
            <option value="paid">Paid</option>
            <option value="failed">Failed or cancelled</option>
        </select>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Date</th><th>Order</th><th>Method</th><th>Type</th><th>Amount</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($payments as $payment)
                    <tr wire:key="p-{{ $payment->id }}">
                        <td>{{ $payment->created_at->isoFormat('LL') }}</td>
                        <td>{{ $payment->order->reference }}<br><span class="small muted">{{ $payment->order->customer_email }}</span></td>
                        <td>{{ $payment->method->label() }}{{ $payment->provider ? ' (' . $payment->provider . ')' : '' }}</td>
                        <td>{{ $payment->kind->label() }}</td>
                        <td>{{ $payment->amount()->format('en') }}</td>
                        <td>
                            <span class="badge">{{ $payment->status->label() }}</span>
                            @if ($payment->status === \App\Domain\Payments\Enums\PaymentRecordStatus::Paid && $payment->order->status === \App\Domain\Orders\Enums\OrderStatus::Cancelled)
                                <span class="badge badge-danger">order cancelled</span>
                            @endif
                        </td>
                        <td><a class="btn btn-outline btn-sm" href="{{ route('admin.payments.show', $payment) }}">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted">No payments match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:1rem">{{ $payments->links() }}</div>
</div>
