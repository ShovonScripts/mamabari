# AGENTS.md – Rules for the AI Coding Agent

## Mission
Build **Mamabari**, a production-ready UK e-commerce platform. Not a demo. Every button, form, filter and dashboard widget must work end to end.

## Non-negotiable rules
1. **Database is MySQL (MariaDB via XAMPP). Never SQLite**, not even for tests of the main app (use a separate MySQL test database `mamabari_test`).
2. **Everything is in British English** (colour, catalogue, postcode, basket/cart wording as per doc 09). Storefront, emails, admin, validation messages, seeders.
3. **Currency is GBP (£).** Store money as **integers in pence**. Never use floats for money.
4. Use Laravel migrations, Eloquent, seeders, factories, foreign keys and indexes. No raw schema edits in phpMyAdmin.
5. **No placeholder functionality.** No dead buttons, no "coming soon" in shipped features, no lorem ipsum in seeded demo data (use realistic Bangladeshi product data).
6. Everything must run on local XAMPP (PHP + MySQL) plus Node for Vite. No Docker requirement.
7. Never commit secrets. Use `.env`; keep `.env.example` current.
8. Do not install packages that are unmaintained. Prefer well-known packages listed in doc 02.
9. Respect UK law requirements in doc 06 (VAT display, cancellation rights, cookie consent, privacy).
10. Keep multi-vendor readiness (doc 16) in mind in every schema and service decision, but do not build vendor features yet.

## Workflow
1. Pick the next unchecked item in `docs/14-roadmap.md`.
2. Read the relevant docs for that item.
3. Implement migration → model → service/action → controller/Filament resource → Vue UI → tests.
4. Run the quality gates (doc 13). Fix failures.
5. Tick the checklist item in doc 14 and add a short note if a decision was made (doc 17).
6. Commit with a clear message (Conventional Commits, e.g. `feat(cart): add coupon validation`).

## Definition of Done (per feature)
- [ ] Works in browser at 360px, 768px and 1280px+ widths
- [ ] Server-side validation + friendly error messages
- [ ] Authorisation checked (policies/permissions)
- [ ] Feature/unit tests added and passing
- [ ] No N+1 queries (verify with Laravel Debugbar / `preventLazyLoading`)
- [ ] Empty, loading and error states handled in UI
- [ ] Accessibility basics (labels, focus, contrast, keyboard)
- [ ] Docs updated if behaviour changed

## Things to avoid
- Fat controllers. Put business logic in Actions/Services.
- Business logic in Vue components. Vue renders; Laravel decides.
- Trusting client-sent prices, totals, stock or discounts. Always recompute on the server.
- Hard-coding VAT rates, shipping prices, free-shipping thresholds or store info. They live in DB/settings.
- Deleting data that orders depend on (use soft deletes and order snapshots).
