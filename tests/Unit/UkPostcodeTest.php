<?php

declare(strict_types=1);

use App\Support\UkPostcode;

it('validates and normalises UK postcodes', function (): void {
    expect(UkPostcode::isValid('E1 6RF'))->toBeTrue()
        ->and(UkPostcode::isValid('sw1a1aa'))->toBeTrue()
        ->and(UkPostcode::normalise('sw1a1aa'))->toBe('SW1A 1AA')
        ->and(UkPostcode::outwardCode('e1 6rf'))->toBe('E1')
        ->and(UkPostcode::isValid('INVALID'))->toBeFalse();
});
