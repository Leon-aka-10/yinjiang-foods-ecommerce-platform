<?php

namespace App\Domain\Shipping\Enums;

enum ShipmentStatus: string
{
    case Preparing = 'preparing';
    case Shipped = 'shipped';
    case InTransit = 'in_transit';
    case Delivered = 'delivered';
    case Exception = 'exception';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Preparing => __('Preparing'),
            self::Shipped => __('Shipped'),
            self::InTransit => __('In transit'),
            self::Delivered => __('Delivered'),
            self::Exception => __('Delivery exception'),
            self::Cancelled => __('Cancelled'),
        };
    }
}
