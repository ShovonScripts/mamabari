<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\WebhookEvent;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Stripe\Exception\SignatureVerificationException;
use Stripe\StripeClient;
use Stripe\Webhook;
use Throwable;

class StripeGateway implements PaymentGateway
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function createPayment(Order $order): PaymentSession
    {
        $client = $this->client();
        $attempt = $order->payments()->count() + 1;

        $intent = $client->paymentIntents->create(
            [
                'amount' => $order->total_pence,
                'currency' => strtolower($order->currency),
                'automatic_payment_methods' => ['enabled' => true],
                'receipt_email' => $order->email,
                'metadata' => [
                    'order_id' => (string) $order->id,
                    'order_number' => $order->number,
                ],
            ],
            [
                'idempotency_key' => "order-{$order->id}-attempt-{$attempt}",
            ],
        );

        Payment::query()->create([
            'order_id' => $order->id,
            'provider' => 'stripe',
            'provider_payment_id' => $intent->id,
            'status' => PaymentStatus::Pending,
            'amount_pence' => $order->total_pence,
            'currency' => $order->currency,
            'raw_payload' => [
                'id' => $intent->id,
                'status' => $intent->status,
                'amount' => $intent->amount,
                'currency' => $intent->currency,
            ],
        ]);

        return new PaymentSession(
            providerPaymentId: $intent->id,
            clientSecret: (string) $intent->client_secret,
            amountPence: $order->total_pence,
            currency: $order->currency,
        );
    }

    public function refund(Payment $payment, int $amountPence, ?string $reason = null): RefundResult
    {
        $client = $this->client();

        $refund = $client->refunds->create([
            'payment_intent' => $payment->provider_payment_id,
            'amount' => $amountPence,
            'reason' => 'requested_by_customer',
            'metadata' => [
                'order_id' => (string) $payment->order_id,
                'admin_reason' => (string) ($reason ?? ''),
            ],
        ]);

        return new RefundResult(
            providerRefundId: $refund->id,
            status: (string) ($refund->status ?? 'succeeded'),
            amountPence: $amountPence,
        );
    }

    public function handleWebhook(Request $request): void
    {
        $payload = $request->getContent();
        $signature = (string) $request->header('Stripe-Signature', '');
        $secret = (string) config('payments.stripe.webhook_secret', '');

        try {
            $event = Webhook::constructEvent($payload, $signature, $secret);
        } catch (SignatureVerificationException|\UnexpectedValueException $e) {
            throw new RuntimeException('Invalid Stripe webhook signature: '.$e->getMessage(), 400, $e);
        }

        // Idempotency check
        $existing = WebhookEvent::query()->where('event_id', $event->id)->first();
        if ($existing !== null && $existing->processed_at !== null) {
            return;
        }

        /** @var array<string, mixed> $object */
        $object = $event->data->object->toArray();
        $paymentRef = (string) ($object['payment_intent'] ?? $object['id'] ?? '');

        $record = WebhookEvent::query()->updateOrCreate(
            ['event_id' => $event->id],
            [
                'provider' => 'stripe',
                'type' => $event->type,
                'payment_reference' => $paymentRef !== '' ? $paymentRef : null,
                'status' => 'received',
                'payload' => ['id' => $event->id, 'type' => $event->type],
            ],
        );

        try {
            match ($event->type) {
                'payment_intent.succeeded' => $this->handlePaymentSucceeded($object),
                'payment_intent.payment_failed' => $this->handlePaymentFailed($object),
                'payment_intent.canceled' => $this->handlePaymentCanceled($object),
                'charge.refunded' => $this->handleChargeRefunded($object),
                'refund.updated' => $this->handleRefundUpdated($object),
                'charge.dispute.created' => Log::warning('Stripe dispute created', ['event_id' => $event->id]),
                default => null,
            };

            $record->update([
                'status' => 'processed',
                'error_message' => null,
                'processed_at' => now(),
            ]);
        } catch (Throwable $e) {
            $record->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $intent
     */
    private function handlePaymentSucceeded(array $intent): void
    {
        $paymentId = (string) ($intent['id'] ?? '');
        $payment = Payment::query()->with('order')->where('provider_payment_id', $paymentId)->first();

        if ($payment === null) {
            return;
        }

        $payment->update([
            'status' => PaymentStatus::Succeeded,
            'method' => is_array($intent['payment_method_types'] ?? null) ? (string) ($intent['payment_method_types'][0] ?? 'card') : 'card',
            'paid_at' => $payment->paid_at ?? now(),
        ]);

        $this->orderService->markPaid($payment->order);
    }

    /**
     * @param  array<string, mixed>  $intent
     */
    private function handlePaymentFailed(array $intent): void
    {
        $paymentId = (string) ($intent['id'] ?? '');
        $payment = Payment::query()->with('order')->where('provider_payment_id', $paymentId)->first();

        if ($payment === null) {
            return;
        }

        // Ignore out-of-order failure event if payment already succeeded
        if ($payment->status === PaymentStatus::Succeeded) {
            return;
        }

        $payment->update(['status' => PaymentStatus::Failed]);
        $payment->order->update(['payment_status' => PaymentStatus::Failed]);
    }

    /**
     * @param  array<string, mixed>  $intent
     */
    private function handlePaymentCanceled(array $intent): void
    {
        $paymentId = (string) ($intent['id'] ?? '');
        $payment = Payment::query()->with('order')->where('provider_payment_id', $paymentId)->first();

        if ($payment === null || $payment->status === PaymentStatus::Succeeded) {
            return;
        }

        $payment->update(['status' => PaymentStatus::Cancelled]);
        $this->orderService->cancel($payment->order, null, 'Payment cancelled.');
    }

    /**
     * Synchronize refund records and order payment status on Stripe charge.refunded webhook (idempotent).
     *
     * @param  array<string, mixed>  $charge
     */
    private function handleChargeRefunded(array $charge): void
    {
        $paymentIntentId = (string) ($charge['payment_intent'] ?? '');
        if ($paymentIntentId === '') {
            return;
        }

        $payment = Payment::query()->with('order')->where('provider_payment_id', $paymentIntentId)->first();
        if ($payment === null) {
            return;
        }

        $amountRefunded = (int) ($charge['amount_refunded'] ?? 0);
        $refundList = is_array($charge['refunds']['data'] ?? null) ? $charge['refunds']['data'] : [];

        DB::transaction(function () use ($payment, $amountRefunded, $refundList): void {
            foreach ($refundList as $rf) {
                if (! is_array($rf) || empty($rf['id'])) {
                    continue;
                }

                Refund::query()->updateOrCreate(
                    ['provider_refund_id' => (string) $rf['id']],
                    [
                        'payment_id' => $payment->id,
                        'order_id' => $payment->order_id,
                        'amount_pence' => (int) ($rf['amount'] ?? 0),
                        'status' => (string) ($rf['status'] ?? 'succeeded'),
                        'reason' => isset($rf['reason']) ? (string) $rf['reason'] : 'Stripe refund',
                    ],
                );
            }

            $totalRecorded = max($amountRefunded, (int) $payment->order->refunds()->sum('amount_pence'));
            $isFullRefund = $totalRecorded >= $payment->amount_pence && $payment->amount_pence > 0;

            $payment->order->update([
                'payment_status' => $isFullRefund ? PaymentStatus::Refunded : PaymentStatus::PartiallyRefunded,
                'status' => $isFullRefund ? OrderStatus::Refunded : $payment->order->status,
            ]);
        });
    }

    /**
     * Update an existing refund record when Stripe sends refund.updated.
     *
     * @param  array<string, mixed>  $refundObj
     */
    private function handleRefundUpdated(array $refundObj): void
    {
        $refundId = (string) ($refundObj['id'] ?? '');
        if ($refundId === '') {
            return;
        }

        $refund = Refund::query()->with('order')->where('provider_refund_id', $refundId)->first();
        if ($refund === null) {
            return;
        }

        $newStatus = (string) ($refundObj['status'] ?? $refund->status);
        $refund->update(['status' => $newStatus]);
    }

    private function client(): StripeClient
    {
        $secret = (string) config('payments.stripe.secret', '');
        if ($secret === '') {
            throw new RuntimeException('Stripe secret key is not configured.');
        }

        return new StripeClient($secret);
    }
}
