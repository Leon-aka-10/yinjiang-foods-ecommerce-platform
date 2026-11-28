<div>
    <div class="page-title">
        <h1>Reports</h1>
        <a class="btn btn-outline" href="{{ route('admin.reports.orders-csv', ['from' => $from, 'to' => $to]) }}">Export orders (CSV)</a>
    </div>

    <div class="filters">
        <div><label class="label">From</label><input class="input" type="date" wire:model.live="from"></div>
        <div><label class="label">To</label><input class="input" type="date" wire:model.live="to">@error('to')<p class="error">{{ $message }}</p>@enderror</div>
        <div>
            <label class="label">Currency (tables below)</label>
            <select class="input" wire:model.live="currency">@foreach (array_keys(config('commerce.currencies')) as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach</select>
        </div>
        <div>
            <label class="label">Group by</label>
            <select class="input" wire:model.live="granularity"><option value="day">Day</option><option value="month">Month</option></select>
        </div>
    </div>
    <p class="muted small">Dates are UTC. Totals are per currency and are never added together across currencies. Cancelled orders are excluded from sales.</p>

    <div class="panel">
        <h2>Sales by currency</h2>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Currency</th><th>Orders</th><th>Sales</th><th>Retail</th><th>Wholesale</th></tr></thead>
                <tbody>
                    @forelse ($salesByCurrency as $row)
                        <tr><td>{{ $row->currency }}</td><td>{{ $row->orders }}</td><td>{{ $this->money((int) $row->total, $row->currency) }}</td><td>{{ $this->money((int) $row->retail, $row->currency) }}</td><td>{{ $this->money((int) $row->wholesale, $row->currency) }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="muted">No orders in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <h2>Money collected (payments received minus refunds)</h2>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Currency</th><th>Received</th><th>Refunded</th><th>Net</th></tr></thead>
                <tbody>
                    @forelse ($collected as $row)
                        <tr><td>{{ $row['currency'] }}</td><td>{{ $this->money($row['paid'], $row['currency']) }}</td><td>{{ $this->money($row['refunded'], $row['currency']) }}</td><td>{{ $this->money($row['net'], $row['currency']) }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="muted">No payments in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <h2>Sales by {{ $granularity }} ({{ $currency }})</h2>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Period</th><th>Orders</th><th>Sales</th><th>Retail</th><th>Wholesale</th></tr></thead>
                <tbody>
                    @forelse ($byPeriod as $row)
                        <tr wire:key="p-{{ $row['period'] }}"><td>{{ $row['period'] }}</td><td>{{ $row['orders'] }}</td><td>{{ $this->money($row['total']) }}</td><td>{{ $this->money($row['retail']) }}</td><td>{{ $this->money($row['wholesale']) }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="muted">Nothing in this currency and period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="field-grid" style="grid-template-columns:repeat(auto-fit,minmax(380px,1fr))">
        <div class="panel" style="margin:0">
            <h2>Best-selling products ({{ $currency }})</h2>
            <table class="table">
                <thead><tr><th>SKU</th><th>Product</th><th>Qty</th><th>Revenue</th></tr></thead>
                <tbody>
                    @forelse ($topProducts as $p)
                        <tr wire:key="t-{{ $p->sku }}"><td>{{ $p->sku }}</td><td>{{ $p->name }}</td><td>{{ number_format((int) $p->quantity) }}</td><td>{{ $this->money((int) $p->revenue) }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="muted">No sales.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="panel" style="margin:0">
            <h2>Sales by ship-to country ({{ $currency }})</h2>
            <table class="table">
                <thead><tr><th>Country</th><th>Orders</th><th>Sales</th></tr></thead>
                <tbody>
                    @forelse ($byCountry as $row)
                        <tr wire:key="c-{{ $row['country'] }}"><td>{{ \App\Support\CountryList::name($row['country']) }} ({{ $row['country'] }})</td><td>{{ $row['orders'] }}</td><td>{{ $this->money($row['total']) }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="muted">No sales.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel" style="margin-top:1.1rem">
        <h2>Quotation conversion</h2>
        <p style="margin:0">
            RFQs submitted: <strong>{{ $funnel['rfqs_submitted'] }}</strong> &middot;
            RFQs quoted: <strong>{{ $funnel['rfqs_quoted'] }}</strong> &middot;
            Quotations accepted: <strong>{{ $funnel['quotations_accepted'] }}</strong> &middot;
            Conversion (accepted / quoted): <strong>{{ $funnel['conversion_percent'] !== null ? $funnel['conversion_percent'] . '%' : 'n/a' }}</strong>
        </p>
        @foreach ($funnel['pending'] as $p)
            <p class="small muted" style="margin:.4rem 0 0">Waiting for a customer answer: {{ $p->quotations }} quotation(s) worth {{ $this->money((int) $p->value, $p->currency) }}</p>
        @endforeach
    </div>

    <div class="panel">
        <h2>Outstanding payments ({{ $currency }})</h2>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Order</th><th>Placed</th><th>Type</th><th>Payment</th><th>Total</th><th>Outstanding</th><th></th></tr></thead>
                <tbody>
                    @forelse ($outstanding as $row)
                        <tr wire:key="o-{{ $row['order']->id }}">
                            <td>{{ $row['order']->reference }}</td>
                            <td>{{ $row['order']->placed_at->isoFormat('LL') }}</td>
                            <td>{{ $row['order']->order_type->value }}</td>
                            <td>{{ $row['order']->payment_status->label() }}</td>
                            <td>{{ $this->money($row['order']->total_minor) }}</td>
                            <td><strong>{{ $this->money($row['outstanding']) }}</strong></td>
                            <td><a class="btn btn-outline btn-sm" href="{{ route('admin.orders.show', $row['order']) }}">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="muted">Nothing outstanding.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
