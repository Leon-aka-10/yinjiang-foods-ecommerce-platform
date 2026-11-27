<?php

namespace App\Domain\RFQ\Models;

use App\Domain\RFQ\Enums\RfqStatus;
use App\Domain\Quotations\Models\Quotation;
use App\Models\User;
use App\Support\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Rfq extends Model
{
    use HasPublicId, SoftDeletes;

    protected $table = 'rfqs';

    protected $fillable = [
        'reference', 'idempotency_key', 'user_id', 'assigned_to', 'status',
        'company_name', 'contact_name', 'contact_email', 'contact_phone',
        'destination_country', 'destination_port', 'incoterm', 'preferred_currency',
        'ship_to', 'requirements', 'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => RfqStatus::class,
            'ship_to' => 'array',
            'submitted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RfqItem::class);
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class)->orderBy('version');
    }

    public function events(): HasMany
    {
        return $this->hasMany(RfqEvent::class)->orderBy('id');
    }


    /** A customer may withdraw a request only before any quotation has been sent. */
    public function isCancellable(): bool
    {
        return in_array($this->status, [RfqStatus::Submitted, RfqStatus::InReview], true);
    }
}
