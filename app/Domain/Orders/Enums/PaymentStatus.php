<?php

namespace App\Domain\Orders\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Paid = 'paid';
    case PartiallyPaid = 'partially_paid';
    case Failed = 'failed';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Awaiting payment'),
            self::Processing => __('Payment processing'),
            self::Paid => __('Paid'),
            self::PartiallyPaid => __('Partially paid'),
            self::Failed => __('Payment failed'),
            self::Refunded => __('Refunded'),
        };
    }
}
