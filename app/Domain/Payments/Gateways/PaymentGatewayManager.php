<?php

namespace App\Domain\Payments\Gateways;

use App\Domain\Payments\Exceptions\UnknownPaymentProvider;

class PaymentGatewayManager
{
    /** The provider offered for new online payments, or null when only bank transfer is offered. */
    public function onlineProviderKey(): ?string
    {
        $key = config('payments.online_provider');

        if ($key === 'sandbox' && app()->isProduction()) {
            return null;
        }

        return in_array($key, ['sandbox', 'stripe'], true) ? $key : null;
    }

    public function onlineEnabled(): bool
    {
        return $this->onlineProviderKey() !== null;
    }

    /** Webhooks for any known provider are accepted, so payments still in flight after a switch can finish. */
    public function driver(string $key): PaymentGateway
    {
        return match ($key) {
            'sandbox' => app(SandboxGateway::class),
            'stripe' => app(StripeGateway::class),
            default => throw new UnknownPaymentProvider($key),
        };
    }
}
