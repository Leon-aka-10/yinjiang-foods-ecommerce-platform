<?php

namespace App\Domain\Payments\Enums;

enum PaymentMethod: string
{
    case Online = 'online';
    case BankTransfer = 'bank_transfer';

    public function label(): string
    {
        return match ($this) {
            self::Online => __('Online payment'),
            self::BankTransfer => __('Bank transfer'),
        };
    }
}
