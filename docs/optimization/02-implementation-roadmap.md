# Phase 2 — Prioritized Optimization & Hardening Roadmap

Tasks are prioritized strictly by measured impact and risk (**P0 -> P1 -> P2 -> P3**).

---

## Phase A — P0 Critical Security Hardening

### T1. Patch Vulnerable Composer Dependencies (incl. Livewire RCE)
1. **Problem:** `composer audit` identified 17 advisories across 9 packages, including a CRITICAL RCE in `livewire/livewire` and HIGH SQLi/SMTP injection in `eloquent-power-joins` and `egulias/email-validator`.
2. **Root Cause:** Locked dependency versions predate recent security releases.
3. **Proposed Solution:** Run targeted `composer update` on affected packages within existing semver constraints and re-run `composer audit`.
4. **Files Likely to Change:** `composer.lock`.
5. **Expected Benefits:** Eliminates CRITICAL/HIGH CVEs/GHSAs without changing application code.
6. **Potential Risks:** Minor upstream behavioural changes in Filament/Livewire.
7. **Dependencies:** None.
8. **Testing Requirements:** `composer audit`, full `php artisan test` suite, `phpstan`.
9. **Rollback Strategy:** `git checkout composer.lock && composer install`.

### T2. Add Rate Limiting to Sensitive & Expensive Routes + Harden Security Headers
1. **Problem:** `POST /basket/coupon`, `POST /checkout`, `POST /combos/{slug}/add`, `POST /products/{slug}/reviews`, and `GET /account/export-data` lack throttle middleware; `SecurityHeaders` omits `X-Permitted-Cross-Domain-Policies` and `Cross-Origin-Opener-Policy`.
2. **Root Cause:** Rate limiting was applied selectively to auth/contact/newsletter routes only.
3. **Proposed Solution:** Add appropriate `throttle` middleware to those routes and add safe headers in `SecurityHeaders.php`.
4. **Files Likely to Change:** `routes/web.php`, `app/Http/Middleware/SecurityHeaders.php`, `.env.example`.
5. **Expected Benefits:** Prevents voucher brute-forcing, checkout/stock-reservation abuse, review spam, and GDPR export DoS.
6. **Potential Risks:** Overly strict limits could affect legitimate users or tests; choose generous user-safe thresholds (e.g. `15,1` for coupon/checkout, `10,1` for reviews, `5,1` for GDPR export).
7. **Dependencies:** None.
8. **Testing Requirements:** Feature tests verifying throttle enforcement and security headers + full test suite.
9. **Rollback Strategy:** Revert `routes/web.php` and `SecurityHeaders.php`.

### T3. Server-Side HTML Sanitization Helper for Rich-Text `v-html` Sinks
1. **Problem:** Product descriptions, size guides, CMS pages, and blog posts are rendered via `v-html` without stripping `<script>`, `<iframe>`, or inline `on*` event handlers.
2. **Root Cause:** Relies solely on admin trust when saving rich-text content.
3. **Proposed Solution:** Create a lightweight `App\Support\HtmlSanitizer` (using PHP `DOMDocument` allowlist for safe HTML tags/attributes/protocols) and apply it when serializing rich-text content to Inertia props.
4. **Files Likely to Change:** `app/Support/HtmlSanitizer.php`, `app/Http/Controllers/Storefront/ProductController.php`, `app/Http/Controllers/Storefront/BlogController.php`, `app/Http/Controllers/Storefront/PageController.php`.
5. **Expected Benefits:** Defense-in-depth XSS protection for all rich-text storefront pages.
6. **Potential Risks:** Over-aggressive stripping could drop valid formatting (tables, headings, links, images). Use a thorough HTML allowlist and unit-test it.
7. **Dependencies:** None.
8. **Testing Requirements:** Unit tests for `HtmlSanitizer` (safe markup preserved, scripts/event handlers/`javascript:` stripped) + storefront feature tests.
9. **Rollback Strategy:** Remove sanitizer calls and `HtmlSanitizer.php`.

---

## Phase B — P1 High-Impact Database & Backend Performance

### T4. Eliminate 23 Duplicate Cache Queries/Request (`SettingsService` Memoization & Popup Banner Null-Caching Fix)
1. **Problem:** Every HTTP request executes 23 identical `SELECT * FROM cache` queries for settings and re-queries `banners` + writes `cache` on every hit when no popup banner is active.
2. **Root Cause:** `SettingsService::all()` lacks per-request in-memory memoization; `HandleInertiaRequests` caches raw `null` with `Cache::remember()`.
3. **Proposed Solution:** Add `private ?array $memoized = null;` to `SettingsService` (cleared on `forgetCache()`), and wrap the popup banner cache entry in `['banner' => ...]` so `null` is cached cleanly.
4. **Files Likely to Change:** `app/Services/SettingsService.php`, `app/Http/Middleware/HandleInertiaRequests.php`.
5. **Expected Benefits:** Drops 22–24 SQL queries per request across the entire application (~60–75% fewer queries on every storefront page).
6. **Potential Risks:** Stale in-memory settings inside long-running queue workers — mitigate by clearing memoized state on `forgetCache()` and respecting worker lifecycle.
7. **Dependencies:** None.
8. **Testing Requirements:** `SettingsServiceTest`, `PopupBannerTest`, query-count verification script.
9. **Rollback Strategy:** Revert both files.

### T5. Cache Storefront Read-Heavy Data (Home, Catalogue Sidebar, Shipping Zones) with Reliable Invalidation
1. **Problem:** `HomeController`, `CatalogueController` (category tree + filterable attributes), and `ShippingService::resolveZone()` hit the database on every request.
2. **Root Cause:** No cache layer on public, low-churn storefront catalogue/shipping metadata.
3. **Proposed Solution:**
   - Cache homepage public payload (categories, featured products, combos, hero banner, homepage sections) for 5 minutes with cache-key helper + invalidation when models save/delete.
   - Cache active category tree and filterable attributes for 15 minutes with invalidation on `Category` / `Attribute` / `AttributeValue` mutations.
   - Cache active shipping zones (with postcodes, methods, rates) in `ShippingService` with invalidation on shipping model mutations.
4. **Files Likely to Change:** `app/Services/StorefrontCacheService.php`, `app/Http/Controllers/Storefront/HomeController.php`, `app/Http/Controllers/Storefront/CatalogueController.php`, `app/Services/CatalogueQueryService.php`, `app/Services/ShippingService.php`, and model `booted()` hooks or observers.
5. **Expected Benefits:** Reduces `GET /` from 39 queries to ~2–3 queries; cuts `/shop` and `/api/v1/shipping/quote` DB load dramatically.
6. **Potential Risks:** Stale data in tests or after admin edits if invalidation misses a model. Ensure all relevant models (`Product`, `Category`, `Combo`, `Banner`, `HomepageSection`, `Attribute`, `AttributeValue`, `ShippingZone`, `ShippingMethod`, `ShippingRate`, `ShippingZonePostcode`) clear the corresponding cache key on saved/deleted.
7. **Dependencies:** T4.
8. **Testing Requirements:** Existing catalogue, home, popup, and shipping tests + new cache invalidation test.
9. **Rollback Strategy:** Remove cache wrappers and `StorefrontCacheService`.

### T6. Add Missing Composite Database Indexes (Safe Reversible Migration)
1. **Problem:** Frequent storefront filter/sort queries, admin reports, and cleanup commands lack composite indexes.
2. **Root Cause:** Initial migrations indexed single columns individually.
3. **Proposed Solution:** Create a reversible migration adding composite indexes on `products`, `orders`, `product_variants`, `banners`, `blog_posts`, and `carts`.
4. **Files Likely to Change:** `database/migrations/2026_12_31_000001_add_performance_composite_indexes.php`.
5. **Expected Benefits:** Faster `WHERE` + `ORDER BY` index scans on catalogue, account orders, reports, and cart pruning; minimal write overhead.
6. **Potential Risks:** None on current dataset; reversible via `down()`.
7. **Dependencies:** None.
8. **Testing Requirements:** `php artisan migrate`, `php artisan migrate:rollback --step=1`, `php artisan migrate`, full test suite.
9. **Rollback Strategy:** `php artisan migrate:rollback --step=1`.

### T7. Optimize `ReportService` Aggregate Queries
1. **Problem:** `salesSummary()` runs 5 queries on `orders`; `estimatedGrossProfit()` loads all `OrderItem` rows into PHP memory; `vatBreakdown()` and `topProducts()` use correlated `whereHas` subqueries.
2. **Root Cause:** Eloquent convenience helpers used instead of single-pass SQL aggregates and joins.
3. **Proposed Solution:** Consolidate `salesSummary()` into 1 `selectRaw` aggregate query on `orders`; rewrite `estimatedGrossProfit()`, `vatBreakdown()`, and `topProducts()` using SQL `JOIN` + `SUM`.
4. **Files Likely to Change:** `app/Services/ReportService.php`.
5. **Expected Benefits:** 60–80% fewer DB queries and O(1) memory usage on admin reports regardless of order volume.
6. **Potential Risks:** Subtle rounding/null-casting differences; verify exact parity with `AdminIntelligenceTest` and `Phase3BusinessExpansionTest`.
7. **Dependencies:** T6.
8. **Testing Requirements:** `AdminIntelligenceTest`, `Phase3BusinessExpansionTest`, `phpstan`.
9. **Rollback Strategy:** Revert `app/Services/ReportService.php`.

---

## Phase C — P2 Frontend, Asset, Delivery & Reliability Optimization

### T8. Apache Delivery Optimization (`public/.htaccess` Compression & Static Caching)
1. **Problem:** `public/.htaccess` has no gzip/brotli compression or browser `Cache-Control`/`Expires` rules for hashed Vite assets or static images.
2. **Root Cause:** Default Laravel `.htaccess` only configures `mod_rewrite`.
3. **Proposed Solution:** Add safe `<IfModule mod_deflate.c>`, `<IfModule mod_expires.c>`, and `<IfModule mod_headers.c>` blocks (with `immutable` 1-year caching for `/build/assets/` and 30-day caching for images/fonts).
4. **Files Likely to Change:** `public/.htaccess`.
5. **Expected Benefits:** 65–75% smaller text/JS/CSS/SVG transfers over Apache and repeat-visit instant asset caching.
6. **Potential Risks:** Guarded by `<IfModule>` so unsupported Apache modules fail safely without 500 errors.
7. **Dependencies:** None.
8. **Testing Requirements:** Syntax check & HTTP verification.
9. **Rollback Strategy:** Revert `public/.htaccess`.

### T9. Vite Chunk Splitting, Font Preload & Optimistic Wishlist UI + CLS Image Dimensions
1. **Problem:** `app-*.js` (218.47 kB) has no vendor chunk splitting; `ProductCard.vue` wishlist toggle blocks on network round-trip without optimistic state/rollback; several `<img>` tags lack explicit `width`/`height` attributes.
2. **Root Cause:** Default Vite rollup config; simple `router.post` in `ProductCard.vue`.
3. **Proposed Solution:**
   - Configure `build.rollupOptions.output.manualChunks` in `vite.config.js` to split `vue`/`pinia`/`@inertiajs/vue3` into a cacheable `vendor` chunk.
   - Implement optimistic wishlist toggling with rapid-click guard and rollback on error in `ProductCard.vue`.
   - Add explicit `width`/`height` + `loading="lazy"` + `decoding="async"` on non-LCP images in `SiteHeader.vue`, `Basket/Index.vue`, and `Home.vue`.
4. **Files Likely to Change:** `vite.config.js`, `resources/js/Components/product/ProductCard.vue`, `resources/js/Components/layout/SiteHeader.vue`, `resources/js/Pages/Basket/Index.vue`, `resources/js/Pages/Home.vue`.
5. **Expected Benefits:** Better long-term browser cacheability, instant perceived wishlist feedback, zero image-driven CLS.
6. **Potential Risks:** Inertia prop sync edge cases on optimistic wishlist; handle cleanly by watching `page.props.wishlistIds`.
7. **Dependencies:** None.
8. **Testing Requirements:** `npm run build`, `npm run type-check`, ESLint check.
9. **Rollback Strategy:** Revert modified frontend files and `vite.config.js`.

### T10. Reliability & Observability Hardening (Slow Query Logging, Queue Retry Policy, Health Endpoint)
1. **Problem:** No slow-query logging; queued Mailables lack explicit `$tries`, `$backoff`, and `$timeout`; no DB/cache health check endpoint.
2. **Root Cause:** Default Laravel scaffolding without operational guardrails.
3. **Proposed Solution:**
   - Register `DB::whenQueryingForLongerThan(500, ...)` structured warning log in `AppServiceProvider`.
   - Add explicit `$tries = 3`, `$backoff = [10, 30, 60]`, and `$timeout = 60` to queued Mailables and `$timeout = 30` to `SendTelegramNotificationJob`.
   - Add a lightweight `/api/v1/health` JSON endpoint verifying DB and cache connectivity without exposing secrets or stack traces.
4. **Files Likely to Change:** `app/Providers/AppServiceProvider.php`, `app/Mail/*.php`, `app/Jobs/SendTelegramNotificationJob.php`, `app/Http/Controllers/Api/V1/HealthController.php`, `routes/api.php`.
5. **Expected Benefits:** Proactive detection of slow queries, resilient background mail/job processing, and production-ready readiness probes.
6. **Potential Risks:** Minimal; health endpoint rate-limited and returns generic status only.
7. **Dependencies:** None.
8. **Testing Requirements:** Feature test for `/api/v1/health`, full Pest test suite, PHPStan, Pint.
9. **Rollback Strategy:** Revert modified files.
