<?php

namespace App\Domain\Payments\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentProof extends Model
{
    protected $fillable = ['payment_id', 'user_id', 'path', 'original_name', 'mime', 'size_kb', 'status'];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
