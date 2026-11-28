<?php

namespace App\Domain\Orders\Actions;

use App\Domain\Inventory\Services\InventoryService;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Services\OrderPaymentSync;
use App\Domain\Payments\Services\PaymentPlan;
use App\Domain\Shipping\Enums\ShipmentStatus;
use App\Domain\Shipping\Exceptions\FulfilmentException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AdminCancelOrder
{
    public function __construct(private InventoryService $inventory, private OrderPaymentSync $sync) {}

    public function handle(Order $order, string $reason, User $staff): Order
    {
        if (trim($reason) === '') {
            throw new FulfilmentException('A reason is required to cancel an order.');
        }

        return DB::transaction(function () use ($order, $reason, $staff) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [OrderStatus::PendingPayment, OrderStatus::Processing], true)) {
                throw new FulfilmentException('This order can no longer be cancelled.');
            }

            if ($locked->shipments()->whereNotNull('shipped_at')->where('status', '!=', ShipmentStatus::Cancelled->value)->exists()) {
                throw new FulfilmentException('Part of this order has shipped. Handle it as a return, not a cancellation.');
            }

            if (Payment::where('order_id', $locked->id)->where('status', PaymentRecordStatus::Processing->value)->exists()) {
                throw new FulfilmentException('A payment is awaiting verification. Verify or reject it before cancelling.');
            }

            $locked->shipments()->where('status', ShipmentStatus::Preparing->value)->update(['status' => ShipmentStatus::Cancelled->value]);

            // Retail orders hold a stock reservation; wholesale orders have none, so this is a no-op for them.
            $this->inventory->releaseForOrder($locked);

            Payment::where('order_id', $locked->id)
                ->where('status', PaymentRecordStatus::Pending->value)
                ->update(['status' => PaymentRecordStatus::Cancelled->value, 'failure_reason' => 'order cancelled by staff']);

            $from = $locked->status;

            $locked->update([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
                'reservation_expires_at' => null,
            ]);

            $locked->history()->create([
                'from_status' => $from->value,
                'to_status' => OrderStatus::Cancelled->value,
                'note' => $reason,
                'user_id' => $staff->id,
            ]);

            if (PaymentPlan::netPaidMinor($locked) > 0) {
                $locked->history()->create([
                    'from_status' => OrderStatus::Cancelled->value,
                    'to_status' => OrderStatus::Cancelled->value,
                    'note' => 'Payment already received: refund required',
                    'user_id' => $staff->id,
                ]);
            }

            return $this->sync->sync($locked);
        });
    }
}
