<?php

namespace App\Support;

use InvalidArgumentException;

/** Parses user-typed decimal strings ("5.99") into integer minor units. No floats. */
final class MoneyParser
{
    public static function toMinor(string $input, string $currency): int
    {
        $currency = strtoupper($currency);
        $precision = config("commerce.currencies.$currency");

        if ($precision === null) {
            throw new InvalidArgumentException("Unsupported currency [$currency].");
        }

        $value = trim($input);

        // Digits with an optional '.' decimal part. Commas are rejected on purpose:
        // "5,99" is a decimal comma in some locales and a thousands separator in others.
        if (! preg_match('/^\d+(\.\d+)?$/', $value)) {
            throw new InvalidArgumentException("Invalid amount [$input]. Use digits and a '.' decimal point.");
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        if (strlen($fraction) > $precision && trim(substr($fraction, $precision), '0') !== '') {
            throw new InvalidArgumentException("Amount [$input] has more than $precision decimal places for $currency.");
        }

        $fraction = str_pad(substr($fraction, 0, $precision), $precision, '0');

        return (int) ($whole . $fraction);
    }
}
