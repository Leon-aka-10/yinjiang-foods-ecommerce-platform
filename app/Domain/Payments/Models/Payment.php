<?php

namespace App\Domain\Payments\Models;

use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Enums\PaymentKind;
use App\Domain\Payments\Enums\PaymentMethod;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Models\User;
use App\Support\Concerns\HasPublicId;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    use HasPublicId;

    protected $fillable = [
        'order_id', 'method', 'provider', 'kind', 'status', 'currency', 'currency_precision',
        'amount_minor', 'received_minor', 'provider_reference', 'bank_reference', 'failure_reason',
        'rejection_note', 'expires_at', 'paid_at', 'verified_by', 'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'kind' => PaymentKind::class,
            'status' => PaymentRecordStatus::class,
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class)->withTrashed();
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function proofs(): HasMany
    {
        return $this->hasMany(PaymentProof::class)->orderBy('id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function money(int $minor): Money
    {
        return Money::fromSnapshot($minor, $this->currency, $this->currency_precision);
    }

    public function amount(): Money
    {
        return $this->money($this->amount_minor);
    }

    public function received(): ?Money
    {
        return $this->received_minor === null ? null : $this->money($this->received_minor);
    }

    /** A payment attempt that is still alive: waiting for money or for verification. */
    public function isOpen(): bool
    {
        return in_array($this->status, [PaymentRecordStatus::Pending, PaymentRecordStatus::Processing], true);
    }
}
