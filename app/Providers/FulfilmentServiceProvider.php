<?php

namespace App\Providers;

use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Models\OrderNote;
use App\Domain\Shipping\Models\Shipment;
use Illuminate\Support\ServiceProvider;

class FulfilmentServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Order::resolveRelationUsing('shipments', fn (Order $order) => $order->hasMany(Shipment::class)->orderBy('id'));
        Order::resolveRelationUsing('staffNotes', fn (Order $order) => $order->hasMany(OrderNote::class)->orderBy('id'));
    }
}
