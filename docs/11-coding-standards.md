# 11 – Coding Standards

## PHP / Laravel
- PSR-12 via **Laravel Pint** (`./vendor/bin/pint`). `declare(strict_types=1);` in new files.
- Static analysis: **Larastan level 6+**.
- Naming: Models singular PascalCase; tables plural snake_case; migrations descriptive; Actions named by verb (`PlaceOrder`, `ApplyCouponToCart`); Services by domain (`PricingService`); Enums backed (`string`).
- Controllers: max ~7 methods, single responsibility, return Inertia/redirect/JSON. No business logic.
- Validation only in Form Requests; authorisation in Policies/Gates (`authorize()`).
- Use DB transactions around multi-step writes (order placement, stock changes, refunds).
- Eager load relations; use `withCount`, `select` only needed columns; add indexes with queries in mind.
- Queue anything slow (emails, PDFs, image conversions, webhooks' heavy work).
- Config via `config/*.php` → `env()` only inside config files.
- Use `Money` helper/value object; no floats for money.
- Exceptions: domain exceptions (`InsufficientStockException`) rendered as friendly messages; log unexpected ones.
- Comments explain *why*, not *what*. PHPDoc only where types can't express intent.

## Vue / TypeScript
- Vue 3 `<script setup lang="ts">`, Composition API, one component per file, PascalCase names.
- Props typed, emits typed. Prefer composables (`useCart`, `useWishlist`, `useFormatPrice`) for shared logic.
- No business rules or price calculations in the client; display server values.
- Use Inertia `useForm` for forms; show validation errors under fields.
- Keep components small (< ~200 lines); extract when reused twice.
- Tailwind utility classes with design tokens from doc 09; avoid arbitrary values unless necessary.
- Lint/format: ESLint + Prettier (`npm run lint`, `npm run format`). Type check with `vue-tsc`.
- Images: `<img>` with width/height, `loading="lazy"`, `srcset` from media conversions.

## Git
- Branches: `main` (stable), `develop`, `feature/*`.
- Conventional Commits. Small, focused commits. PR/merge only when gates (doc 13) pass.
- `.gitignore` includes `.env`, `vendor`, `node_modules`, `storage` contents, `public/build`.

## Database
- Migrations are forward-only in shared environments; never edit a migration after it has been deployed, add a new one.
- Seeders idempotent where possible (`updateOrCreate`).
