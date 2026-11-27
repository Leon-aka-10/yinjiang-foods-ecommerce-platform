<?php

namespace App\Domain\Quotations\Models;

use App\Domain\Orders\Models\Order;
use App\Domain\Quotations\Enums\QuotationStatus;
use App\Domain\RFQ\Models\Rfq;
use App\Models\User;
use App\Support\Concerns\HasPublicId;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Commercial record: never soft-deleted, and immutable once it leaves draft. */
class Quotation extends Model
{
    use HasPublicId;

    protected $fillable = [
        'rfq_id', 'number', 'version', 'supersedes_id', 'status',
        'currency', 'currency_precision',
        'subtotal_minor', 'discount_minor', 'shipping_minor', 'tax_minor', 'total_minor',
        'incoterm', 'payment_terms', 'deposit_percent', 'valid_until',
        'customer_notes', 'internal_notes', 'revision_notes', 'response_note',
        'prepared_by', 'sent_at', 'responded_at', 'expired_at', 'pdf_path',
    ];

    protected function casts(): array
    {
        return [
            'status' => QuotationStatus::class,
            'valid_until' => 'date',
            'sent_at' => 'datetime',
            'responded_at' => 'datetime',
            'expired_at' => 'datetime',
        ];
    }

    public function rfq(): BelongsTo
    {
        return $this->belongsTo(Rfq::class)->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class)->orderBy('id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(QuotationEvent::class)->orderBy('id');
    }

    public function preparedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    public function supersedes(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supersedes_id');
    }

    public function order(): HasOne
    {
        return $this->hasOne(Order::class, 'quotation_id');
    }

    public function label(): string
    {
        return $this->number . '-V' . $this->version;
    }

    public function money(int $minor): Money
    {
        return Money::fromSnapshot($minor, $this->currency, $this->currency_precision);
    }

    public function subtotal(): Money
    {
        return $this->money($this->subtotal_minor);
    }

    public function discount(): Money
    {
        return $this->money($this->discount_minor);
    }

    public function shipping(): Money
    {
        return $this->money($this->shipping_minor);
    }

    public function tax(): Money
    {
        return $this->money($this->tax_minor);
    }

    public function total(): Money
    {
        return $this->money($this->total_minor);
    }

    public function isDraft(): bool
    {
        return $this->status === QuotationStatus::Draft;
    }

    /** Valid through the end of the valid_until day (UTC). */
    public function hasExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->copy()->endOfDay()->isPast();
    }

    public function isOpenForResponse(): bool
    {
        return $this->status === QuotationStatus::Sent && ! $this->hasExpired();
    }
}
