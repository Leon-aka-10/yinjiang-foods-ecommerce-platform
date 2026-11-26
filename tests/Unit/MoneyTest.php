<?php

use App\Support\Money;

it('adds and multiplies in minor units without floats', function () {
    $price = Money::of(599, 'usd');

    expect($price->multiply(3)->amountMinor)->toBe(1797)
        ->and($price->add(Money::of(1, 'USD'))->amountMinor)->toBe(600)
        ->and($price->multiply(3)->toDecimalString())->toBe('17.97');
});

it('formats small and negative amounts correctly', function () {
    expect(Money::of(5, 'USD')->toDecimalString())->toBe('0.05')
        ->and(Money::of(-1250, 'EUR')->toDecimalString())->toBe('-12.50');
});

it('rejects mixed currencies and unsupported currencies', function () {
    Money::of(100, 'USD')->add(Money::of(100, 'CNY'));
})->throws(InvalidArgumentException::class);

it('rejects unsupported currencies', function () {
    Money::of(100, 'XXX');
})->throws(InvalidArgumentException::class);

it('keeps the stored precision for historical snapshots', function () {
    $m = Money::fromSnapshot(1500, 'JPY', 0);

    expect($m->toDecimalString())->toBe('1500');
});
