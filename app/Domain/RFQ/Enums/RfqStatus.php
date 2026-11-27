<?php

namespace App\Domain\RFQ\Enums;

enum RfqStatus: string
{
    case Submitted = 'submitted';
    case InReview = 'in_review';
    case Quoted = 'quoted';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => __('Submitted'),
            self::InReview => __('In review'),
            self::Quoted => __('Quoted'),
            self::Accepted => __('Accepted'),
            self::Rejected => __('Rejected'),
            self::Cancelled => __('Cancelled'),
            self::Expired => __('Expired'),
        };
    }
}
