# 04 – Storefront Features (Customer-Facing)

All text in British English. Routes are listed in doc 10.

## Global layout
- **Announcement bar** (admin-editable): free-delivery threshold, promotions.
- **Header:** logo, search with live suggestions, account, wishlist (count), basket (count, opens mini-basket drawer).
- **Mega menu** from categories (desktop); slide-in menu (mobile). Sticky header on scroll.
- **Footer:** shop links, customer care (Delivery, Returns, FAQ, Contact), legal (Privacy, Terms, Cookies), newsletter signup, payment icons, social links.
- Cookie consent banner (doc 06). Breadcrumbs on all inner pages.

## Homepage (driven by `homepage_sections`)
Hero slider/banners → featured categories → new arrivals → best sellers → promotional banner row → "Shop by occasion" (e.g. Eid, Pohela Boishakh, Weddings) → brand story/heritage block → customer reviews → newsletter.

## Catalogue
- **Category page:** title, description, subcategory chips, product grid, pagination (or "load more").
- **Filters (server-side, URL-driven):** category, price range, availability (in stock), attributes (size, colour, fabric, author, language, material), rating, on sale. Active filter chips + clear all.
- **Sorting:** Featured, Newest, Price low→high, Price high→low, Best rated, Best selling.
- **Search:** FULLTEXT over name/description/author/ISBN/SKU; suggestions dropdown; "no results" state with suggestions; search results page reuses filters.
- **Product card:** primary image + hover second image, name, price (with strikethrough compare price and "-X%" badge), rating, quick wishlist, badges (New, Sale, Low stock), quick add for simple products.

## Product detail page
- Gallery with zoom + thumbnails (swipe on mobile).
- Name, rating summary, price (incl. VAT note), stock status, variant selectors (size/colour swatches) that update price, SKU, stock, images.
- Quantity selector, Add to basket, Add to wishlist, delivery estimate, returns summary.
- Tabs/accordions: Description, Specifications (attributes), Size guide, Delivery & Returns, Reviews.
- Related products, recently viewed (localStorage).
- Structured data (JSON-LD Product, Offer, AggregateRating, BreadcrumbList).

## Basket (cart)
- Guest and logged-in baskets; merge on login. Update quantity, remove, save for later (move to wishlist).
- Stock re-validation on every change; clear messages if price/stock changed.
- Coupon entry with clear errors. Shipping estimate by postcode. Free-delivery progress bar.

## Checkout (single page, 3 sections, guest checkout allowed)
1. Contact + delivery address (UK postcode validation, address book for logged-in users).
2. Delivery method (rates calculated from zone/weight/subtotal).
3. Payment via Stripe Payment Element (card, Apple Pay, Google Pay, others enabled in Stripe dashboard).
- Order summary sidebar with VAT line, discounts, shipping, total.
- Optional account creation after purchase. Marketing opt-in unchecked by default.
- Terms and Privacy acknowledgement; pre-contract info shown (doc 06).
- Order confirmation page + email with invoice PDF; double-submit protection and idempotency.

## Customer account
Dashboard, orders (list + detail + tracking timeline + invoice download + reorder + request return), addresses, wishlist, reviews, profile and password, email preferences, delete account / data export request.

## Reviews and ratings
Logged-in customers can review; "Verified purchase" badge when linked to an order. Moderated in admin. Sort by newest/helpful/rating. Star distribution summary.

## Auth
Register, login, logout, forgot/reset password, email verification, throttled attempts, "remember me". Optional social login later.

## Content pages
About, Contact (form saves `contact_messages` and emails admin), FAQ, Delivery, Returns, Privacy, Terms, Cookies — editable in admin.

## Other
- Newsletter signup with double opt-in.
- 404/500 pages on-brand. Maintenance mode friendly page.
- Out-of-stock: show "Notify me" (email capture) – optional v1.1.
