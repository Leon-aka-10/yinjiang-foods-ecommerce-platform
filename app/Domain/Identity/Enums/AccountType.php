<?php

namespace App\Domain\Identity\Enums;

enum AccountType: string
{
    case Retail = 'retail';
    case Wholesale = 'wholesale';
    case Staff = 'staff';
}
