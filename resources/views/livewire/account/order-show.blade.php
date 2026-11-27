@php($tz = auth()->user()->preference?->timezone ?? 'UTC')
<div class="container">
    <div class="page-title">
        <h1>{{ __('Order') }} {{ $order->reference }}</h1>
        <a class="btn btn-outline" href="{{ route('account.orders') }}">{{ __('My orders') }}</a>
    </div>

    <div class="panel">
        <span class="badge">{{ $order->status->label() }}</span>
        <span class="badge badge-warn">{{ $order->payment_status->label() }}</span>
        <p class="small muted" style="margin:.6rem 0 0">
            {{ __('Placed') }}: {{ $order->placed_at->timezone($tz)->isoFormat('LLL') }}
            @if ($order->reservation_expires_at && $order->isCancellable())
                &middot; {{ __('Stock is reserved for you until :time.', ['time' => $order->reservation_expires_at->timezone($tz)->isoFormat('LT')]) }}
            @endif
        </p>
        {{-- Phase 5: payment instructions and online payment button go here. --}}

        @can('cancel', $order)
            <button class="btn btn-danger btn-sm" style="margin-top:.8rem" wire:click="cancel" wire:confirm="{{ __('Cancel this order?') }}">{{ __('Cancel order') }}</button>
        @endcan
    </div>

    <div class="panel">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>{{ __('Product') }}</th><th>{{ __('Price') }}</th><th>{{ __('Quantity') }}</th><th>{{ __('Total') }}</th></tr></thead>
                <tbody>
                    @foreach ($order->items as $item)
                        <tr wire:key="i-{{ $item->id }}">
                            <td><strong>{{ $item->displayName() }}</strong><br><span class="small muted">{{ $item->packaging_snapshot }} &middot; {{ $item->sku_snapshot }}</span></td>
                            <td>{{ $item->unitPrice()->format() }}</td>
                            <td>{{ $item->quantity }}</td>
                            <td>{{ $item->lineTotal()->format() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="max-width:320px;margin-left:auto;margin-top:1rem">
            <div class="summary-row"><span>{{ __('Subtotal') }}</span><span>{{ $order->subtotal()->format() }}</span></div>
            <div class="summary-row"><span>{{ __('Shipping') }}</span><span>{{ $order->shipping()->format() }}</span></div>
            <div class="summary-row summary-total"><span>{{ __('Total') }}</span><span>{{ $order->total()->format() }}</span></div>
        </div>
    </div>

    <div class="field-grid" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr))">
        @foreach (['shipping_address' => __('Shipping address'), 'billing_address' => __('Billing address')] as $field => $label)
            @php($a = $order->{$field})
            <div class="panel">
                <h3>{{ $label }}</h3>
                <p style="margin:0">
                    <strong>{{ $a['recipient_name'] }}</strong>@if (! empty($a['company'])), {{ $a['company'] }}@endif<br>
                    {{ $a['address_line1'] }}@if (! empty($a['address_line2'])), {{ $a['address_line2'] }}@endif<br>
                    {{ $a['city'] }}@if (! empty($a['state'])), {{ $a['state'] }}@endif {{ $a['postal_code'] ?? '' }}<br>
                    {{ \App\Support\CountryList::name($a['country_code']) }}
                    @if (! empty($a['phone']))<br>{{ $a['phone'] }}@endif
                </p>
            </div>
        @endforeach
    </div>
</div>
