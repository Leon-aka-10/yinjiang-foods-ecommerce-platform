<?php

namespace App\Domain\Payments\Services;

use App\Domain\Payments\Actions\ConfirmPayment;
use App\Domain\Payments\Actions\MarkPaymentFailed;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Gateways\PaymentGatewayManager;
use App\Domain\Payments\Gateways\WebhookEvent;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Models\PaymentWebhookEvent;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WebhookProcessor
{
    public function __construct(
        private PaymentGatewayManager $gateways,
        private ConfirmPayment $confirm,
        private MarkPaymentFailed $fail,
    ) {}

    /**
     * Verify, de-duplicate and apply one webhook delivery.
     *
     * @param array<string, string|null> $headers lower-cased header name => value
     * @throws \App\Domain\Payments\Exceptions\UnknownPaymentProvider
     * @throws \App\Domain\Payments\Exceptions\InvalidWebhookSignature
     */
    public function process(string $provider, string $payload, array $headers): void
    {
        $event = $this->gateways->driver($provider)->parseWebhook($payload, $headers);

        try {
            // One transaction: the event row (unique per provider and event id) and everything it causes
            // commit together. A failure rolls both back, so the provider's retry is processed afresh.
            DB::transaction(function () use ($provider, $event, $payload) {
                $row = PaymentWebhookEvent::create([
                    'provider' => $provider,
                    'event_id' => $event->eventId,
                    'type' => $event->type,
                    'payload_hash' => hash('sha256', $payload),
                    'payload' => $event->raw,
                ]);

                $this->apply($event);

                $row->update(['processed_at' => now()]);
            });
        } catch (UniqueConstraintViolationException) {
            // This event id was already processed: acknowledge and do nothing.
            Log::info('Duplicate payment webhook ignored', ['provider' => $provider, 'event' => $event->eventId]);
        }
    }

    private function apply(WebhookEvent $event): void
    {
        if ($event->type === WebhookEvent::IGNORED) {
            return;
        }

        $payment = $event->paymentId
            ? Payment::where('provider', $event->provider)->where('public_id', $event->paymentId)->first()
            : null;

        $payment ??= $event->reference
            ? Payment::where('provider', $event->provider)->where('provider_reference', $event->reference)->first()
            : null;

        if (! $payment) {
            // Acknowledge so the provider stops retrying, but leave a trace for staff.
            Log::warning('Payment webhook for an unknown payment', ['provider' => $event->provider, 'event' => $event->eventId]);

            return;
        }

        match ($event->type) {
            WebhookEvent::SUCCEEDED => $this->succeeded($payment, $event),
            WebhookEvent::FAILED => $this->fail->handle($payment, 'reported failed by ' . $event->provider),
            WebhookEvent::EXPIRED => $this->fail->handle($payment, 'checkout expired', PaymentRecordStatus::Cancelled),
        };
    }

    private function succeeded(Payment $payment, WebhookEvent $event): void
    {
        // Defence in depth: never trust the event for the amount. It must match what we asked for.
        if ($event->amountMinor !== $payment->amount_minor || $event->currency !== $payment->currency) {
            Log::alert('Payment webhook amount or currency mismatch', [
                'payment' => $payment->public_id,
                'expected' => [$payment->amount_minor, $payment->currency],
                'received' => [$event->amountMinor, $event->currency],
            ]);

            $this->fail->handle($payment, "amount mismatch: received {$event->amountMinor} {$event->currency}");

            return;
        }

        $this->confirm->handle(
            payment: $payment,
            receivedMinor: $event->amountMinor,
            transactionReference: $event->reference ?? $event->eventId,
            provider: $event->provider,
            payload: $event->raw,
        );
    }
}
