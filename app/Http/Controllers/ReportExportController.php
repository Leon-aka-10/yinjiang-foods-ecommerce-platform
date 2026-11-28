<?php

namespace App\Http\Controllers;

use App\Domain\Orders\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class ReportExportController extends Controller
{
    public function orders(Request $request)
    {
        $data = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);

        $from = CarbonImmutable::parse($data['from'])->startOfDay();
        $to = CarbonImmutable::parse($data['to'])->endOfDay();

        abort_if(abs($from->diffInDays($to)) > 366, 422, 'Choose a range of one year or less.');

        return response()->streamDownload(function () use ($from, $to) {
            $out = fopen('php://output', 'w');

            fputcsv($out, [
                'reference', 'placed_at_utc', 'customer_email', 'type', 'status', 'payment_status', 'currency',
                'subtotal', 'discount', 'shipping', 'tax', 'total', 'ship_to_country',
            ], ',', '"', '');

            Order::query()->whereBetween('placed_at', [$from, $to])->orderBy('id')->chunkById(500, function ($orders) use ($out) {
                foreach ($orders as $order) {
                    fputcsv($out, array_map([$this, 'safe'], [
                        $order->reference,
                        $order->placed_at->utc()->toIso8601String(),
                        $order->customer_email,
                        $order->order_type->value,
                        $order->status->value,
                        $order->payment_status->value,
                        $order->currency,
                        $order->subtotal()->toDecimalString(),
                        $order->discount()->toDecimalString(),
                        $order->shipping()->toDecimalString(),
                        $order->tax()->toDecimalString(),
                        $order->total()->toDecimalString(),
                        $order->shipping_address['country_code'] ?? '',
                    ]), ',', '"', '');
                }
            });

            fclose($out);
        }, "orders-{$data['from']}-to-{$data['to']}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Spreadsheet programs run cells that start with = + - or @ as formulas, so neutralise them. */
    public function safe(mixed $value): string
    {
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'" . $value : $value;
    }
}
