<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function createPayment(Order $order): PaymentSession;

    public function refund(Payment $payment, int $amountPence, ?string $reason = null): RefundResult;

    public function handleWebhook(Request $request): void;
}
