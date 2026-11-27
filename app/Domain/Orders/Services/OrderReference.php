<?php

namespace App\Domain\Orders\Services;

use App\Domain\Orders\Models\Order;

/** Human-friendly, non-sequential references such as YJ-261129-K7M2QX. */
final class OrderReference
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no 0/O/1/I

    public static function generate(): string
    {
        do {
            $suffix = '';

            for ($i = 0; $i < 6; $i++) {
                $suffix .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }

            $reference = config('commerce.order_reference_prefix') . '-' . now()->format('ymd') . '-' . $suffix;
        } while (Order::withTrashed()->where('reference', $reference)->exists());

        return $reference;
    }
}
