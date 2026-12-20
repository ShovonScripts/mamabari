# 02 – Architecture and Stack

## Chosen stack
| Layer | Choice | Notes |
|-------|--------|-------|
| Language | PHP 8.3+ | Match XAMPP version |
| Backend | Laravel (latest stable) | |
| Storefront | Vue 3 + **Inertia.js** + Vite + TypeScript (optional but preferred) | Server-routed, SEO-friendly, session auth with CSRF |
| Styling | Tailwind CSS | Design tokens in doc 09 |
| State | Pinia (only for cart drawer, UI state) | Server is the source of truth |
| Admin | **Filament** (latest stable) | Chosen: fastest route to a powerful, polished admin. Custom admin not needed |
| Database | MySQL / MariaDB (XAMPP) | utf8mb4, InnoDB |
| Cache/Queue | `database` driver locally; Redis optional in production | Queue worker via `php artisan queue:work` |
| Payments | Stripe (PaymentIntents + Payment Element + Webhooks) | Behind a provider interface |
| Images | spatie/laravel-medialibrary | WebP conversions, responsive sizes |
| Roles | spatie/laravel-permission (+ Filament Shield) | |
| Search | MySQL FULLTEXT + filters in v1; Laravel Scout driver-ready | Meilisearch later if needed |
| Mail | Laravel Mail, queued; Mailpit/log locally, SMTP provider in prod | |
| Testing | Pest (or PHPUnit), Vitest for critical Vue logic | |

### Why Inertia (decision)
Storefront needs strong SEO, fast first paint and simple secure auth. Inertia gives Vue components without maintaining a separate SPA + token auth. Enable **SSR** for production. Public JSON endpoints under `/api/v1` exist only where needed (search suggestions, webhooks, future mobile/vendor use).

## Recommended packages
- `spatie/laravel-medialibrary`, `spatie/laravel-permission`, `spatie/laravel-sluggable`, `spatie/laravel-activitylog`
- `stripe/stripe-php`
- `barryvdh/laravel-dompdf` (invoices / packing slips)
- `maatwebsite/excel` (exports in admin)
- Dev: `laravel/pint`, `larastan/larastan`, `barryvdh/laravel-debugbar`, `pestphp/pest`
- Frontend: `@inertiajs/vue3`, `pinia`, `@vueuse/core`, `vee-validate` or native Inertia forms, `swiper` (carousels), `lucide-vue-next` (icons)

## Folder structure (backend)
```
app/
  Actions/            # single-purpose business operations (PlaceOrder, ApplyCoupon...)
  Services/           # Cart, Pricing, Tax, Shipping, Inventory, Payment/*
  Models/
  Enums/              # OrderStatus, PaymentStatus, ReturnStatus, ProductType...
  Http/Controllers/Storefront/
  Http/Requests/      # Form Requests for all validation
  Http/Resources/     # API resources
  Policies/
  Filament/Resources|Pages|Widgets/
  Events/ Listeners/ Notifications/ Jobs/
  Support/Money.php   # pence <-> £ formatting
database/migrations|seeders|factories
resources/js/
  Pages/              # Inertia pages (Home, Shop/Index, Product/Show, Cart, Checkout, Account/*)
  Components/         # ui/ (Button, Input, Modal...), product/, cart/, layout/
  Layouts/ Composables/ Stores/ Types/
```

## Core architectural principles
1. **Thin controllers**, logic in Actions/Services, validation in Form Requests.
2. **Money in pence (integer)**; formatting only at the edge via `Money` helper and a Vue `formatPrice` composable (`Intl.NumberFormat('en-GB', {style:'currency', currency:'GBP'})`).
3. **Order snapshots:** order items copy product name, SKU, price, VAT, image at purchase time.
4. **Pricing pipeline:** `PricingService` computes line totals → discounts → shipping → VAT → grand total. One place only.
5. **Provider interfaces:** `PaymentGateway`, `ShippingProvider` so new providers plug in without touching checkout logic.
6. **Settings in DB** (key/value, cached) editable from Filament: store details, VAT, thresholds, emails, social links.
7. **Events** drive side effects (OrderPlaced → email, stock decrement, admin notification).
8. **Enums** for statuses; never magic strings.
9. Soft deletes on products, categories, customers' orders-related data.
10. `Model::preventLazyLoading(! app()->isProduction())` and `Model::shouldBeStrict()` in dev.
