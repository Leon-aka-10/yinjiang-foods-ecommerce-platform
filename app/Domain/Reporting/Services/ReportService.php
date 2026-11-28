<?php

namespace App\Domain\Reporting\Services;

use App\Domain\Orders\Enums\OrderType;
use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Models\OrderItem;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Models\Refund;
use App\Domain\Quotations\Models\Quotation;
use App\Domain\RFQ\Models\Rfq;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class ReportService
{
    /** Orders placed in the range, excluding cancelled ones, per currency. */
    public function salesByCurrency(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return Order::query()
            ->where('status', '!=', 'cancelled')
            ->whereBetween('placed_at', [$from, $to])
            ->selectRaw("currency, COUNT(*) as orders, SUM(total_minor) as total,
                SUM(CASE WHEN order_type = 'retail' THEN total_minor ELSE 0 END) as retail,
                SUM(CASE WHEN order_type = 'wholesale' THEN total_minor ELSE 0 END) as wholesale")
            ->groupBy('currency')
            ->orderBy('currency')
            ->get();
    }

    /** Money actually collected in the range: payments received minus refunds recorded, per currency. */
    public function collectedByCurrency(CarbonInterface $from, CarbonInterface $to): Collection
    {
        $paid = Payment::where('status', 'paid')->whereBetween('paid_at', [$from, $to])
            ->selectRaw('currency, SUM(received_minor) as total')->groupBy('currency')->pluck('total', 'currency');

        $refunded = Refund::whereBetween('created_at', [$from, $to])
            ->selectRaw('currency, SUM(amount_minor) as total')->groupBy('currency')->pluck('total', 'currency');

        return $paid->keys()->merge($refunded->keys())->unique()->sort()->values()->map(fn ($currency) => [
            'currency' => $currency,
            'paid' => (int) ($paid[$currency] ?? 0),
            'refunded' => (int) ($refunded[$currency] ?? 0),
            'net' => (int) ($paid[$currency] ?? 0) - (int) ($refunded[$currency] ?? 0),
        ]);
    }

    /** @return Collection<int, array{period: string, orders: int, total: int, retail: int, wholesale: int}> */
    public function salesByPeriod(CarbonInterface $from, CarbonInterface $to, string $currency, string $granularity = 'day'): Collection
    {
        $format = $granularity === 'month' ? 'Y-m' : 'Y-m-d';

        return Order::query()
            ->where('status', '!=', 'cancelled')
            ->where('currency', $currency)
            ->whereBetween('placed_at', [$from, $to])
            ->get(['id', 'placed_at', 'total_minor', 'order_type'])
            ->groupBy(fn (Order $order) => $order->placed_at->format($format))
            ->map(fn (Collection $group, string $period) => [
                'period' => $period,
                'orders' => $group->count(),
                'total' => (int) $group->sum('total_minor'),
                'retail' => (int) $group->where('order_type', OrderType::Retail)->sum('total_minor'),
                'wholesale' => (int) $group->where('order_type', OrderType::Wholesale)->sum('total_minor'),
            ])
            ->sortKeys()
            ->values();
    }

    public function topProducts(CarbonInterface $from, CarbonInterface $to, string $currency, int $limit = 15): Collection
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNull('orders.deleted_at')
            ->where('orders.status', '!=', 'cancelled')
            ->where('orders.currency', $currency)
            ->whereBetween('orders.placed_at', [$from, $to])
            ->selectRaw('order_items.sku_snapshot as sku, MAX(order_items.name_snapshot) as name,
                SUM(order_items.quantity) as quantity, SUM(order_items.line_total_minor) as revenue')
            ->groupBy('order_items.sku_snapshot')
            ->orderByDesc('quantity')
            ->limit($limit)
            ->get();
    }

    /** @return Collection<int, array{country: string, orders: int, total: int}> */
    public function salesByCountry(CarbonInterface $from, CarbonInterface $to, string $currency): Collection
    {
        return Order::query()
            ->where('status', '!=', 'cancelled')
            ->where('currency', $currency)
            ->whereBetween('placed_at', [$from, $to])
            ->get(['id', 'total_minor', 'shipping_address'])
            ->groupBy(fn (Order $order) => $order->shipping_address['country_code'] ?? '??')
            ->map(fn (Collection $group, string $country) => [
                'country' => $country,
                'orders' => $group->count(),
                'total' => (int) $group->sum('total_minor'),
            ])
            ->sortByDesc('total')
            ->values();
    }

    /** Orders not cancelled that still owe money, with the amount outstanding. */
    public function outstanding(string $currency, int $limit = 200): Collection
    {
        return Order::query()
            ->where('status', '!=', 'cancelled')
            ->where('currency', $currency)
            ->whereIn('payment_status', ['pending', 'processing', 'partially_paid'])
            ->withSum(['payments as paid_minor' => fn ($q) => $q->where('status', 'paid')], 'received_minor')
            ->withSum('refunds as refunded_minor', 'amount_minor')
            ->orderBy('placed_at')
            ->limit($limit)
            ->get()
            ->map(fn (Order $order) => [
                'order' => $order,
                'outstanding' => max(0, $order->total_minor - ((int) $order->paid_minor - (int) $order->refunded_minor)),
            ]);
    }

    /** RFQ to quotation to acceptance, for the range, plus quotations still waiting for a customer. */
    public function quotationFunnel(CarbonInterface $from, CarbonInterface $to): array
    {
        $submitted = Rfq::whereBetween('submitted_at', [$from, $to])->count();

        $quoted = Quotation::whereNotNull('sent_at')->whereBetween('sent_at', [$from, $to])->distinct()->count('rfq_id');
        $accepted = Quotation::where('status', 'accepted')->whereBetween('responded_at', [$from, $to])->count();

        $pending = Quotation::where('status', 'sent')
            ->whereDate('valid_until', '>=', now()->toDateString())
            ->selectRaw('currency, COUNT(*) as quotations, SUM(total_minor) as value')
            ->groupBy('currency')
            ->orderBy('currency')
            ->get();

        return [
            'rfqs_submitted' => $submitted,
            'rfqs_quoted' => $quoted,
            'quotations_accepted' => $accepted,
            // A percentage for display only. Never used in money calculations.
            'conversion_percent' => $quoted > 0 ? round($accepted / $quoted * 100, 1) : null,
            'pending' => $pending,
        ];
    }
}
