<?php

namespace App\Domain\Catalog\Enums;

enum PurchaseMode: string
{
    case Retail = 'retail';
    case Wholesale = 'wholesale';
    case Both = 'both';
    case EnquiryOnly = 'enquiry_only';

    public function allowsRetail(): bool
    {
        return in_array($this, [self::Retail, self::Both], true);
    }

    public function allowsWholesale(): bool
    {
        return in_array($this, [self::Wholesale, self::Both], true);
    }
}
