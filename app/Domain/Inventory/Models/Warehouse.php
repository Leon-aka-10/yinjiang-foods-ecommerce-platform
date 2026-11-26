<?php

namespace App\Domain\Inventory\Models;

use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    protected $fillable = ['code', 'name', 'country_code', 'is_default'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }
}
