<?php

use App\Support\MoneyParser;

it('converts decimal strings to minor units without floats', function () {
    expect(MoneyParser::toMinor('5.99', 'USD'))->toBe(599)
        ->and(MoneyParser::toMinor('5', 'USD'))->toBe(500)
        ->and(MoneyParser::toMinor('0.05', 'USD'))->toBe(5)
        ->and(MoneyParser::toMinor('1234.5', 'USD'))->toBe(123450)
        ->and(MoneyParser::toMinor('19.10', 'CNY'))->toBe(1910);
});

it('allows trailing zeros beyond the precision but rejects real extra digits', function () {
    expect(MoneyParser::toMinor('5.990', 'USD'))->toBe(599);

    MoneyParser::toMinor('5.991', 'USD');
})->throws(InvalidArgumentException::class);

it('rejects commas, negatives and garbage', function (string $input) {
    MoneyParser::toMinor($input, 'USD');
})->with(['5,99', '-1.00', 'abc', '', '1.2.3'])->throws(InvalidArgumentException::class);

it('rejects unsupported currencies', function () {
    MoneyParser::toMinor('1.00', 'XXX');
})->throws(InvalidArgumentException::class);
