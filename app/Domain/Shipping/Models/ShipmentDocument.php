<?php

namespace App\Domain\Shipping\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentDocument extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'shipment_id', 'uploaded_by', 'type', 'path', 'original_name', 'mime', 'size_kb', 'visible_to_customer',
    ];

    protected function casts(): array
    {
        return ['visible_to_customer' => 'boolean'];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }
}
