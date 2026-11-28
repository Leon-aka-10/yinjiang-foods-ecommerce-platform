<?php

namespace App\Domain\Payments\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentTransaction extends Model
{
    protected $fillable = [
        'payment_id', 'type', 'provider', 'transaction_reference', 'status',
        'amount_minor', 'currency', 'payload', 'occurred_at',
    ];

    protected function casts(): array
    {
        return ['payload' => 'array', 'occurred_at' => 'datetime'];
    }
}
