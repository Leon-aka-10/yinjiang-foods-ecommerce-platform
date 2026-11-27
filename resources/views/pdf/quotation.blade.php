<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $quotation->label() }}</title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #222; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        h2 { font-size: 12px; margin: 16px 0 4px; border-bottom: 1px solid #999; padding-bottom: 2px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #3b2314; color: #fff; text-align: left; padding: 5px; font-size: 9px; }
        td { padding: 5px; border-bottom: 1px solid #ddd; vertical-align: top; }
        .right { text-align: right; }
        .muted { color: #666; }
        .totals td { border: 0; padding: 2px 5px; }
        .grand td { border-top: 2px solid #3b2314; font-weight: bold; font-size: 11px; }
        .draft { color: #b00; font-weight: bold; font-size: 14px; }
        .cols td { border: 0; width: 50%; padding: 0 8px 0 0; }
    </style>
</head>
<body>
    @if ($quotation->isDraft())<p class="draft">DRAFT: not yet sent to the customer</p>@endif

    <table class="cols"><tr>
        <td>
            <h1>QUOTATION</h1>
            <strong>{{ $quotation->label() }}</strong><br>
            RFQ {{ $quotation->rfq->reference }}<br>
            @if ($quotation->sent_at)Issued: {{ $quotation->sent_at->format('j F Y') }}<br>@endif
            Valid until: <strong>{{ $quotation->valid_until?->format('j F Y') ?? 'n/a' }}</strong>
        </td>
        <td class="right">
            <strong>{{ $company['name'] }}</strong><br>
            {!! nl2br(e($company['address'])) !!}<br>
            {{ $company['email'] }} {{ $company['phone'] }}
        </td>
    </tr></table>

    <h2>Customer</h2>
    <p>
        <strong>{{ $quotation->rfq->company_name }}</strong><br>
        {{ $quotation->rfq->contact_name }} &middot; {{ $quotation->rfq->contact_email }} &middot; {{ $quotation->rfq->contact_phone }}<br>
        @php($a = $quotation->rfq->ship_to)
        Ship to: {{ $a['recipient_name'] }}, {{ $a['address_line1'] }}@if (! empty($a['address_line2'])), {{ $a['address_line2'] }}@endif,
        {{ $a['city'] }} {{ $a['postal_code'] ?? '' }}, {{ \App\Support\CountryList::name($a['country_code']) }}
        @if ($quotation->rfq->destination_port)<br>Destination port: {{ $quotation->rfq->destination_port }}@endif
    </p>

    <h2>Items</h2>
    <table>
        <thead><tr><th>#</th><th>Product</th><th>Packaging</th><th class="right">Quantity</th><th class="right">Unit price</th><th class="right">Total</th></tr></thead>
        <tbody>
            @foreach ($quotation->items as $i => $item)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td><strong>{{ $item->name_snapshot }}</strong><br><span class="muted">{{ $item->sku_snapshot }}</span>@if ($item->description)<br>{{ $item->description }}@endif</td>
                    <td>{{ $item->packaging_snapshot }}</td>
                    <td class="right">{{ number_format($item->quantity) }}</td>
                    <td class="right">{{ $item->unitPrice()->format('en') }}</td>
                    <td class="right">{{ $item->lineTotal()->format('en') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals" style="margin-top:8px;width:45%;margin-left:55%">
        <tr><td>Subtotal</td><td class="right">{{ $quotation->subtotal()->format('en') }}</td></tr>
        @if ($quotation->discount_minor > 0)<tr><td>Discount</td><td class="right">-{{ $quotation->discount()->format('en') }}</td></tr>@endif
        @if ($quotation->shipping_minor > 0)<tr><td>Shipping</td><td class="right">{{ $quotation->shipping()->format('en') }}</td></tr>@endif
        @if ($quotation->tax_minor > 0)<tr><td>Tax</td><td class="right">{{ $quotation->tax()->format('en') }}</td></tr>@endif
        <tr class="grand"><td>Total ({{ $quotation->currency }})</td><td class="right">{{ $quotation->total()->format('en') }}</td></tr>
    </table>

    <h2>Terms</h2>
    <p>
        @if ($quotation->incoterm)Incoterm: <strong>{{ $quotation->incoterm }}</strong><br>@endif
        @if ($quotation->deposit_percent !== null)Deposit: <strong>{{ $quotation->deposit_percent }}%</strong> on acceptance, balance as agreed.<br>@endif
        @if ($quotation->payment_terms){!! nl2br(e($quotation->payment_terms)) !!}@endif
    </p>

    @if ($quotation->customer_notes)
        <h2>Notes</h2>
        <p>{!! nl2br(e($quotation->customer_notes)) !!}</p>
    @endif

    <p class="muted" style="margin-top:20px">
        Prices are in {{ $quotation->currency }} and exclude any import duties or taxes in the destination country unless stated above.
        This quotation is valid until the date shown and is subject to acceptance through our website.
    </p>
</body>
</html>
