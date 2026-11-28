<?php

namespace App\Domain\Payments\Enums;

enum PaymentKind: string
{
    case Full = 'full';
    case Deposit = 'deposit';
    case Balance = 'balance';

    public function label(): string
    {
        return match ($this) {
            self::Full => __('Full payment'),
            self::Deposit => __('Deposit'),
            self::Balance => __('Balance payment'),
        };
    }
}
