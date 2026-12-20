# 10 – Routes and API Conventions

Storefront pages are Inertia routes (web middleware, session auth, CSRF). JSON API is versioned under `/api/v1` and returns Laravel API Resources.

## Storefront routes
| Method | URI | Purpose |
|--------|-----|---------|
| GET | `/` | Homepage |
| GET | `/shop` | All products (filters via query string) |
| GET | `/category/{slug}` | Category listing (supports nested path `parent/child`) |
| GET | `/product/{slug}` | Product detail |
| GET | `/search?q=` | Search results |
| GET | `/basket` | Basket page |
| POST/PATCH/DELETE | `/basket/items` , `/basket/items/{id}` | Add/update/remove item |
| POST/DELETE | `/basket/coupon` | Apply/remove coupon |
| GET | `/checkout` | Checkout |
| POST | `/checkout` | Create order + PaymentIntent |
| GET | `/checkout/complete` | Result page (polls status) |
| GET | `/wishlist` + POST/DELETE `/wishlist/{product}` | Wishlist |
| GET | `/account` , `/account/orders`, `/account/orders/{number}`, `/account/addresses`, `/account/reviews`, `/account/profile` | Customer area (auth, verified) |
| POST | `/account/orders/{number}/returns` | Request return |
| POST | `/products/{slug}/reviews` | Submit review |
| GET/POST | `/track-order` | Guest tracking |
| GET | `/pages/{slug}` | CMS pages |
| POST | `/newsletter`, `/contact` | Forms (throttled + honeypot) |
| GET | `/sitemap.xml`, `/robots.txt` | SEO |
| POST | `/webhooks/stripe` | Stripe webhook (no CSRF, signature verified) |
Auth routes: register, login, logout, forgot/reset password, verify email (Laravel standard).

## JSON endpoints (`/api/v1`)
- `GET /search/suggestions?q=` – top products/categories (cached, throttled 60/min)
- `GET /products` , `GET /products/{slug}` – read-only catalogue (for future apps/vendors)
- `GET /shipping/quote?postcode=&basket=` – delivery options
- `GET /postcode/validate?postcode=`
Future: authenticated vendor endpoints via Sanctum.

## Conventions
- Validation in Form Requests; errors returned as 422 JSON or Inertia form errors.
- Consistent JSON envelope via API Resources: `{ "data": ..., "meta": ..., "links": ... }`.
- Use route model binding by slug where public, by `number` for orders (never expose incremental IDs publicly for orders).
- Rate limiting: login 5/min, forms 5/min, search 60/min, API 120/min.
- Money in API responses: `{ "amount": 1299, "formatted": "£12.99", "currency": "GBP" }`.
- Pagination: 24 products/page default (admin setting), cursor pagination for infinite scroll if used.
- HTTP status codes used correctly; never return 200 for failures.
