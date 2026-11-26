<?php

namespace App\Domain\Catalog\Models;

use Illuminate\Database\Eloquent\Model;

class ProductTranslation extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'product_id', 'locale', 'name', 'slug', 'description', 'ingredients', 'storage_conditions',
    ];
}
