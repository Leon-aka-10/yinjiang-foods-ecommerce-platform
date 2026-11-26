<?php

namespace App\Domain\Inventory\Models;

use App\Domain\Inventory\Enums\MovementType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class InventoryMovement extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'variant_id', 'warehouse_id', 'movement_type', 'quantity',
        'reference_type', 'reference_id', 'note', 'created_by',
    ];

    protected function casts(): array
    {
        return ['movement_type' => MovementType::class];
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
