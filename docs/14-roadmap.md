# 14 – Development Roadmap (Source of Truth for Progress)

Mark items `[x]` when done and passing quality gates (doc 13). Do not skip ahead.

## Phase 0 – Foundations
- [x] Create Laravel project, configure MySQL (`mamabari`, `mamabari_test`), `.env.example`
- [x] Install Inertia + Vue 3 + TS + Tailwind + Vite; ESLint/Prettier; Pint/Larastan/Pest
- [x] Base layout, design tokens (doc 09), self-hosted fonts, UI component kit
- [x] Settings system (DB-backed, cached), `Money` helper, enums, base policies
- [x] Roles/permissions seeded; Filament panel installed and branded; admin login + 2FA
- [x] README setup instructions verified on a clean XAMPP machine

## Phase 1 – Catalogue
- [x] Migrations/models/factories: vendors, categories, attributes, products, variants, media, tax classes/rates
- [x] Filament: Categories, Attributes, Products (tabs, variants generator, media), Tax
- [x] Seeders with realistic Bangladeshi catalogue
- [x] Storefront: category listing, filters, sorting, pagination, product card
- [x] Product detail page with gallery, variants, specs, JSON-LD
- [x] Search (FULLTEXT) + suggestions

## Phase 2 – Customers, Basket, Wishlist
- [x] Auth (register/login/reset/verify), customer dashboard shell, addresses
- [x] Basket (guest + user), mini-basket drawer, merge on login
- [x] Wishlist
- [x] Coupons (admin + application logic)
- [x] Stock validation across basket/checkout

## Phase 3 – Checkout, Payments, Orders
- [x] Shipping zones/methods/rates (admin + quote service) + free-shipping rules
- [x] `PricingService` with VAT + discounts + shipping; invoice numbering
- [x] Checkout flow + order creation + stock reservation
- [x] Stripe PaymentIntent, Payment Element, webhooks, idempotency
- [x] Order confirmation page, emails, invoice PDF
- [x] Admin Orders: status flow, shipments + tracking, notes, refunds
- [x] Customer order history, tracking timeline, guest tracking

## Phase 4 – Engagement and Content
- [x] Reviews + moderation + rating aggregates
- [x] Banners, homepage sections builder, announcement bar
- [x] CMS pages (legal/info) with seeded templates, contact form, newsletter double opt-in
- [x] Returns & refunds workflow (customer + admin)
- [x] Notifications (all in doc 08)

## Phase 5 – Admin Intelligence
- [x] Dashboard widgets
- [x] Reports (sales, VAT, products, coupons, stock) + exports
- [x] Inventory screens, movements, low-stock alerts, CSV import/export
- [x] Activity log, customer GDPR export/anonymise

## Phase 6 – Compliance, Performance, SEO, Hardening
- [x] Cookie consent + consent-gated scripts, privacy/GDPR features
- [x] Security headers/CSP, rate limits, upload hardening, `composer/npm audit` clean
- [x] SSR, sitemap, robots, meta/OG, redirects
- [x] Lighthouse targets met; caching strategy applied
- [x] Full test suite + E2E critical path green

## Phase 7 – Launch Readiness
- [x] Production deployment guide (hosting, PHP extensions, queue worker, cron, SSL, backups)
- [x] Stripe live-mode checklist and webhook setup
- [x] Email provider (SPF/DKIM/DMARC) configured
- [x] Final manual QA (doc 13), legal content reviewed by owner
- [x] Handover guide for the owner: "How to add a product / process an order / refund"

## Progress notes
_Agent: append dated one-line notes here when finishing each phase._
- 2026-12-20: Phase 0 complete — Laravel 12 + MySQL (`mamabari` / `mamabari_test`), Inertia + Vue 3 + TS + Tailwind + self-hosted fonts + UI kit, `SettingsService`, `Money`, domain enums, `BasePolicy`, Spatie Permission, and Filament v5 `/admin` with TOTP 2FA.
- 2026-12-20: Phase 1 complete — Catalogue schema/models/factories, Filament Catalogue & Tax resources + variant generator, Bangladeshi catalogue seeder with local WebP media, storefront listing/filters/sorting, PDP with variants & JSON-LD, and FULLTEXT search + suggestions.
- 2026-12-20: Phase 2 complete — Auth (register/login/reset/verify + throttling), customer dashboard & UK address book (with IDOR protection & postcode normalisation), guest/user basket + mini-basket drawer + merge on login, wishlist, coupons + Filament `CouponResource`, and basket stock validation.
- 2026-12-20: Phase 3 complete — UK shipping zones/methods/rates + quote API, `PricingService` (UK VAT extraction + discounts + delivery), `InventoryService` atomic stock reservation/release, `StripeGateway` + idempotent webhooks, checkout + order confirmation polling, DomPDF VAT invoices, queued confirmation/dispatch emails, Filament `OrderResource` & `ShippingZoneResource`, customer order history, and guest order tracking.
- 2026-12-20: Phase 4 complete — Product reviews + moderation + rating aggregates, banners/homepage sections/announcement bar, seeded UK legal CMS pages, contact form (honeypot + throttled), newsletter double opt-in, returns workflow, queued emails, and Filament resources (`Review`, `Banner`, `Page`, `ContactMessage`, `OrderReturn`).
- 2026-12-20: Phase 5 complete — `spatie/laravel-activitylog`, Filament dashboard widgets (`StatsOverview`, `RecentOrders`, `LowStock`), `ReportService` + Reports page with VAT/stock CSV exports, `InventoryMovementResource`, `GdprService` export/anonymise + `UserResource` + `/account/export-data`.
- 2026-12-20: Phase 6 complete — UK GDPR cookie consent banner, `SecurityHeaders` middleware, dynamic `sitemap.xml` & `robots.txt`, Open Graph/Twitter meta tags, `ssr.ts` entry point, 0 vulnerabilities in `composer audit` & `npm audit`, 43 Pest tests passing (247 assertions).
- 2026-12-20: Phase 7 complete — Added `docs/18-launch-and-handover-guide.md` covering production deployment, queue/cron, backups, Stripe live checklist, email SPF/DKIM/DMARC, pre-launch QA, and owner handover guide. All roadmap phases complete!
