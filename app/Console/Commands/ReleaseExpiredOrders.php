<?php

namespace App\Console\Commands;

use App\Domain\Orders\Actions\CancelOrder;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Enums\PaymentStatus;
use App\Domain\Orders\Models\Order;
use Illuminate\Console\Command;

class ReleaseExpiredOrders extends Command
{
    protected $signature = 'orders:release-expired';

    protected $description = 'Cancel unpaid orders whose stock reservation has expired and release their stock';

    public function handle(CancelOrder $cancel): int
    {
        $released = 0;

        // Only orders still awaiting payment. An order whose payment is processing keeps its stock (Phase 5).
        Order::query()
            ->where('status', OrderStatus::PendingPayment)
            ->where('payment_status', PaymentStatus::Pending)
            ->whereNotNull('reservation_expires_at')
            ->where('reservation_expires_at', '<', now())
            ->orderBy('id')
            ->chunkById(100, function ($orders) use ($cancel, &$released) {
                foreach ($orders as $order) {
                    if ($cancel->handle($order, 'Reservation expired')) {
                        $released++;
                    }
                }
            });

        $this->info("Released {$released} expired order(s).");

        return self::SUCCESS;
    }
}
