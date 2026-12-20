<?php

declare(strict_types=1);

namespace App\Services\Payment;

final readonly class PaymentSession
{
    public function __construct(
        public string $providerPaymentId,
        public string $clientSecret,
        public int $amountPence,
        public string $currency = 'GBP',
    ) {}
}
