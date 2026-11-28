<?php

namespace App\Domain\Payments\Models;

use App\Domain\Orders\Models\Order;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    protected $fillable = [
        'payment_id', 'order_id', 'amount_minor', 'currency', 'reason', 'status', 'provider_reference', 'created_by',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function amount(): Money
    {
        return Money::fromSnapshot($this->amount_minor, $this->currency, $this->payment->currency_precision);
    }
}
