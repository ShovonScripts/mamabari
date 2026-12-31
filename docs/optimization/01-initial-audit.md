# Phase 1 — Initial Architecture, Performance & Security Audit

**Project:** Mamabari (UK E-Commerce Platform)
**Date:** 31 December 2026
**Environment:** Local XAMPP on Windows (PHP 8.2.12 ZTS, MariaDB 10.4.32, Node 24.14.0 / npm 11.9.0)

---

## 1. Technology Stack

| Layer | Component | Measured Version / Configuration |
|---|---|---|
| Backend Runtime | PHP | `8.2.12` (ZTS Visual C++ 2019 x64) |
| PHP Extensions | Loaded | `gd`, `intl`, `pdo_mysql`, `mbstring`, `zip`, `exif` (`opcache`, `redis`, `imagick` **not loaded** in CLI) |
| Framework | Laravel | `12.77.0` |
| Admin Panel | Filament | `^5.12` (Livewire 4) |
| Storefront Bridge | Inertia.js | `inertiajs/inertia-laravel ^3.8` + `@inertiajs/vue3 ^3.12.0` |
| Frontend | Vue + TypeScript | Vue `3.5.48`, TypeScript `6.0.3`, Pinia `4.1.1`, `@vueuse/core ^15.1.0`, `lucide-vue-next ^1.0.0` |
| Build & Styling | Vite + Tailwind CSS | Vite `7.3.8`, Tailwind CSS `4.0.0` (`@tailwindcss/vite`) |
| Database | MariaDB | `10.4.32-MariaDB` (`mamabari` / `mamabari_test`) |
| Cache / Session / Queue | Drivers | `CACHE_STORE=database`, `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database` |
| Redis | Availability | Not installed / `phpredis` not loaded locally |
| Payments & PDF | Stripe + DomPDF | `stripe/stripe-php ^24.0`, `@stripe/stripe-js ^10.5.1`, `barryvdh/laravel-dompdf ^3.1` |
| Media / Auth / RBAC | Spatie Suite | `laravel-medialibrary ^11.25` (WebP conversions via GD), `laravel-permission ^6.25`, `laravel-activitylog ^4.12`, `laravel-sluggable ^3.8` |
| Quality Tooling | Tests & Linters | Pest `3.8` (84 tests / 520 assertions), PHPStan/Larastan `3.16`, Pint `1.24`, ESLint, Prettier, `vue-tsc` |

---

## 2. Existing Architecture Strengths

- **Strict Eloquent mode** enabled outside production (`Model::shouldBeStrict(! app()->isProduction())`), preventing silent N+1 lazy loading in dev/test.
- **Money integrity:** Prices stored in integer pence (`Money` value object); server-side recalculation in `PricingService` and `OrderService`.
- **Concurrency safety:** `lockForUpdate()` used for stock reservation, coupon usage caps, order status transitions, and sequential order numbers.
- **Queued mailables:** All 6 `App\Mail\*` classes implement `ShouldQueue`.
- **WebP media pipeline:** `Product` registers `thumb` (300x375), `card` (600x750), and `large` (1200x1500) WebP conversions; hero/kalka backgrounds ship WebP alongside JPEG fallback.
- **Search & checkout UX:** Header search suggestions and checkout postcode quotes already implement debouncing + `AbortController`.
- **Quality gates passing at baseline:**
  - `php artisan test`: **84 passed (520 assertions)** in 64.10s.
  - `vendor/bin/phpstan analyse`: **0 errors**.
  - `vendor/bin/pint --test`: **passed**.
  - `npm run type-check`: **0 errors**.
  - `npm audit --omit=dev`: **0 vulnerabilities**.

---

## 3. Measured Performance Baseline

### 3.1 Backend HTTP & SQL Query Baseline (Warm 2nd Pass, Anonymous Guest)

Measured directly against the Laravel HTTP kernel with `DB::enableQueryLog()` on `mamabari` MariaDB:

| Route | HTTP | Total Time | Total SQL Queries | SQL Time | Duplicate Query Patterns |
|---|---:|---:|---:|---:|---|
| `GET /` | 200 | 43 ms | **39** | 14 ms | `select * from cache where key in (?)` **x23** |
| `GET /shop` | 200 | 46 ms | **36** | 11 ms | `select * from cache where key in (?)` **x23** |
| `GET /combos` | 200 | 22 ms | **28** | 7 ms | `select * from cache where key in (?)` **x23** |
| `GET /blog` | 200 | 24 ms | **29** | 7 ms | `select * from cache where key in (?)` **x23** |
| `GET /product/{slug}` | 200 | ~35 ms | ~36 | ~11 ms | `select * from cache where key in (?)` **x23** |

### 3.2 Frontend Production Build Baseline (`npm run build`)

- Build duration: **4.81s** (2,457 modules transformed).
- Main entry JS: `app-*.js` = **218.47 kB** (**75.12 kB gzip**) — single unsplit vendor + app bundle.
- Layout chunk: `StorefrontLayout-*.js` = **41.09 kB** (**11.92 kB gzip**).
- Largest page chunks: `Product/Show` = **22.88 kB**, `Checkout/Index` = **17.71 kB**, `Shop/Index` = **15.51 kB**, `Home` = **13.30 kB**.
- CSS bundle: `app-*.css` = **94.39 kB** (**17.88 kB gzip**) + **8.81 kB** (**1.14 kB gzip**).
- Font assets emitted: **33 font files** (`.woff2` + legacy `.woff`, including unused Cyrillic, Greek, Vietnamese subsets for Inter & Playfair Display).
- Public images: `hero-nakshi-bg.webp` (118.8 KB vs 1,295.8 KB JPG), `kalka-pattern-bg.webp` (125.9 KB vs 1,420.6 KB JPG).
- Real-user Core Web Vitals / Lighthouse lab metrics: not measured in headless Chrome during CLI baseline; will be assessed via static bundle/asset/layout analysis and build verification.

---

## 4. Identified Problems

### 4.1 Critical Security Concerns (P0)

1. **17 Composer Dependency Vulnerabilities (including CRITICAL RCE):**
   - `composer audit` reports **17 security advisories across 9 packages**, including:
     - **CRITICAL:** `livewire/livewire` (`GHSA-cj62-77f8-5j8p`) — Remote Code Execution via paginated components (affects Filament 5 admin panel).
     - **HIGH:** `kirschbaum-development/eloquent-power-joins` (`GHSA-x2qr-f49m-x39g`) — SQL injection via operator/aggregation/sort arguments.
     - **HIGH:** `egulias/email-validator` (`GHSA-gqww-hx7q-rvqm`, `GHSA-8fc8-4g95-gg3h`) — SMTP command injection & quadratic CPU DoS.
     - **HIGH:** `masterminds/html5`, `nette/php-generator`.
     - **MEDIUM/LOW:** `league/commonmark`, `nesbot/carbon`, `nette/utils`, `openspout/openspout`.
2. **Missing Rate Limiting on Sensitive / Expensive Endpoints:**
   - `POST /basket/coupon` has no throttle (allows automated voucher code enumeration/brute-forcing).
   - `POST /checkout` has no throttle (allows order-creation/stock-reservation abuse).
   - `POST /products/{slug}/reviews`, `POST /combos/{slug}/add`, and `GET /account/export-data` (expensive GDPR export) have no throttle middleware.
3. **HTML Rendering (`v-html`) & Security Headers:**
   - `Blog/Show.vue`, `Pages/Show.vue`, and `Product/Show.vue` render admin-authored HTML via `v-html` without server-side HTML sanitization on output (risk of stored XSS if an admin account is compromised or unsafe HTML is pasted).
   - `SecurityHeaders` lacks `X-Permitted-Cross-Domain-Policies` and `Cross-Origin-Opener-Policy`.

### 4.2 High-Impact Performance Bottlenecks (P1)

4. **23 Redundant `cache` Table Queries Per Request (`SettingsService`):**
   - `SettingsService::all()` calls `Cache::rememberForever()` on every `get()` without per-request in-memory memoization.
   - Because `CACHE_STORE=database`, `MailConfigService` (10 calls), `SeoManagerService` (in `app.blade.php`), `CheckStoreMaintenanceMode`, and `HandleInertiaRequests` execute **23 identical `SELECT * FROM cache` queries on every single HTTP request**.
5. **Cache-Miss-on-Null Bug for Popup Banner (`HandleInertiaRequests`):**
   - `Cache::remember(Banner::POPUP_CACHE_KEY, ...)` returns `null` when no popup banner is active. Laravel's `Cache::remember()` treats `null` as a cache miss, causing a `SELECT * FROM banners` + `INSERT INTO cache` **on every single page view**.
6. **Uncached High-Traffic Storefront Queries:**
   - `HomeController` executes 11+ catalog/banner/section queries on every anonymous homepage hit with no caching.
   - `CatalogueController` queries the full category tree and filterable attributes on every `/shop`, `/category/*`, `/brand/*`, and `/search` request without caching.
   - `ShippingService::resolveZone()` queries all active zones, postcodes, methods, and rates on every shipping quote and checkout without caching.
7. **Missing Composite Database Indexes:**
   - `products`: missing `(status, is_featured, published_at)`, `(status, category_id, base_price_pence)`, `(status, base_price_pence)`, and `(status, rating_average, rating_count)`.
   - `orders`: missing `(payment_status, placed_at)` (used across reports & widgets) and `(user_id, placed_at)` (account orders).
   - `product_variants`: missing `(product_id, is_active, sort_order)`.
   - `banners`: missing `(placement, is_active, sort_order)`.
   - `blog_posts`: missing `(status, published_at)` and `(status, category, published_at)`.
   - `carts`: missing `(expires_at)` (used by cleanup command).
8. **Inefficient Reporting Queries (`ReportService`):**
   - `salesSummary()` runs 5 separate queries (`count()` + 4 cloned `sum()` calls) against `orders` instead of a single aggregate query.
   - `estimatedGrossProfit()` hydrates all matching `OrderItem` models into PHP memory instead of computing via SQL `JOIN` + `SUM`.
   - `vatBreakdown()` and `topProducts()` use correlated `whereHas('order', ...)` subqueries instead of `JOIN orders`.

### 4.3 Medium-Impact Frontend, Asset & Delivery Issues (P2)

9. **Apache Delivery Optimization Missing (`public/.htaccess`):**
   - No `mod_deflate`/`mod_brotli` compression rules or `mod_expires`/`Cache-Control` headers for immutable Vite `/build/assets/*` and static images.
10. **Vite Bundle Splitting & Font Footprint:**
    - `app-*.js` (218.47 kB) bundles Vue, Inertia, Pinia, and shared utilities together; splitting stable vendor libraries improves browser cache hit rates across deploys.
    - `@fontsource` imports emit `.woff` fallbacks and unused language subsets (Cyrillic/Greek/Vietnamese) alongside `.woff2`.
11. **Optimistic UI & Image Dimensions:**
    - `ProductCard.vue` wishlist toggle waits for a full server round-trip before updating heart state (no optimistic toggle/rollback or double-click guard).
    - Several `<img>` elements in `SiteHeader.vue`, `Basket/Index.vue`, and `Home.vue` lack explicit `width`/`height` attributes (CLS risk).
12. **Reliability & Observability:**
    - No slow-query logging (`DB::whenQueryingForLongerThan`) or lifecycle-timeout monitoring.
    - Mailables (`OrderConfirmationMail`, `OrderShippedMail`, etc.) lack explicit `$tries`, `$backoff`, and `$timeout` properties.
    - `Health` endpoint is only basic `/up` without DB/cache connectivity verification for monitoring probes.

### 4.4 Infrastructure Limitations (Local XAMPP vs Production)

- Local XAMPP runs Apache + PHP 8.2 without Redis, OPcache CLI, or HTTP/3.
- Horizontal scaling (load balancing, shared Redis cache/session/queue, S3/R2 object storage, read replicas, CDN) requires production infrastructure beyond local XAMPP and will be documented in the final report.
