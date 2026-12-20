# 01 – Project Overview

## Vision
Mamabari (mamabari.uk) is a premium UK-focused marketplace where customers discover and buy authentic Bangladeshi products from one place. It should feel like a professional UK brand, blending Bangladeshi heritage with modern international e-commerce design.

## Target audience
- People in the UK interested in Bangladeshi culture: diaspora families, students, gift buyers, book readers.
- Shoppers on mobile (majority expected), tablet and desktop.

## Initial business model
Centrally managed single-seller store (Mamabari is the seller). Architecture must allow a later move to multi-vendor (see doc 16).

## Product categories (seed these)
| Top-level | Example subcategories |
|-----------|-----------------------|
| Books | Novels, Poetry, Short Stories, Children's Books, Educational, Non-fiction |
| Women's Clothing | Sarees, Three-Piece, Salwar Kameez, Kurtis |
| Men's Clothing | Panjabi, Traditional Outfits, Shirts |
| Jewellery & Accessories | Earrings, Bangles, Necklaces, Fashion Accessories |
| Cultural Products | Handicrafts, Traditional Gifts, Home Décor |
| Other | Extensible |

Categories must be fully manageable by admins (unlimited nesting depth supported, UI uses 2–3 levels).

## Product types and their specifics
- **Books:** author, publisher, ISBN, language (Bengali/English), format (hardback/paperback), pages, publication year. Zero-rated VAT in the UK.
- **Clothing:** size, colour, fabric, care instructions, size guide. Variants with their own SKU/stock/price.
- **Jewellery:** material, metal purity, stone, hallmark information where applicable.
- **Cultural/handicrafts:** material, dimensions, origin/region, maker story (optional).

Use a flexible **attribute system** (doc 03) rather than hard-coded columns for category-specific fields.

## Success criteria
1. Customer can browse, search, filter, add to basket, pay via Stripe and receive confirmation emails.
2. Owner can run the entire business from the admin panel with no developer help.
3. UK compliance basics are covered (doc 06).
4. Fast, responsive, SEO-friendly, secure.
5. Deployable to production (shared hosting/VPS) with documented steps.

## Out of scope for v1
Multi-vendor selling, mobile apps, multi-currency, marketplace commissions, subscriptions, loyalty points (design so they can be added later).
