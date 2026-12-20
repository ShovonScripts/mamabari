# 07 – Payments (Stripe)

## Approach
Stripe **PaymentIntents + Payment Element**, currency `gbp`, amounts in pence (matches our storage). Webhooks are the **source of truth** for payment success, not the browser redirect.

## Provider abstraction
```php
interface PaymentGateway {
    public function createPayment(Order $order): PaymentSession;   // returns client_secret etc.
    public function retrieve(string $providerPaymentId): PaymentResult;
    public function refund(Payment $payment, int $amountPence, ?string $reason = null): RefundResult;
    public function handleWebhook(Request $request): void;
}
```
- Bind `StripeGateway` in a service provider via `config('payments.default')`. Add other gateways later without touching checkout code.

## Checkout flow
1. Customer submits contact/address/delivery method → server creates **pending order** (items snapshot, totals recomputed server-side, stock *reserved*).
2. Server creates/updates a PaymentIntent with `amount`, `currency=gbp`, `metadata.order_id`, `receipt_email`, idempotency key `order-{id}-attempt-{n}`.
3. Frontend mounts Payment Element with `client_secret`; customer pays (3-D Secure/SCA handled by Stripe).
4. Redirect to `/checkout/complete?order=...` which **polls order status**; page shows "processing" until webhook marks paid.
5. Webhook `payment_intent.succeeded` → verify signature → check `webhook_events` for idempotency → mark order `paid`, decrement/confirm stock, fire `OrderPaid` event (emails, admin notification, invoice).
6. `payment_intent.payment_failed` → mark payment failed, keep order pending, release reservation after timeout via scheduled job.
7. Abandoned pending orders auto-cancel after N minutes (setting, default 60) and release stock.

## Webhook events to handle
`payment_intent.succeeded`, `payment_intent.payment_failed`, `payment_intent.canceled`, `charge.refunded`, `charge.dispute.created` (notify admin), `refund.updated`.
Endpoint: `POST /webhooks/stripe` (CSRF-exempt, signature verified with `STRIPE_WEBHOOK_SECRET`, returns 2xx quickly, heavy work queued).

## Refunds
Admin triggers full/partial refund on an order → `PaymentGateway::refund()` → store `refunds` row → update `payment_status` (`partially_refunded`/`refunded`) → email customer → optionally restock items.

## Payment methods
Enable cards, Apple Pay, Google Pay via Stripe dashboard (automatic payment methods). Klarna/Clearpay optional later. Domain verification for Apple Pay documented in doc 15.

## Config / env
```
STRIPE_KEY=pk_test_...
STRIPE_SECRET=sk_test_...
STRIPE_WEBHOOK_SECRET=whsec_...
PAYMENT_GATEWAY=stripe
```
Local webhook testing: Stripe CLI `stripe listen --forward-to http://localhost:8000/webhooks/stripe`.

## Rules
- Never trust client totals; PaymentIntent amount always computed from the order in DB.
- Never log full payloads containing PII in plain app logs; store sanitised payload JSON in `payments.raw_payload`.
- Test with Stripe test cards (success, decline, 3DS required) in the automated/manual test plan (doc 13).
