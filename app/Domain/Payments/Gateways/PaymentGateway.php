<?php

namespace App\Domain\Payments\Gateways;

use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Models\Payment;

interface PaymentGateway
{
    public function key(): string;

    /** Create a hosted checkout for this payment attempt. Never mark anything paid here. */
    public function createCheckout(Payment $payment, Order $order): CheckoutSession;

    /**
     * Verify the signature and parse the raw request body into a neutral event.
     *
     * @param array<string, string|null> $headers lower-cased header name => value
     * @throws \App\Domain\Payments\Exceptions\InvalidWebhookSignature
     */
    public function parseWebhook(string $payload, array $headers): WebhookEvent;
}
