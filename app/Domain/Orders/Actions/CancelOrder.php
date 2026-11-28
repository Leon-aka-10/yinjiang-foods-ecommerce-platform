<?php

namespace App\Domain\Orders\Actions;

use App\Domain\Inventory\Services\InventoryService;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Enums\PaymentStatus;
use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CancelOrder
{
    public function __construct(private InventoryService $inventory) {}

    /** @return bool true if the order was cancelled now; false if it was no longer cancellable */
    public function handle(Order $order, string $reason, ?User $actor = null): bool
    {
        return DB::transaction(function () use ($order, $reason, $actor) {
            // Lock the order row: a concurrent payment confirmation and a cancellation cannot both win.
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== OrderStatus::PendingPayment || $locked->payment_status !== PaymentStatus::Pending) {
                return false;
            }

            $this->inventory->releaseForOrder($locked);

            // Payment attempts still waiting for money are abandoned with the order.
            Payment::where('order_id', $locked->id)
                ->where('status', PaymentRecordStatus::Pending->value)
                ->update(['status' => PaymentRecordStatus::Cancelled->value, 'failure_reason' => 'order cancelled']);

            $locked->update([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
                'reservation_expires_at' => null,
            ]);

            $locked->history()->create([
                'from_status' => OrderStatus::PendingPayment->value,
                'to_status' => OrderStatus::Cancelled->value,
                'note' => $reason,
                'user_id' => $actor?->id,
            ]);

            return true;
        });
    }
}
