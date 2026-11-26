<?php

namespace App\Domain\Catalog\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ProductImage extends Model
{
    protected $fillable = ['product_id', 'path', 'alt_text', 'sort_order'];

    /** Public URL on whichever disk holds media (local public disk, or S3/CloudFront). */
    protected function url(): Attribute
    {
        return Attribute::get(fn () => Storage::disk(config('commerce.media_disk'))->url($this->path));
    }
}
