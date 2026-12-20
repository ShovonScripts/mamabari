<?php

declare(strict_types=1);

namespace App\Services\Payment;

final readonly class RefundResult
{
    public function __construct(
        public string $providerRefundId,
        public string $status,
        public int $amountPence,
    ) {}
}
