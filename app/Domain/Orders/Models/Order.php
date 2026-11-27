<?php

namespace App\Domain\Orders\Models;

use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Enums\OrderType;
use App\Domain\Orders\Enums\PaymentStatus;
use App\Domain\Quotations\Models\Quotation;
use App\Models\User;
use App\Support\Concerns\HasPublicId;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use HasPublicId, SoftDeletes;

    protected $fillable = [
        'reference', 'idempotency_key', 'user_id', 'quotation_id', 'order_type', 'status', 'payment_status',
        'currency', 'currency_precision', 'subtotal_minor', 'discount_minor', 'shipping_minor', 'tax_minor', 'total_minor',
        'payment_terms', 'deposit_percent', 'incoterm',
        'customer_email', 'customer_phone', 'shipping_address', 'billing_address', 'shipping_zone_name', 'notes',
        'placed_at', 'reservation_expires_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'order_type' => OrderType::class,
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'shipping_address' => 'array',
            'billing_address' => 'array',
            'placed_at' => 'datetime',
            'reservation_expires_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function history(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }

    /** Rebuild Money using the precision stored with the order, never today's config. */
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

    public function isWholesale(): bool
    {
        return $this->order_type === OrderType::Wholesale;
    }

    public function isCancellable(): bool
    {
        return $this->status === OrderStatus::PendingPayment
            && $this->payment_status === PaymentStatus::Pending;
    }
}
