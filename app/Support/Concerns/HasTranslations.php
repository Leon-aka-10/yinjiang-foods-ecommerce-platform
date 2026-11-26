<?php

namespace App\Support\Concerns;

use Illuminate\Database\Eloquent\Model;

/** For models with a `translations()` hasMany relation keyed by `locale`. */
trait HasTranslations
{
    public function translation(?string $locale = null): ?Model
    {
        $locale ??= app()->getLocale();
        $translations = $this->loadMissing('translations')->translations;

        return $translations->firstWhere('locale', $locale)
            ?? $translations->firstWhere('locale', config('app.fallback_locale'));
    }

    public function trans(string $field, ?string $locale = null): ?string
    {
        return $this->translation($locale)?->{$field};
    }
}
