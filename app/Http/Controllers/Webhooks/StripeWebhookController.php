<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Services\Payment\PaymentGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class StripeWebhookController extends Controller
{
    public function __construct(
        private readonly PaymentGateway $gateway,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        try {
            $this->gateway->handleWebhook($request);
        } catch (RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }

        return response()->json(['received' => true]);
    }
}
