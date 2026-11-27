<?php

namespace App\Domain\Quotations\Enums;

enum QuotationStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case RevisionRequested = 'revision_requested';
    case Rejected = 'rejected';
    case Accepted = 'accepted';
    case Superseded = 'superseded';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Draft => __('Draft'),
            self::Sent => __('Sent'),
            self::RevisionRequested => __('Revision requested'),
            self::Rejected => __('Rejected'),
            self::Accepted => __('Accepted'),
            self::Superseded => __('Superseded'),
            self::Expired => __('Expired'),
        };
    }
}
