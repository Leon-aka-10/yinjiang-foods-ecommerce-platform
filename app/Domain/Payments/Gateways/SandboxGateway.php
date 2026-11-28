<?php

namespace App\Domain\Payments\Gateways;

use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Exceptions\InvalidWebhookSignature;
use App\Domain\Payments\Exceptions\PaymentException;
use App\Domain\Payments\Models\Payment;
use Illuminate\Support\Str;

/** A fake hosted checkout for development and tests. It refuses to run in production. */
class SandboxGateway implements PaymentGateway
{
    public function __construct()
    {
        if (app()->isProduction()) {
            throw new PaymentException('The sandbox payment gateway cannot be used in production.');
        }
    }

    public function key(): string
    {
        return 'sandbox';
    }

    public function createCheckout(Payment $payment, Order $order): CheckoutSession
    {
        return new CheckoutSession(
            url: route('sandbox.pay', $payment),
            reference: 'sbx_' . Str::lower((string) Str::ulid()),
            expiresAt: now()->addMinutes(config('payments.checkout_window_minutes')),
        );
    }

    public function signatureFor(string $payload): string
    {
        return SignatureScheme::sign($payload, $this->secret());
    }

    public function parseWebhook(string $payload, array $headers): WebhookEvent
    {
        if (! SignatureScheme::verify($payload, $headers['x-sandbox-signature'] ?? null, $this->secret(), 300)) {
            throw new InvalidWebhookSignature('Invalid sandbox signature.');
        }

        $data = json_decode($payload, true);

        if (! is_array($data) || empty($data['id']) || empty($data['type'])) {
            throw new InvalidWebhookSignature('Malformed sandbox payload.');
        }

        return new WebhookEvent(
            provider: 'sandbox',
            eventId: (string) $data['id'],
            type: in_array($data['type'], [WebhookEvent::SUCCEEDED, WebhookEvent::FAILED, WebhookEvent::EXPIRED], true)
                ? $data['type']
                : WebhookEvent::IGNORED,
            paymentId: $data['payment_id'] ?? null,
            reference: $data['reference'] ?? null,
            amountMinor: isset($data['amount_minor']) ? (int) $data['amount_minor'] : null,
            currency: isset($data['currency']) ? strtoupper($data['currency']) : null,
            raw: $data,
        );
    }

    private function secret(): string
    {
        return (string) config('payments.providers.sandbox.webhook_secret');
    }
}
