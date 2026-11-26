<?php

namespace App\Domain\Identity\Enums;

enum AccountStatus: string
{
    case Active = 'active';
    case PendingApproval = 'pending_approval';
    case Suspended = 'suspended';
}
