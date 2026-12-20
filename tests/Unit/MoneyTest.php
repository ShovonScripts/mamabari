<?php

declare(strict_types=1);

use App\Support\Money;

it('creates money from pence and pounds without float drift', function (): void {
    expect(Money::ofPence(1299)->format())->toBe('£12.99')
        ->and(Money::ofPounds('19.99')->toPence())->toBe(1999)
        ->and(Money::ofPounds(19.99)->toPence())->toBe(1999)
        ->and(Money::ofPounds(25)->toPence())->toBe(2500)
        ->and(Money::zero()->isZero())->toBeTrue();
});

it('performs arithmetic accurately', function (): void {
    $a = Money::ofPence(1500);
    $b = Money::ofPence(450);

    expect($a->add($b)->toPence())->toBe(1950)
        ->and($a->subtract($b)->toPence())->toBe(1050)
        ->and($a->multiply(3)->toPence())->toBe(4500)
        ->and($a->percentage(2000)->toPence())->toBe(300)
        ->and(Money::ofPence(-500)->format())->toBe('-£5.00');
});

it('extracts UK VAT from gross price', function (): void {
    // £12.00 gross at 20% VAT (2000 bps) = £2.00 VAT
    expect(Money::ofPence(1200)->extractVatFromGross(2000)->toPence())->toBe(200);

    // £10.50 gross at 5% reduced VAT (500 bps) = 50p VAT
    expect(Money::ofPence(1050)->extractVatFromGross(500)->toPence())->toBe(50);

    // Zero-rated
    expect(Money::ofPence(1200)->extractVatFromGross(0)->toPence())->toBe(0);
});

it('throws on invalid pound string', function (): void {
    Money::ofPounds('not-a-number');
})->throws(InvalidArgumentException::class);
