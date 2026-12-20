# 13 – Testing and Quality Gates

## Test database
Separate MySQL database `mamabari_test` (configure `.env.testing`). **Not SQLite.** Use `RefreshDatabase` (or `DatabaseTransactions` for speed).

## Required automated tests (Pest/PHPUnit)
**Unit:** `Money`, `PricingService` (discounts, VAT extraction, free shipping), `ShippingService` zone/rate selection, coupon rules, postcode normalisation/validation, `InventoryService`.
**Feature:**
- Auth: register, login, throttle, password reset, email verification.
- Catalogue: listing filters/sorting/search, product page, variants resolution.
- Basket: add/update/remove, stock limits, guest→user merge, coupon apply/remove.
- Checkout: order creation totals match server calc, tampered client price ignored, stock reservation, guest checkout.
- Stripe: webhook signature, idempotency, success → order paid, failure path, refund (use fakes/mocks of `PaymentGateway`).
- Account: users cannot view others' orders/addresses (IDOR), returns request, reviews rules.
- Admin: policies per role, order status changes, refund action, coupon creation, product CRUD with variants.
- Emails: queued and rendered (use `Mail::fake()`/`Notification::fake()`).
**Browser/E2E (Playwright or Laravel Dusk), at least the critical path:** browse → product → add to basket → checkout with Stripe test card → confirmation.

## Quality gates (must pass before ticking a roadmap item)
```
./vendor/bin/pint --test
./vendor/bin/phpstan analyse        # Larastan
php artisan test --parallel         # or ./vendor/bin/pest
npm run lint && npm run type-check && npm run build
composer audit && npm audit --omit=dev
```
Coverage target: ≥ 70% overall, ≥ 90% for pricing, tax, coupons, inventory, payments.

## Manual QA checklist (before launch)
- Devices: iPhone Safari, Android Chrome, desktop Chrome/Firefox/Safari/Edge; widths 360 / 768 / 1280 / 1920.
- Stripe test cards: success `4242 4242 4242 4242`, decline `4000 0000 0000 0002`, 3DS `4000 0025 0000 3155`.
- All emails render in Gmail/Outlook/Apple Mail (use Mailpit locally).
- Every admin screen: create/edit/delete/filter/export works with each role.
- Accessibility pass (keyboard-only checkout, screen reader basics), Lighthouse budgets (doc 12).
- Legal pages present and linked; cookie banner blocks non-essential scripts until consent.
- Backup and restore tested once.

## Seed/demo data quality
Realistic product names (e.g. *Jamdani Saree – Emerald*, *Panjabi – Cotton Ivory*, books by Bangladeshi authors in Bengali/English), prices in £, valid images (placeholders generated locally, never hot-linked), variants and stock states (in stock/low/out), reviews, coupons.
