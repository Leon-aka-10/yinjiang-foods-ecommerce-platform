<?php

namespace App\Domain\Payments\Services;

/** The company's bank account for a currency, from configuration (never from the database or git). */
final class BankDetails
{
    /** @return array<string, string>|null */
    public static function forCurrency(string $currency): ?array
    {
        $accounts = config('payments.bank_transfer.accounts', []);

        return $accounts[strtoupper($currency)] ?? $accounts['*'] ?? null;
    }
}
