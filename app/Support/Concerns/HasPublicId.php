<?php

namespace App\Support\Concerns;

use Illuminate\Support\Str;

/** ULID exposed in URLs/APIs; the numeric id stays internal. */
trait HasPublicId
{
    public static function bootHasPublicId(): void
    {
        static::creating(function ($model) {
            $model->public_id ??= (string) Str::ulid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}
