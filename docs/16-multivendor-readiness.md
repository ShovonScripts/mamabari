# 16 – Multi-Vendor Readiness (Design Now, Build Later)

v1 is a single-seller store, but the foundations must make multi-vendor an extension, not a rewrite.

## What to do now (cheap, high leverage)
1. `vendors` table exists; one platform vendor "Mamabari" seeded; `products.vendor_id` and `order_items.vendor_id` are NOT NULL FKs pointing to it.
2. Product/Order queries go through scopes (`forVendor($vendor)`) and policies that already check vendor ownership (platform admins bypass).
3. Orders have `order_items.vendor_id`, so future per-vendor fulfilment (`vendor_orders` / split shipments) can be derived. Keep `shipments` linked to order items.
4. Payments abstraction (`PaymentGateway`) is ready for Stripe Connect (destination charges/transfers) later.
5. Commission fields exist (`vendors.commission_rate_bps`), unused in v1.
6. Media, reviews and settings are not vendor-hardcoded; shipping profiles can later be scoped by `vendor_id` (add nullable column when needed).
7. Roles: reserve `vendor_owner`, `vendor_staff`. Filament panel IDs: `admin` now; a second `vendor` panel can be added later using the same models with tenant scoping.
8. Keep business logic in Actions/Services so a vendor panel can reuse them.

## Future feature map (not in v1)
Vendor registration & approval, vendor dashboard (products, orders, payouts), commission rules (global/category/vendor), payout ledger (`vendor_payouts`, `vendor_transactions`), vendor storefront pages, vendor-specific shipping and returns, advanced analytics, multi-gateway support.

## Anti-patterns to avoid
- Assuming one seller in pricing, emails, invoices (invoice "sold by" should read from the vendor/platform record).
- Hard-coding the store address in places other than settings/vendor record.
- Global unique constraints that should be per vendor later (SKU stays globally unique in v1; document if this changes).
