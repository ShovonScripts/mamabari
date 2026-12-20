<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

final class UkPostcode
{
    private const PATTERN = '/^([A-Z]{1,2}[0-9][A-Z0-9]?)\s*([0-9][A-Z]{2})$/';

    public static function isValid(string $postcode): bool
    {
        $clean = strtoupper(trim($postcode));

        return preg_match(self::PATTERN, $clean) === 1;
    }

    public static function normalise(string $postcode): string
    {
        $clean = strtoupper(preg_replace('/\s+/', '', trim($postcode)) ?? '');

        if (preg_match('/^([A-Z]{1,2}[0-9][A-Z0-9]?)([0-9][A-Z]{2})$/', $clean, $matches) !== 1) {
            throw new InvalidArgumentException("Invalid UK postcode: {$postcode}");
        }

        return "{$matches[1]} {$matches[2]}";
    }

    public static function outwardCode(string $postcode): string
    {
        $normalised = self::normalise($postcode);

        return explode(' ', $normalised)[0];
    }
}
