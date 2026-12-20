# Mamabari (mamabari.uk) – Project Documentation Index

Premium UK-focused e-commerce marketplace for Bangladeshi books, clothing, jewellery, handicrafts and cultural products.

**Stack:** Laravel + Vue 3 (Inertia) + MySQL · Admin: Filament · Local env: XAMPP · Currency: GBP (£) · Language: British English only.

## For the AI agent: how to use these docs

1. Read `AGENTS.md` first. It contains the non-negotiable rules.
2. Read the docs below in order. Do not start coding before finishing at least docs 01–03 and 14.
3. Work strictly phase by phase following `docs/14-roadmap.md`. Tick checklist items as they are completed.
4. If a doc and the code disagree, the doc wins unless the user approves a change. Then update the doc in the same change.
5. If something is ambiguous, make the most reasonable decision, record it in `docs/17-decisions-log.md`, and continue. Only stop to ask when the choice is expensive to reverse.

## Document map

| # | File | Purpose |
|---|------|---------|
| – | `AGENTS.md` | Rules, workflow and Definition of Done for the agent |
| 01 | `docs/01-project-overview.md` | Business concept, goals, scope |
| 02 | `docs/02-architecture-and-stack.md` | Stack decisions, folder structure, packages |
| 03 | `docs/03-database-schema.md` | Full MySQL schema, relationships, indexes |
| 04 | `docs/04-storefront-features.md` | Customer-facing features and behaviour |
| 05 | `docs/05-admin-panel.md` | Filament admin resources, dashboard, roles |
| 06 | `docs/06-uk-compliance.md` | VAT, consumer law, UK GDPR, cookies |
| 07 | `docs/07-payments-stripe.md` | Stripe integration and provider abstraction |
| 08 | `docs/08-shipping-orders-returns.md` | Shipping, order lifecycle, returns, refunds |
| 09 | `docs/09-design-system.md` | Branding, UI/UX, components |
| 10 | `docs/10-api-and-routes.md` | Routes, API conventions, endpoints |
| 11 | `docs/11-coding-standards.md` | Code style and conventions |
| 12 | `docs/12-security-performance-seo.md` | Security, performance, SEO |
| 13 | `docs/13-testing-quality.md` | Testing strategy and quality gates |
| 14 | `docs/14-roadmap.md` | Phased task checklist (source of truth for progress) |
| 15 | `docs/15-local-setup-xampp.md` | XAMPP setup and commands |
| 16 | `docs/16-multivendor-readiness.md` | Preparing for future multi-vendor |
| 17 | `docs/17-decisions-log.md` | Decisions made and open questions |

## Local setup (XAMPP)

See [docs/15-local-setup-xampp.md](docs/15-local-setup-xampp.md) for full details. Quick start:

1. Create MySQL databases `mamabari` and `mamabari_test` (`utf8mb4_unicode_ci`).
2. `composer install`
3. `cp .env.example .env && php artisan key:generate` (set `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env` before seeding).
4. `php artisan migrate --seed && php artisan storage:link`
5. `npm install && npm run build` (or `npm run dev` alongside `php artisan serve`).
6. Admin panel: `/admin` (supports TOTP 2FA from your profile).
