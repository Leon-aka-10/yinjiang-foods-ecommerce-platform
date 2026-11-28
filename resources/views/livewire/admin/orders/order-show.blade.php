<div>
    <div class="page-title">
        <h1>Order {{ $order->reference }}</h1>
        <a class="btn btn-outline" href="{{ route('admin.orders.index') }}">Back to orders</a>
    </div>

    @if ($error)<div class="flash" style="background:#fbeceb;color:var(--accent);border-color:#f0c9c5">{{ $error }}</div>@endif

    <div class="panel">
        <span class="badge">{{ $order->status->label() }}</span>
        <span class="badge badge-warn">{{ $order->payment_status->label() }}</span>
        <span class="badge">{{ $order->order_type->value }}</span>
        <p class="small muted" style="margin:.6rem 0 0">
            Placed {{ $order->placed_at->isoFormat('LLL') }} (UTC) &middot; {{ $order->customer_email }}
            @if ($order->quotation)&middot; from quotation <a href="{{ route('admin.quotations.show', $order->quotation) }}">{{ $order->quotation->label() }}</a>@endif
        </p>
    </div>

    <div class="panel">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Product</th><th>Unit price</th><th>Qty</th><th>Total</th></tr></thead>
                <tbody>
                    @foreach ($order->items as $item)
                        <tr wire:key="i-{{ $item->id }}">
                            <td><strong>{{ $item->name_snapshot }}</strong><br><span class="small muted">{{ $item->packaging_snapshot }} &middot; {{ $item->sku_snapshot }}</span></td>
                            <td>{{ $item->unitPrice()->format('en') }}</td>
                            <td>{{ number_format($item->quantity) }}</td>
                            <td>{{ $item->lineTotal()->format('en') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div style="max-width:340px;margin-left:auto;margin-top:1rem">
            <div class="summary-row"><span>Subtotal</span><span>{{ $order->subtotal()->format('en') }}</span></div>
            @if ($order->discount_minor > 0)<div class="summary-row"><span>Discount</span><span>-{{ $order->discount()->format('en') }}</span></div>@endif
            <div class="summary-row"><span>Shipping</span><span>{{ $order->shipping()->format('en') }}</span></div>
            @if ($order->tax_minor > 0)<div class="summary-row"><span>Tax</span><span>{{ $order->tax()->format('en') }}</span></div>@endif
            <div class="summary-row summary-total"><span>Total</span><span>{{ $order->total()->format('en') }}</span></div>
        </div>
        @if ($order->isWholesale())
            <p class="small muted" style="margin:1rem 0 0">
                @if ($order->incoterm)Incoterm {{ $order->incoterm }} &middot; @endif
                @if ($order->deposit_percent !== null)Deposit {{ $order->deposit_percent }}% &middot; @endif
                {{ $order->payment_terms }}
            </p>
        @endif
    </div>

    <div class="field-grid" style="grid-template-columns:repeat(auto-fit,minmax(300px,1fr));margin-bottom:1.1rem">
        @foreach (['shipping_address' => 'Ship to', 'billing_address' => 'Bill to'] as $field => $label)
            @php($a = $order->{$field})
            <div class="panel" style="margin:0">
                <h3>{{ $label }}</h3>
                <p style="margin:0">
                    <strong>{{ $a['recipient_name'] }}</strong>@if (! empty($a['company'])), {{ $a['company'] }}@endif<br>
                    {{ $a['address_line1'] }}@if (! empty($a['address_line2'])), {{ $a['address_line2'] }}@endif<br>
                    {{ $a['city'] }} {{ $a['postal_code'] ?? '' }}, {{ \App\Support\CountryList::name($a['country_code']) }}
                    @if (! empty($a['phone']))<br>{{ $a['phone'] }}@endif
                </p>
            </div>
        @endforeach
    </div>

    <div class="panel">
        <h2>Payments</h2>
        @forelse ($order->payments as $payment)
            <p style="margin:.2rem 0" wire:key="pay-{{ $payment->id }}">
                {{ $payment->method->label() }} &middot; {{ $payment->kind->label() }} &middot; {{ $payment->amount()->format('en') }}
                <span class="badge">{{ $payment->status->label() }}</span>
                @can('payments.view')<a class="small" href="{{ route('admin.payments.show', $payment) }}">open</a>@endcan
            </p>
        @empty
            <p class="muted">No payment attempts yet.</p>
        @endforelse
        @foreach ($order->refunds as $refund)
            <p class="small muted" style="margin:.2rem 0">Refund {{ $refund->amount()->format('en') }}: {{ $refund->reason }}</p>
        @endforeach
    </div>

    <livewire:admin.orders.shipments-panel :order="$order" :key="'ship-' . $order->id" />

    @can('orders.manage')
        <div class="panel">
            <h2>Internal notes</h2>
            @foreach ($order->staffNotes as $n)
                <p style="margin:.2rem 0" wire:key="n-{{ $n->id }}"><span class="small muted">{{ $n->created_at->isoFormat('LLL') }} {{ $n->user?->name }}</span><br>{{ $n->body }}</p>
            @endforeach
            <textarea class="input" style="margin-top:.6rem" wire:model="note" placeholder="Visible to staff only"></textarea>
            @error('note')<p class="error">{{ $message }}</p>@enderror
            <button class="btn btn-outline btn-sm" style="margin-top:.5rem" wire:click="addNote">Add note</button>
        </div>

        @if ($cancellable)
            <div class="panel">
                <h2>Cancel this order</h2>
                <p class="small muted">Releases reserved stock and abandons unfinished payments. If money was already paid, it is flagged for a refund. Not possible once anything has shipped.</p>
                <input class="input" type="text" wire:model="cancelReason" placeholder="Reason (required)">
                <button class="btn btn-danger btn-sm" style="margin-top:.5rem" wire:click="cancelOrder" wire:confirm="Cancel this order?">Cancel order</button>
            </div>
        @endif
    @endcan

    <div class="panel">
        <h2>History</h2>
        @foreach ($order->history as $h)
            <p style="margin:.2rem 0" wire:key="h-{{ $h->id }}">
                <span class="small muted">{{ $h->created_at->isoFormat('LLL') }}</span>
                &middot; <strong>{{ str_replace('_', ' ', $h->to_status) }}</strong>
                @if ($h->note): {{ $h->note }}@endif
            </p>
        @endforeach
    </div>
</div>
