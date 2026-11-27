<?php

namespace App\Support;

use Symfony\Component\Intl\Countries;
use Throwable;

/** Localised country names (ISO 3166-1 alpha-2). */
final class CountryList
{
    private static function locale(): string
    {
        return app()->getLocale() === 'zh_CN' ? 'zh' : app()->getLocale();
    }

    public static function name(string $code): string
    {
        try {
            return Countries::getName(strtoupper($code), self::locale());
        } catch (Throwable) {
            return strtoupper($code);
        }
    }

    /** @return array<string,string> code => name, sorted by name */
    public static function all(): array
    {
        $names = Countries::getNames(self::locale());
        asort($names);

        return $names;
    }

    /** @param string[] $codes @return array<string,string> */
    public static function options(array $codes): array
    {
        $options = [];

        foreach ($codes as $code) {
            $options[strtoupper($code)] = self::name($code);
        }

        asort($options);

        return $options;
    }
}
