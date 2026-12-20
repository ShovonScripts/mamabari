<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

final readonly class Money
{
    public function __construct(
        public int $pence,
    ) {}

    public static function zero(): self
    {
        return new self(0);
    }

    public static function ofPence(int $pence): self
    {
        return new self($pence);
    }

    /**
     * Construct Money from a pound amount (string, int, or float) without float drift.
     */
    public static function ofPounds(string|int|float $pounds): self
    {
        if (is_int($pounds)) {
            return new self($pounds * 100);
        }

        $numericString = trim((string) $pounds);

        if (! is_numeric($numericString)) {
            throw new InvalidArgumentException("Invalid pound amount: {$numericString}");
        }

        $scaled = bcmul($numericString, '100', 4);

        return new self((int) round((float) $scaled, 0, PHP_ROUND_HALF_UP));
    }

    public function add(self $other): self
    {
        return new self($this->pence + $other->pence);
    }

    public function subtract(self $other): self
    {
        return new self($this->pence - $other->pence);
    }

    public function multiply(int|float $factor): self
    {
        if (is_int($factor)) {
            return new self($this->pence * $factor);
        }

        return new self((int) round($this->pence * $factor, 0, PHP_ROUND_HALF_UP));
    }

    /**
     * Calculate a percentage in basis points (e.g. 2000 = 20.00%).
     */
    public function percentage(int $bps): self
    {
        return new self((int) round(($this->pence * $bps) / 10000, 0, PHP_ROUND_HALF_UP));
    }

    /**
     * Extract VAT portion from a VAT-inclusive (gross) amount given a rate in basis points.
     * Example: £12.00 gross at 20% (2000 bps) -> £2.00 VAT (200 pence).
     */
    public function extractVatFromGross(int $rateBps): self
    {
        if ($rateBps <= 0 || $this->pence <= 0) {
            return self::zero();
        }

        $vat = ($this->pence * $rateBps) / (10000 + $rateBps);

        return new self((int) round($vat, 0, PHP_ROUND_HALF_UP));
    }

    public function min(self $other): self
    {
        return $this->pence <= $other->pence ? $this : $other;
    }

    public function max(self $other): self
    {
        return $this->pence >= $other->pence ? $this : $other;
    }

    public function clampMinZero(): self
    {
        return $this->pence < 0 ? self::zero() : $this;
    }

    public function equals(self $other): bool
    {
        return $this->pence === $other->pence;
    }

    public function greaterThan(self $other): bool
    {
        return $this->pence > $other->pence;
    }

    public function lessThan(self $other): bool
    {
        return $this->pence < $other->pence;
    }

    public function isZero(): bool
    {
        return $this->pence === 0;
    }

    public function isPositive(): bool
    {
        return $this->pence > 0;
    }

    public function isNegative(): bool
    {
        return $this->pence < 0;
    }

    public function toPence(): int
    {
        return $this->pence;
    }

    public function toPoundsDecimal(): string
    {
        return number_format($this->pence / 100, 2, '.', '');
    }

    public function format(): string
    {
        $prefix = $this->pence < 0 ? '-£' : '£';

        return $prefix.number_format(abs($this->pence) / 100, 2, '.', ',');
    }
}
