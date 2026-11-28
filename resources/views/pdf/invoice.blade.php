<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $proforma ? 'Proforma ' . $order->reference : $invoice?->number }}</title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #222; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        h2 { font-size: 12px; margin: 16px 0 4px; border-bottom: 1px solid #999; padding-bottom: 2px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #3b2314; color: #fff; text-align: left; padding: 5px; font-size: 9px; }
        td { padding: 5px; border-bottom: 1px solid #ddd; vertical-align: top; }
        .right { text-align: right; } .muted { color: #666; }
        .totals td { border: 0; padding: 2px 5px; }
        .grand td { border-top: 2px solid #3b2314; font-weight: bold; font-size: 11px; }
        .cols td { border: 0; width: 50%; padding: 0 8px 0 0; }
        .stamp { color: #2f6b3a; font-weight: bold; font-size: 14px; }
        .proforma { color: #8a5a00; font-weight: bold; font-size: 14px; }
    </style>
</head>
<body>
    <table class="cols"><tr>
        <td>
            <h1>{{ $proforma ? 'PROFORMA INVOICE' : 'INVOICE' }}</h1>
            @if ($proforma)
                <span class="proforma">Not a tax invoice. Payment is requested as shown below.</span><br>
                Order {{ $order->reference }}<br>
                Date: {{ now()->format('j F Y') }}
            @else
                <strong>{{ $invoice->number }}</strong><br>
                Order {{ $order->reference }}<br>
                Issued: {{ $invoice->issued_at->format('j F Y') }}<br>
                <span class="stamp">PAID IN FULL</span>
            @endif
        </td>
        <td class="right">
            <strong>{{ $company['name'] }}</strong><br>
            {!! nl2br(e($company['address'])) !!}<br>
            {{ $company['email'] }} {{ $company['phone'] }}
        </td>
    </tr></table>

    <h2>Bill to</h2>
    @php($b = $order->billing_address)
    <p>
        <strong>{{ $b['recipient_name'] }}</strong>@if (! empty($b['company'])), {{ $b['company'] }}@endif<br>
        {{ $b['address_line1'] }}@if (! empty($b['address_line2'])), {{ $b['address_line2'] }}@endif<br>
        {{ $b['city'] }} {{ $b['postal_code'] ?? '' }}, {{ \App\Support\CountryList::name($b['country_code']) }}<br>
        {{ $order->customer_email }}
    </p>

    <h2>Items</h2>
    <table>
        <thead><tr><th>#</th><th>Product</th><th>Packaging</th><th class="right">Qty</th><th class="right">Unit price</th><th class="right">Total</th></tr></thead>
        <tbody>
            @foreach ($order->items as $i => $item)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td><strong>{{ $item->name_snapshot }}</strong><br><span class="muted">{{ $item->sku_snapshot }}</span></td>
                    <td>{{ $item->packaging_snapshot }}</td>
                    <td class="right">{{ number_format($item->quantity) }}</td>
                    <td class="right">{{ $item->unitPrice()->format('en') }}</td>
                    <td class="right">{{ $item->lineTotal()->format('en') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals" style="margin-top:8px;width:45%;margin-left:55%">
        <tr><td>Subtotal</td><td class="right">{{ $order->subtotal()->format('en') }}</td></tr>
        @if ($order->discount_minor > 0)<tr><td>Discount</td><td class="right">-{{ $order->discount()->format('en') }}</td></tr>@endif
        @if ($order->shipping_minor > 0)<tr><td>Shipping</td><td class="right">{{ $order->shipping()->format('en') }}</td></tr>@endif
        @if ($order->tax_minor > 0)<tr><td>Tax</td><td class="right">{{ $order->tax()->format('en') }}</td></tr>@endif
        <tr class="grand"><td>Total ({{ $order->currency }})</td><td class="right">{{ $order->total()->format('en') }}</td></tr>
    </table>

    @if (! $proforma)
        <h2>Payments received</h2>
        <table>
            <thead><tr><th>Date</th><th>Method</th><th>Type</th><th class="right">Amount</th></tr></thead>
            <tbody>
                @foreach ($order->payments->where('status', \App\Domain\Payments\Enums\PaymentRecordStatus::Paid) as $payment)
                    <tr>
                        <td>{{ $payment->paid_at?->format('j M Y') }}</td>
                        <td>{{ $payment->method->label() }}</td>
                        <td>{{ $payment->kind->label() }}</td>
                        <td class="right">{{ $payment->received()?->format('en') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($order->isWholesale())
        <h2>Terms</h2>
        <p>
            @if ($order->incoterm)Incoterm: <strong>{{ $order->incoterm }}</strong><br>@endif
            @if ($order->deposit_percent !== null)Deposit: <strong>{{ $order->deposit_percent }}%</strong><br>@endif
            @if ($order->payment_terms){!! nl2br(e($order->payment_terms)) !!}@endif
        </p>
    @endif

    @if ($proforma && $bank)
        <h2>Pay by bank transfer</h2>
        <p>
            Account name: <strong>{{ $bank['account_name'] ?? '' }}</strong><br>
            Bank: {{ $bank['bank_name'] ?? '' }} {{ $bank['bank_address'] ?? '' }}<br>
            Account number: <strong>{{ $bank['account_number'] ?? '' }}</strong> &middot; SWIFT/BIC: {{ $bank['swift'] ?? '' }}<br>
            Reference: <strong>{{ $order->reference }}</strong> (please quote this on the transfer)
        </p>
    @endif
</body>
</html>
