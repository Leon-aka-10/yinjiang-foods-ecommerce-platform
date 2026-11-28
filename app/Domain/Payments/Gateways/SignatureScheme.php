<?php

namespace App\Domain\Payments\Gateways;

/**
 * "t=<unix time>,v1=<hex HMAC-SHA256 of 't.payload'>", the scheme Stripe uses for webhooks.
 * The sandbox gateway uses the same scheme so the real verification code is exercised in development.
 */
final class SignatureScheme
{
    public static function sign(string $payload, string $secret, ?int $timestamp = null): string
    {
        $timestamp ??= time();

        return "t={$timestamp},v1=" . hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);
    }

    public static function verify(string $payload, ?string $header, string $secret, int $toleranceSeconds): bool
    {
        if ($header === null || $header === '' || $secret === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');

            if ($key === 't') {
                $timestamp = (int) $value;
            } elseif ($key === 'v1') {
                $signatures[] = $value;
            }
        }

        // Reject stale timestamps so a captured request cannot be replayed later.
        if (! $timestamp || abs(time() - $timestamp) > $toleranceSeconds) {
            return false;
        }

        $expected = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }
}
