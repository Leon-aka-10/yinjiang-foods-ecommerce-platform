<?php

namespace App\Support;

/** Human-friendly, non-sequential references such as RFQ-261201-K7M2QX. */
final class ReferenceGenerator
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no 0/O/1/I

    /** @param class-string<\Illuminate\Database\Eloquent\Model> $modelClass */
    public static function make(string $prefix, string $modelClass, string $column = 'reference'): string
    {
        do {
            $suffix = '';

            for ($i = 0; $i < 6; $i++) {
                $suffix .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }

            $value = $prefix . '-' . now()->format('ymd') . '-' . $suffix;
        } while ($modelClass::query()->withoutGlobalScopes()->where($column, $value)->exists());

        return $value;
    }
}
