<?php

namespace App\Domain\RFQ\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RfqEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['rfq_id', 'user_id', 'event_type', 'note', 'metadata'];

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
