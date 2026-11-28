<?php

namespace App\Domain\Payments\Actions;

use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Models\Invoice;
use Illuminate\Support\Facades\DB;

class IssueInvoice
{
    /** Idempotent: an order has at most one final invoice. Call inside a transaction. */
    public function handle(Order $order): Invoice
    {
        if ($existing = Invoice::where('order_id', $order->id)->first()) {
            return $existing;
        }

        $year = (int) now()->format('Y');

        DB::table('invoice_counters')->insertOrIgnore(['year' => $year, 'last_number' => 0]);

        $counter = DB::table('invoice_counters')->where('year', $year)->lockForUpdate()->first();
        $next = $counter->last_number + 1;
        DB::table('invoice_counters')->where('year', $year)->update(['last_number' => $next]);

        return Invoice::create([
            'order_id' => $order->id,
            'number' => sprintf('INV-%d-%06d', $year, $next),
            'total_minor' => $order->total_minor,
            'currency' => $order->currency,
            'issued_at' => now(),
        ]);
    }
}
