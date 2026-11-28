<?php

namespace App\Domain\Payments\Gateways;

final readonly class WebhookEvent
{
    public const SUCCEEDED = 'payment_succeeded';
    public const FAILED = 'payment_failed';
    public const EXPIRED = 'payment_expired';
    public const IGNORED = 'ignored';

    /**
     * @param string $type      one of the constants above
     * @param array  $raw       decoded provider payload, kept for the audit log
     */
    public function __construct(
        public string $provider,
        public string $eventId,
        public string $type,
        public ?string $paymentId,   // our payments.public_id, carried in provider metadata
        public ?string $reference,   // the provider's own session/payment id
        public ?int $amountMinor,
        public ?string $currency,
        public array $raw,
    ) {}
}
