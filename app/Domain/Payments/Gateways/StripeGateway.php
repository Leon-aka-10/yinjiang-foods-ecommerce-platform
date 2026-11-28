<?php

namespace App\Domain\Payments\Gateways;

use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Exceptions\InvalidWebhookSignature;
use App\Domain\Payments\Exceptions\PaymentException;
use App\Domain\Payments\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Stripe Checkout (hosted page). Usable only if the client's legal entity is eligible for a Stripe account.
 * Amounts are integer minor units, which matches Stripe for USD, CNY, EUR and GBP (all two-decimal).
 */
class StripeGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'stripe';
    }

    public function createCheckout(Payment $payment, Order $order): CheckoutSession
    {
        $config = config('payments.providers.stripe');

        if (blank($config['secret_key'])) {
            throw new PaymentException(__('Online payment is not available.'));
        }

        $expires = now()->addMinutes(config('payments.checkout_window_minutes'));
        $metadata = ['payment_id' => $payment->public_id, 'order_reference' => $order->reference];

        $response = Http::asForm()
            ->withToken($config['secret_key'])
            ->withHeaders(['Idempotency-Key' => 'payment-' . $payment->public_id])
            ->timeout(20)
            ->post(rtrim($config['api_base'], '/') . '/v1/checkout/sessions', [
                'mode' => 'payment',
                'success_url' => route('account.orders.show', $order) . '?paid=1',
                'cancel_url' => route('account.orders.show', $order),
                'client_reference_id' => $payment->public_id,
                'customer_email' => $order->customer_email,
                'expires_at' => $expires->timestamp,
                'line_items' => [[
                    'quantity' => 1,
                    'price_data' => [
                        'currency' => strtolower($payment->currency),
                        'unit_amount' => $payment->amount_minor,
                        'product_data' => ['name' => 'Order ' . $order->reference],
                    ],
                ]],
                'metadata' => $metadata,
                'payment_intent_data' => ['metadata' => $metadata],
            ]);

        if ($response->failed() || ! $response->json('url')) {
            Log::error('Stripe checkout creation failed', [
                'status' => $response->status(),
                'error' => $response->json('error.message'),
                'payment' => $payment->public_id,
            ]);

            throw new PaymentException(__('We could not start the online payment. Please try again or use bank transfer.'));
        }

        return new CheckoutSession(
            url: $response->json('url'),
            reference: $response->json('id'),
            expiresAt: Carbon::createFromTimestamp($response->json('expires_at') ?? $expires->timestamp),
        );
    }

    public function parseWebhook(string $payload, array $headers): WebhookEvent
    {
        $config = config('payments.providers.stripe');

        if (! SignatureScheme::verify($payload, $headers['stripe-signature'] ?? null, (string) $config['webhook_secret'], (int) $config['tolerance_seconds'])) {
            throw new InvalidWebhookSignature('Invalid Stripe signature.');
        }

        $event = json_decode($payload, true);

        if (! is_array($event) || empty($event['id']) || empty($event['type'])) {
            throw new InvalidWebhookSignature('Malformed Stripe payload.');
        }

        $object = $event['data']['object'] ?? [];

        // Only a Checkout Session whose money has actually been collected counts as success.
        $type = match ($event['type']) {
            'checkout.session.completed' => ($object['payment_status'] ?? null) === 'paid' ? WebhookEvent::SUCCEEDED : WebhookEvent::IGNORED,
            'checkout.session.async_payment_succeeded' => WebhookEvent::SUCCEEDED,
            'checkout.session.async_payment_failed' => WebhookEvent::FAILED,
            'checkout.session.expired' => WebhookEvent::EXPIRED,
            default => WebhookEvent::IGNORED,
        };

        return new WebhookEvent(
            provider: 'stripe',
            eventId: $event['id'],
            type: $type,
            paymentId: $object['metadata']['payment_id'] ?? ($object['client_reference_id'] ?? null),
            reference: $object['id'] ?? null,
            amountMinor: isset($object['amount_total']) ? (int) $object['amount_total'] : null,
            currency: isset($object['currency']) ? strtoupper($object['currency']) : null,
            raw: $event,
        );
    }
}
