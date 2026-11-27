<?php

namespace App\Domain\Quotations\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['quotation_id', 'user_id', 'event_type', 'note', 'metadata'];

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
