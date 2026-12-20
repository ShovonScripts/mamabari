# 05 – Admin Panel (Filament)

**Decision:** Use Filament. Panel path `/admin`, branded with Mamabari colours/logo, English (en-GB), dark mode supported. Custom admin is unnecessary.

## Dashboard widgets
Revenue (today/7d/30d/custom), orders count, average order value, new customers, conversion proxies, sales chart, top products, top categories, low-stock list, orders needing action (paid but unshipped, return requests, pending reviews), recent orders.

## Resources (CRUD + filters + bulk actions + exports)
| Area | Notes |
|------|-------|
| Products | Tabs: General, Pricing, Inventory, Images (drag-sort, alt text), Attributes, Variants (generator for size × colour), SEO, Related. Duplicate action. Bulk: publish/archive/price change |
| Categories | Tree reorder, image, SEO, active toggle |
| Attributes | Attributes + values, filterable flag, colour hex |
| Inventory | Stock list, movement history, manual adjustment with reason, low-stock alerts, CSV import/export |
| Orders | Filters by status/date/payment; detail with items, addresses, payments, timeline; actions: change status, add note, create shipment + tracking (email customer), cancel, refund (full/partial via Stripe), print invoice/packing slip, resend emails |
| Customers | Profile, order history, addresses, lifetime value, deactivate, GDPR export/anonymise |
| Payments/Transactions | Read-mostly list, Stripe link, refunds |
| Coupons | All coupon types, limits, date range, usage report |
| Banners & Homepage sections | Reorder, schedule, preview, image upload |
| Reviews | Approve/reject/reply, bulk moderate |
| Shipping | Zones, postcode prefixes, methods, rates, free-shipping thresholds |
| Returns & Refunds | Workflow: approve → receive → refund |
| Tax | Tax classes and rates |
| Reports | Sales by period/product/category, VAT report, coupon usage, stock valuation, customers; CSV/Excel export |
| CMS Pages | Rich-text editor for legal/info pages |
| Newsletter & Contact messages | List, export, mark handled |
| Users & Roles | Admin users, roles, permission matrix (Filament Shield) |
| Settings | Store details (name, address, VAT number, company number), emails, currency format, tax display, thresholds, order number prefix, social links, SEO defaults, maintenance mode |
| Activity log | Who changed what |

## Roles (initial)
- **Super Admin:** everything.
- **Admin:** everything except system settings/roles.
- **Manager:** products, inventory, orders, coupons, reviews, reports.
- **Support:** orders (view/update status), customers (view), returns, reviews.
Access to the panel is limited to users with at least one admin role. All resources use Policies.

## UX requirements
Global search, saved table filters, sensible default columns, empty states, helper text for non-technical staff, confirmation modals for destructive actions, success/failure toasts, notifications for new orders (database + optional email).
