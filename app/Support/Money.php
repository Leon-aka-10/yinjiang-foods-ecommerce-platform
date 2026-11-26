<?php

namespace App\Support;

use InvalidArgumentException;
use NumberFormatter;

/** Immutable money in integer minor units. No floats in calculations. */
final readonly class Money
{
    private function __construct(
        public int $amountMinor,
        public string $currency,
        public int $precision,
    ) {}

    public static function of(int $amountMinor, string $currency): self
    {
        $currency = strtoupper($currency);
        $precision = config("commerce.currencies.$currency");

        if ($precision === null) {
            throw new InvalidArgumentException("Unsupported currency [$currency].");
        }

        return new self($amountMinor, $currency, $precision);
    }

    /** Rebuild from a stored order/quotation snapshot using the precision saved at the time. */
    public static function fromSnapshot(int $amountMinor, string $currency, int $precision): self
    {
        return new self($amountMinor, strtoupper($currency), $precision);
    }

    public function add(self $other): self
    {
        $this->assertCompatible($other);
        return new self($this->amountMinor + $other->amountMinor, $this->currency, $this->precision);
    }

    public function subtract(self $other): self
    {
        $this->assertCompatible($other);
        return new self($this->amountMinor - $other->amountMinor, $this->currency, $this->precision);
    }

    public function multiply(int $quantity): self
    {
        return new self($this->amountMinor * $quantity, $this->currency, $this->precision);
    }

    public function isZero(): bool
    {
        return $this->amountMinor === 0;
    }

    public function equals(self $other): bool
    {
        return $this->currency === $other->currency && $this->amountMinor === $other->amountMinor;
    }

    public function toDecimalString(): string
    {
        $sign = $this->amountMinor < 0 ? '-' : '';
        $abs = abs($this->amountMinor);

        if ($this->precision === 0) {
            return $sign . $abs;
        }

        $divisor = 10 ** $this->precision;

        return sprintf('%s%d.%0' . $this->precision . 'd', $sign, intdiv($abs, $divisor), $abs % $divisor);
    }

    /** Display only. Never feed the result back into calculations. */
    public function format(?string $locale = null): string
    {
        $fmt = new NumberFormatter($locale ?? app()->getLocale(), NumberFormatter::CURRENCY);

        return $fmt->formatCurrency((float) $this->toDecimalString(), $this->currency);
    }

    private function assertCompatible(self $other): void
    {
        if ($this->currency !== $other->currency || $this->precision !== $other->precision) {
            throw new InvalidArgumentException('Currency mismatch.');
        }
    }
}
