<?php

namespace App\Domain\Orders\Actions;

use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Enums\OrderType;
use App\Domain\Orders\Enums\PaymentStatus;
use App\Domain\Orders\Events\OrderPlaced;
use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Services\OrderReference;
use App\Domain\Quotations\Enums\QuotationStatus;
use App\Domain\Quotations\Exceptions\QuotationException;
use App\Domain\Quotations\Models\Quotation;

class ConvertQuotationToOrder
{
    /**
     * Must be called inside the transaction that holds the RFQ and quotation locks
     * (see RespondToQuotation). Idempotent: a quotation yields at most one order.
     */
    public function handle(Quotation $quotation): Order
    {
        if ($existing = Order::where('quotation_id', $quotation->id)->first()) {
            return $existing;
        }

        if ($quotation->status !== QuotationStatus::Accepted) {
            throw new QuotationException('Only an accepted quotation can become an order.');
        }

        $rfq = $quotation->rfq;
        $customer = $rfq->user;

        $order = Order::create([
            'reference' => OrderReference::generate(),
            'idempotency_key' => 'quotation-' . $quotation->id,
            'user_id' => $customer->id,
            'quotation_id' => $quotation->id,
            'order_type' => OrderType::Wholesale,
            'status' => OrderStatus::PendingPayment,
            'payment_status' => PaymentStatus::Pending,
            'currency' => $quotation->currency,
            'currency_precision' => $quotation->currency_precision,
            'subtotal_minor' => $quotation->subtotal_minor,
            'discount_minor' => $quotation->discount_minor,
            'shipping_minor' => $quotation->shipping_minor,
            'tax_minor' => $quotation->tax_minor,
            'total_minor' => $quotation->total_minor,
            'payment_terms' => $quotation->payment_terms,
            'deposit_percent' => $quotation->deposit_percent,
            'incoterm' => $quotation->incoterm,
            'customer_email' => $rfq->contact_email,
            'customer_phone' => $rfq->contact_phone,
            'shipping_address' => $rfq->ship_to,
            'billing_address' => $rfq->ship_to,
            'shipping_zone_name' => null,
            'notes' => null,
            'placed_at' => now(),
            'reservation_expires_at' => null, // no stock hold, so the expiry job never touches wholesale orders
        ]);

        foreach ($quotation->items as $item) {
            $order->items()->create([
                'variant_id' => $item->variant_id,
                'warehouse_id' => null,
                'sku_snapshot' => $item->sku_snapshot,
                'name_snapshot' => $item->name_snapshot,
                'name_snapshot_zh' => $item->name_snapshot_zh,
                'packaging_snapshot' => $item->packaging_snapshot,
                'quantity' => $item->quantity,
                'unit_price_minor' => $item->unit_price_minor,
                'line_total_minor' => $item->line_total_minor,
            ]);
        }

        $order->history()->create([
            'from_status' => null,
            'to_status' => OrderStatus::PendingPayment->value,
            'note' => "Created from quotation {$quotation->label()}",
            'user_id' => $customer->id,
        ]);

        $quotation->events()->create([
            'user_id' => $customer->id,
            'event_type' => 'converted_to_order',
            'metadata' => ['order' => $order->reference],
        ]);

        OrderPlaced::dispatch($order);

        return $order;
    }
}
