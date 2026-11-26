<?php

namespace App\Domain\Pricing\Services;

/** The currency the visitor chose to browse in: session, then saved preference, then default. */
final class CurrentCurrency
{
    public static function code(): string
    {
        $code = session('currency')
            ?? auth()->user()?->preference?->currency
            ?? config('commerce.default_currency');

        return array_key_exists($code, config('commerce.currencies'))
            ? $code
            : config('commerce.default_currency');
    }
}
