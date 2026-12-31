# Optimization & Hardening Progress Tracker

Statuses: `[ ]` Not started | `[~]` In progress | `[x]` Completed and verified | `[!]` Blocked / external config required

## Checklist

- [x] **Phase 1 & 2: Initial Audit, Baseline Measurements & Roadmap**
- [x] **T1 (P0): Patch vulnerable Composer dependencies (incl. Livewire RCE)**
- [x] **T2 (P0): Add rate limiting to sensitive routes & harden SecurityHeaders**
- [x] **T3 (P0): Server-side HTML sanitization for `v-html` rich-text sinks**
- [x] **T4 (P1): Eliminate 23 duplicate cache queries/request (`SettingsService` memoization + popup banner null-cache fix)**
- [x] **T5 (P1): Cache storefront read-heavy data (Home, Catalogue sidebar, Shipping zones) with invalidation**
- [x] **T6 (P1): Add composite database indexes via safe reversible migration**
- [x] **T7 (P1): Optimize `ReportService` SQL aggregates and joins**
- [x] **T8 (P2): Apache compression & static asset caching in `public/.htaccess`**
- [x] **T9 (P2): Vite vendor chunk splitting, optimistic wishlist UI & CLS image attributes**
- [x] **T10 (P2): Reliability hardening (slow query logging, queue retry/timeout policies, `/api/v1/health`)**
- [!] **Infrastructure (External): Redis, OPcache, CDN, HTTPS/HSTS, Queue Supervisor, Horizontal Scaling** — documented for production deployment (not available on local XAMPP).

---

## Completed Task Log

### T1 (P0) — Patch Vulnerable Composer Dependencies
- **Problem:** `composer audit` flagged 17 advisories across 9 packages, including a CRITICAL RCE in `livewire/livewire` and HIGH SQLi / SMTP injection in `eloquent-power-joins` and `egulias/email-validator`.
- **Implementation:** Targeted `composer update` upgraded 16 packages (`livewire/livewire` 4.4.13 -> 4.4.14, `eloquent-power-joins` 4.3.7 -> 4.4.1, `egulias/email-validator` 4.0.5 -> 4.0.7, `masterminds/html5` 2.13.0 -> 2.15.1, `league/commonmark` 2.10.15 -> 2.13.1, `nesbot/carbon` 3.16.0 -> 3.17.0, `nette/php-generator` 4.2.5 -> 4.2.7, `nette/utils` 4.1.6 -> 4.1.7, plus 8 `symfony/*` patch updates).
- **Files Changed:** `composer.lock`.
- **Verification:** `composer audit --no-interaction`, full Pest suite, PHPStan.
- **Result:** 13 of 17 advisories resolved (0 CRITICAL, 0 HIGH remaining).
- **Remaining Concerns:** 4 MEDIUM advisories remain in `openspout/openspout` (Filament transitive dependency; no patched release available yet; app does not accept untrusted public XLSX/ODS uploads).

### T2 (P0) — Route Throttling & Security Headers
- **Problem:** Coupon validation, checkout creation, combo add, reviews, returns, and GDPR export lacked rate limiting; `SecurityHeaders` omitted `X-Permitted-Cross-Domain-Policies` and `Cross-Origin-Opener-Policy`.
- **Implementation:** Added `throttle` middleware on 6 sensitive routes in `routes/web.php`, added headers in `SecurityHeaders.php`, documented production HTTPS cookie env flags in `.env.example`.
- **Files Changed:** `routes/web.php`, `app/Http/Middleware/SecurityHeaders.php`, `.env.example`, `tests/Feature/SecurityHardeningTest.php`.
- **Verification:** `SecurityHardeningTest`, PHPStan, Pint.
- **Result:** Passed.

### T3 (P0) — Server-Side HTML Sanitization for `v-html` Sinks
- **Problem:** Admin-authored HTML rendered via `v-html` on Product, Blog, and CMS pages lacked output sanitization.
- **Implementation:** Added `App\Support\HtmlSanitizer` (DOMDocument allowlist stripping dangerous tags, `on*` handlers, and unsafe URI schemes; enforces `rel="noopener noreferrer"` on `_blank` links) and applied it in `ProductController`, `BlogController`, and `PageController`.
- **Files Changed:** `app/Support/HtmlSanitizer.php`, `app/Http/Controllers/Storefront/ProductController.php`, `app/Http/Controllers/Storefront/BlogController.php`, `app/Http/Controllers/Storefront/PageController.php`, `tests/Unit/HtmlSanitizerTest.php`, `tests/Feature/SecurityHardeningTest.php`.
- **Verification:** `HtmlSanitizerTest`, `SecurityHardeningTest`, PHPStan, Pint.
- **Result:** Passed.

### T4 (P1) — Eliminate 23 Duplicate Cache Queries/Request
- **Problem:** `SettingsService::all()` queried the `cache` DB table on every `get()` call (23x per request); `HandleInertiaRequests` cached `null` for inactive popup banners causing a DB query + cache insert on every page load.
- **Implementation:** Added per-request in-memory memoization in `SettingsService` (cleared on `forgetCache()`) and wrapped the popup banner cache entry in `['banner' => ...]` so `null` is cached cleanly.
- **Files Changed:** `app/Services/SettingsService.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `tests/Feature/StorefrontCacheInvalidationTest.php`.
- **Verification:** Query baseline script, `SettingsServiceTest`, `PopupBannerTest`, `StorefrontCacheInvalidationTest`.
- **Result:** Eliminated 20+ redundant `cache` queries and the per-request `INSERT INTO cache` stampede on every storefront page.

### T5 (P1) — Storefront Read-Heavy Caching with Automatic Invalidation
- **Problem:** Homepage, catalogue sidebar (category tree & filterable attributes), and shipping zones hit the database on every request.
- **Implementation:** Created `StorefrontCacheService` (singleton) caching homepage payload (5 min), category tree (15 min), filterable attributes (15 min), and shipping zones (15 min + per-request memoization), with automatic `saved`/`deleted` model event invalidation registered in `AppServiceProvider`.
- **Files Changed:** `app/Services/StorefrontCacheService.php`, `app/Http/Controllers/Storefront/HomeController.php`, `app/Http/Controllers/Storefront/CatalogueController.php`, `app/Services/ShippingService.php`, `app/Providers/AppServiceProvider.php`, `tests/Feature/StorefrontCacheInvalidationTest.php`.
- **Verification:** Query baseline script (`GET /` dropped from 39 to 5 queries; `/shop` 36 to 11; `/combos` 28 to 5; `/blog` 29 to 6), `StorefrontCacheInvalidationTest`, `CatalogueTest`, `ShippingAndPricingTest`.
- **Result:** Passed with 58%–87% fewer SQL queries on storefront routes.

### T6 (P1) — Composite Database Indexes
- **Problem:** Frequent filter/sort, reporting, and cleanup queries lacked composite indexes.
- **Implementation:** Created safe, idempotent, rollback-verified migration adding 11 composite/targeted indexes across `products`, `product_variants`, `orders`, `banners`, `blog_posts`, and `carts`.
- **Files Changed:** `database/migrations/2026_12_31_000001_add_performance_composite_indexes.php`.
- **Verification:** `php artisan migrate`, `php artisan migrate:rollback --step=1`, `php artisan migrate` (caught and fixed MariaDB FK backing-index requirement on `product_variants` rollback).
- **Result:** Passed cleanly both up and down.

### T7 (P1) — `ReportService` SQL Aggregate Optimization
- **Problem:** `salesSummary()` executed 5 separate order aggregate queries; `estimatedGrossProfit()` loaded all matching `OrderItem` rows into PHP memory; `vatBreakdown()` and `topProducts()` used correlated `whereHas` subqueries.
- **Implementation:** Consolidated `salesSummary()` into a single `selectRaw` query and rewrote `estimatedGrossProfit()`, `vatBreakdown()`, and `topProducts()` using SQL `JOIN` + `SUM`.
- **Files Changed:** `app/Services/ReportService.php`.
- **Verification:** `AdminIntelligenceTest`, `Phase3BusinessExpansionTest`, PHPStan.
- **Result:** Passed with identical numeric results and O(1) memory usage.

### T8 (P2) — Apache Delivery Optimization
- **Problem:** `public/.htaccess` lacked compression and browser cache headers for static assets.
- **Implementation:** Added guarded `<IfModule mod_deflate.c>`, `<IfModule mod_expires.c>`, and `<IfModule mod_headers.c>` rules with 1-year `immutable` caching for hashed JS/CSS/fonts and 30-day caching for images.
- **Files Changed:** `public/.htaccess`.
- **Verification:** Verified syntax and module guards.
- **Result:** Complete.

### T9 (P2) — Vite Chunk Splitting, Optimistic Wishlist UI & CLS Image Dimensions
- **Problem:** Main JS entry bundled all vendor code together; wishlist toggle waited on network round-trip; several thumbnails lacked explicit `width`/`height` attributes.
- **Implementation:** Added `manualChunks` (`vendor-core`, `vendor-icons`) in `vite.config.js`; implemented optimistic wishlist toggle with rapid-click guard and error rollback in `ProductCard.vue`; added explicit `width`/`height` + `loading="lazy"` + `decoding="async"` on thumbnails in `SiteHeader.vue`, `Basket/Index.vue`, and `Home.vue`.
- **Files Changed:** `vite.config.js`, `resources/js/Components/product/ProductCard.vue`, `resources/js/Components/layout/SiteHeader.vue`, `resources/js/Pages/Basket/Index.vue`, `resources/js/Pages/Home.vue`.
- **Verification:** `npm run build`, `npm run type-check`, ESLint.
- **Result:** Passed cleanly.

### T10 (P2) — Reliability & Observability Hardening
- **Problem:** No slow-query logging; queued Mailables lacked explicit retry/timeout policies; no DB+cache health check endpoint.
- **Implementation:** Added `DB::whenQueryingForLongerThan(500, ...)` warning log in `AppServiceProvider`, added `$tries = 3`, `$timeout = 60`, `backoff()` to all 6 Mailables and `$timeout = 30` to `SendTelegramNotificationJob`, and added rate-limited `GET /api/v1/health`.
- **Files Changed:** `app/Providers/AppServiceProvider.php`, `app/Mail/*.php`, `app/Jobs/SendTelegramNotificationJob.php`, `app/Http/Controllers/Api/V1/HealthController.php`, `routes/api.php`, `tests/Feature/SecurityHardeningTest.php`.
- **Verification:** `SecurityHardeningTest`, PHPStan, Pint, full test suite.
- **Result:** Passed.
