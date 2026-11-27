<?php

namespace App\Domain\Orders\Enums;

enum OrderType: string
{
    case Retail = 'retail';
    case Wholesale = 'wholesale';
}
