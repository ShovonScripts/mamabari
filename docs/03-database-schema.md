# 03 – Database Schema (MySQL)

Conventions: `id` bigint unsigned PK, `created_at/updated_at`, soft deletes where noted (SD), money columns are **unsigned integers in pence** (suffix `_pence`), FK columns indexed, charset `utf8mb4`.

## Users and access
- **users**: name, email (unique), email_verified_at, password, phone, marketing_opt_in (bool), marketing_opt_in_at, last_login_at, is_active, remember_token. (SD)
- **addresses**: user_id FK, type (shipping/billing), full_name, line_1, line_2, city, county, postcode, country_code (default `GB`), phone, is_default_shipping, is_default_billing.
- roles/permissions: tables from spatie/laravel-permission. Roles: `super_admin`, `admin`, `manager`, `support`, `customer`.

## Vendors (multi-vendor prep, see doc 16)
- **vendors**: name, slug, status, commission_rate_bps (nullable), user_id (owner, nullable). Seed one default vendor "Mamabari" (`is_platform = true`).

## Catalogue
- **categories**: parent_id (nullable self FK), name, slug (unique), description, image, sort_order, is_active, meta_title, meta_description. (SD) Index: parent_id, slug.
- **products**: vendor_id FK, category_id FK (primary), name, slug (unique), type (`simple`/`variable`), short_description, description, brand, tax_class_id FK, base_price_pence, compare_at_price_pence (nullable), sku (nullable for variable), track_inventory (bool), stock_quantity, low_stock_threshold, weight_grams, status (`draft`/`active`/`archived`), is_featured, published_at, rating_average (decimal 3,2), rating_count, meta_title, meta_description. (SD) Indexes: slug, status+published_at, category_id, FULLTEXT(name, short_description, description).
- **category_product**: pivot for secondary categories.
- **attributes**: name (e.g. Size, Colour, Author, Fabric), slug, type (`select`/`text`/`number`/`boolean`), is_filterable, is_variant_defining, sort_order.
- **attribute_values**: attribute_id, value, slug, colour_hex (nullable), sort_order.
- **attribute_product**: product_id, attribute_id, attribute_value_id (or `text_value`) for descriptive/filterable specs (author, ISBN, fabric...).
- **product_variants**: product_id, sku (unique), price_pence (nullable → falls back to product), compare_at_price_pence, stock_quantity, weight_grams, barcode, is_active, sort_order. (SD)
- **product_variant_attribute_values**: variant_id, attribute_value_id (unique pair).
- **media** (spatie): product images (collection `gallery`), category images, banners. Variant may link to a media id via `variant_media` or custom property.
- **product_relations**: product_id, related_product_id, type (`related`/`upsell`/`cross_sell`).
- **size_guides**: name, content (rich text), assigned to categories/products.

## Inventory
- **inventory_movements**: product_id, variant_id (nullable), quantity_change (signed), reason (`sale`/`restock`/`return`/`adjustment`/`reservation_release`), reference_type/reference_id, note, user_id. Stock columns are updated transactionally from here only via `InventoryService`.

## Tax
- **tax_classes**: name (`Standard 20%`, `Zero rated`, `Reduced 5%`), slug.
- **tax_rates**: tax_class_id, country_code, rate_bps (2000 = 20.00%), is_active.
  Prices stored **VAT-inclusive** (UK B2C convention) unless the `prices_include_tax` setting says otherwise. VAT is extracted for invoices.

## Cart and wishlist
- **carts**: user_id (nullable), session_token (nullable, indexed), coupon_id (nullable), expires_at.
- **cart_items**: cart_id, product_id, variant_id (nullable), quantity, unit_price_pence (display snapshot, recomputed on read). Unique (cart_id, product_id, variant_id).
- **wishlists**: user_id, product_id, variant_id (nullable); unique (user_id, product_id).
- Guest cart merges into user cart on login.

## Promotions
- **coupons**: code (unique), type (`percentage`/`fixed`/`free_shipping`), value (bps or pence), min_subtotal_pence, max_discount_pence, usage_limit, usage_limit_per_user, used_count, starts_at, expires_at, is_active, applies_to (all/categories/products), first_order_only.
- **coupon_category / coupon_product**: restriction pivots.
- **coupon_usages**: coupon_id, user_id, order_id, discount_pence.

## Shipping
- **shipping_zones**: name (e.g. UK Mainland, Northern Ireland, Scottish Highlands & Islands, Channel Islands/Isle of Man), is_active.
- **shipping_zone_postcodes**: zone_id, postcode_prefix (e.g. `IV`, `HS`, `BT`) for zone matching by outward-code prefix.
- **shipping_methods**: zone_id, name (Standard, Express, Next Day, Click & Collect), provider (`manual` default), carrier_name, estimated_min_days, estimated_max_days, is_active, sort_order.
- **shipping_rates**: method_id, type (`flat`/`weight`/`subtotal`), min_value, max_value, price_pence. Free-shipping threshold lives on method or settings (`free_shipping_threshold_pence`).

## Orders
- **orders**: number (unique, e.g. `MB-2026-000123`), user_id (nullable for guest checkout), email, status (enum), payment_status (enum), fulfilment_status, currency (`GBP`), subtotal_pence, discount_pence, shipping_pence, tax_pence (VAT included in total), total_pence, coupon_code, shipping_method_name, customer_note, placed_at, paid_at, cancelled_at, ip_address, marketing_consent. Indexes: user_id, status, placed_at, number.
- **order_items**: order_id, product_id, variant_id, vendor_id, name, variant_label, sku, image_path, quantity, unit_price_pence, discount_pence, tax_rate_bps, tax_pence, total_pence.
- **order_addresses**: order_id, type (shipping/billing), full snapshot fields.
- **order_status_histories**: order_id, from_status, to_status, note, user_id, notified_customer.
- **shipments**: order_id, carrier, tracking_number, tracking_url, shipped_at, delivered_at; **shipment_items**: shipment_id, order_item_id, quantity (supports partial shipments).
- **payments**: order_id, provider (`stripe`), provider_payment_id (PaymentIntent id, unique), method, status, amount_pence, currency, raw_payload (json), paid_at.
- **refunds**: payment_id, order_id, return_id (nullable), amount_pence, reason, provider_refund_id, status, created_by.
- **order_returns**: order_id, user_id, status (`requested`/`approved`/`rejected`/`received`/`refunded`/`closed`), reason, customer_comment, admin_note, return_label_url. **order_return_items**: return_id, order_item_id, quantity, condition.
- **invoices** (optional table or generated on demand): order_id, number, issued_at.

## Reviews
- **reviews**: product_id, user_id, order_item_id (nullable, marks verified purchase), rating (1–5), title, body, status (`pending`/`approved`/`rejected`), helpful_count. Unique (user_id, product_id). Recalculate `products.rating_*` on approval.

## Content
- **banners**: title, subtitle, cta_label, cta_url, image (media), placement (`hero`/`promo_strip`/`category`), starts_at, ends_at, sort_order, is_active.
- **homepage_sections**: type (`hero`/`featured_categories`/`product_carousel`/`banner_row`/`story`/`newsletter`), title, config (json), sort_order, is_active.
- **pages**: title, slug, content, is_published (About, Delivery, Returns, Privacy, Terms, Cookies, Contact, FAQ).
- **settings**: key (unique), value (json), group.
- **newsletter_subscribers**: email (unique), confirmed_at, unsubscribed_at.
- **contact_messages**: name, email, subject, message, status.

## System
- **activity_log** (spatie), **notifications**, **jobs**, **failed_jobs**, **cache**, **sessions**, **webhook_events** (provider, event_id unique, payload, processed_at) for Stripe idempotency.

## Rules
- Every FK has an explicit `onDelete` decision (`restrict` for order history, `cascade` for pure children like cart_items).
- Seeders: roles/permissions, tax classes/rates, categories, attributes, shipping zones/methods, settings, pages, demo products with real-sounding Bangladeshi titles, banners, an admin user (credentials from `.env`, never hard-coded in production).
- Factories for every model used in tests.
