@props(['quotation', 'internal' => false])
@php($quotation->loadMissing('items'))
<div class="table-wrap">
    <table class="table">
        <thead><tr><th>{{ __('Product') }}</th><th>{{ __('Packaging') }}</th><th>{{ __('Quantity') }}</th><th>{{ __('Unit price') }}</th><th>{{ __('Total') }}</th></tr></thead>
        <tbody>
            @foreach ($quotation->items as $item)
                <tr>
                    <td><strong>{{ $item->displayName() }}</strong><br><span class="small muted">{{ $item->sku_snapshot }}</span>@if ($item->description)<br><span class="small">{{ $item->description }}</span>@endif</td>
                    <td>{{ $item->packaging_snapshot }}</td>
                    <td>{{ number_format($item->quantity) }}</td>
                    <td>{{ $item->unitPrice()->format() }}</td>
                    <td>{{ $item->lineTotal()->format() }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div style="max-width:340px;margin-left:auto;margin-top:1rem">
    <div class="summary-row"><span>{{ __('Subtotal') }}</span><span>{{ $quotation->subtotal()->format() }}</span></div>
    @if ($quotation->discount_minor > 0)<div class="summary-row"><span>{{ __('Discount') }}</span><span>-{{ $quotation->discount()->format() }}</span></div>@endif
    @if ($quotation->shipping_minor > 0)<div class="summary-row"><span>{{ __('Shipping') }}</span><span>{{ $quotation->shipping()->format() }}</span></div>@endif
    @if ($quotation->tax_minor > 0)<div class="summary-row"><span>{{ __('Tax') }}</span><span>{{ $quotation->tax()->format() }}</span></div>@endif
    <div class="summary-row summary-total"><span>{{ __('Total') }} ({{ $quotation->currency }})</span><span>{{ $quotation->total()->format() }}</span></div>
</div>

<dl style="margin-top:1rem">
    @if ($quotation->valid_until)<dt class="label">{{ __('Valid until') }}</dt><dd style="margin:0 0 .6rem">{{ $quotation->valid_until->isoFormat('LL') }}</dd>@endif
    @if ($quotation->incoterm)<dt class="label">{{ __('Incoterm') }}</dt><dd style="margin:0 0 .6rem">{{ $quotation->incoterm }}</dd>@endif
    @if ($quotation->deposit_percent !== null)<dt class="label">{{ __('Deposit') }}</dt><dd style="margin:0 0 .6rem">{{ $quotation->deposit_percent }}%</dd>@endif
    @if ($quotation->payment_terms)<dt class="label">{{ __('Payment terms') }}</dt><dd style="margin:0 0 .6rem;white-space:pre-line">{{ $quotation->payment_terms }}</dd>@endif
    @if ($quotation->customer_notes)<dt class="label">{{ __('Notes') }}</dt><dd style="margin:0;white-space:pre-line">{{ $quotation->customer_notes }}</dd>@endif
</dl>
