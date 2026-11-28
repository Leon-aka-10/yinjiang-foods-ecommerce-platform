<div>
    <div class="page-title"><h1>Orders</h1></div>

    <div class="filters">
        <input class="input" type="search" wire:model.live.debounce.300ms="search" placeholder="Search reference or email">
        <select class="input" wire:model.live="status">
            <option value="">All statuses</option>
            @foreach ($statuses as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
        </select>
        <select class="input" wire:model.live="paymentStatus">
            <option value="">All payment statuses</option>
            @foreach ($paymentStatuses as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
        </select>
        <select class="input" wire:model.live="type">
            <option value="">Retail and wholesale</option>
            <option value="retail">Retail</option>
            <option value="wholesale">Wholesale</option>
        </select>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Order</th><th>Placed (UTC)</th><th>Customer</th><th>Type</th><th>Total</th><th>Status</th><th>Payment</th><th></th></tr></thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr wire:key="o-{{ $order->id }}">
                        <td>{{ $order->reference }}</td>
                        <td>{{ $order->placed_at->isoFormat('LL') }}</td>
                        <td>{{ $order->customer_email }}</td>
                        <td>{{ $order->order_type->value }}</td>
                        <td>{{ $order->total()->format('en') }}</td>
                        <td><span class="badge">{{ $order->status->label() }}</span></td>
                        <td><span class="badge badge-warn">{{ $order->payment_status->label() }}</span></td>
                        <td><a class="btn btn-outline btn-sm" href="{{ route('admin.orders.show', $order) }}">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="muted">No orders match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:1rem">{{ $orders->links() }}</div>
</div>
