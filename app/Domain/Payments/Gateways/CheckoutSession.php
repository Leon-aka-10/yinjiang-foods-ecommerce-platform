<?php

namespace App\Domain\Payments\Gateways;

use Carbon\CarbonInterface;

final readonly class CheckoutSession
{
    public function __construct(
        public string $url,
        public string $reference,
        public CarbonInterface $expiresAt,
    ) {}
}
