# 12 – Security, Performance and SEO

## Security checklist
- Auth: bcrypt/argon hashing, throttled login, email verification, password rules (min 10 chars, breached-password check optional), session regeneration on login, "log out other devices".
- Admin: separate guard/panel access check, 2FA for admin users (Filament supports; enable for Super Admin/Admin), strong session timeouts.
- CSRF on all state-changing web routes (except signed webhooks). CORS minimal.
- Prevent mass assignment (`$fillable` explicit), IDOR checks via policies (customers only access their own orders/addresses/returns).
- SQL injection: Eloquent/query bindings only; no string-concatenated SQL.
- XSS: Vue escapes by default; sanitise any admin rich-text (HTMLPurifier/`mews/purifier`) before rendering with `v-html`.
- File uploads: validate mime + size, store outside web root or via media library, randomised names, never execute uploads.
- Security headers: CSP (allow Stripe domains), HSTS, X-Frame-Options/`frame-ancestors`, X-Content-Type-Options, Referrer-Policy, Permissions-Policy.
- Rate limiting and honeypot/captcha (Cloudflare Turnstile optional) on public forms.
- Secrets in `.env` only; `APP_DEBUG=false` in production; `composer audit` and `npm audit` in CI.
- Webhook signature verification and idempotency (doc 07).
- Order access for guests requires number + email match; signed URLs for downloads/invoices.
- Logging: no card data, no passwords, minimise PII; log security events (failed logins, role changes).
- Backups: nightly DB + media backups documented (spatie/laravel-backup recommended).

## Performance
- Eager loading, indexes (doc 03), cache catalogue fragments (categories tree, homepage sections, settings) with tags/keys invalidated on admin save.
- Image pipeline: WebP/AVIF conversions, responsive `srcset`, lazy loading, explicit dimensions.
- Vite code-splitting, route-level lazy components, tree-shaken icons, self-hosted fonts with `font-display: swap`.
- HTTP caching headers for static assets (hashed filenames), gzip/brotli at server.
- `php artisan config:cache route:cache view:cache event:cache` and OPcache in production.
- Targets: Lighthouse mobile ≥ 90 Performance/Accessibility/Best Practices/SEO on home, category, product; LCP < 2.5s, CLS < 0.1, INP < 200ms.
- Queue workers + scheduler (cron) in production.

## SEO
- SSR enabled for Inertia in production.
- Unique `<title>` and meta description per page (templates + admin overrides), canonical URLs, Open Graph/Twitter cards.
- Clean slugs, 301 redirects on slug change (`redirects` handling), pagination with `rel` canonical strategy, `noindex` on cart/checkout/account/search-with-filters combinations.
- JSON-LD: Organization, WebSite+SearchAction, Product/Offer/AggregateRating, BreadcrumbList.
- Auto-generated `sitemap.xml` (products, categories, pages) and `robots.txt`.
- Heading hierarchy (single H1), descriptive alt text, internal linking (related products, breadcrumbs).
