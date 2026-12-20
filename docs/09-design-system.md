# 09 – Branding, UI/UX and Design System

## Brand feeling
Premium, warm, trustworthy, modern UK retailer with subtle Bangladeshi heritage. Think refined boutique, not a bazaar. Generous whitespace, editorial photography, restrained ornament.

## Colour tokens (Tailwind theme; adjust only with user approval)
| Token | Hex | Usage |
|-------|-----|-------|
| `brand-green` (deep bottle green, nod to the flag) | `#0B5D3B` | Primary buttons, links, key accents |
| `brand-red` (vermilion/sindoor) | `#C8362B` | Sale badges, small accents, errors in moderation |
| `brand-gold` (muted ochre/gold) | `#B8893B` | Highlights, rating stars, premium touches |
| `ink` | `#1C1B1A` | Primary text |
| `stone-600` | `#5E5A55` | Secondary text |
| `sand` | `#F7F3EC` | Page/alt section background |
| `paper` | `#FFFFFF` | Cards |
| `line` | `#E7E1D7` | Borders/dividers |
Ensure text contrast ≥ 4.5:1. Success/warning/error semantic colours defined separately.

## Typography
- Headings: elegant serif (e.g. **Playfair Display** or **Cormorant Garamond**).
- Body/UI: clean sans (e.g. **Inter**).
- Bengali text (e.g. book titles in Bangla script): **Noto Serif Bengali / Noto Sans Bengali** fallback so Bengali glyphs render correctly everywhere. Self-host fonts (performance and GDPR – avoid Google Fonts CDN calls).
- Scale: 14/16/18/20/24/32/40/56; line-height 1.5 body, 1.2 headings.

## Layout and components
- Container max width 1280px; 12-col grid; 8px spacing scale; radius 8–12px; soft shadows.
- Reusable Vue components in `Components/ui`: Button (primary/secondary/ghost/destructive, loading state), Input, Select, Checkbox/Radio, Textarea, Modal, Drawer, Dropdown, Tabs, Accordion, Badge, Rating, QuantityStepper, Toast, Breadcrumbs, Pagination, Skeleton, EmptyState, PriceTag, ProductCard, Swatch, Gallery, FilterSidebar, SortSelect.
- Subtle Bangladeshi motifs: nakshi kantha / alpona-inspired line patterns as faint section dividers or footer backdrop (SVG, low opacity), hero imagery featuring textiles. Never clutter product listing areas.

## UX rules
- Mobile first; sticky "Add to basket" bar on mobile PDP; bottom-friendly tap targets ≥ 44px.
- Fast perceived performance: skeletons, optimistic UI for wishlist/basket, lazy-loaded images with fixed aspect ratios (no layout shift).
- Forms: inline validation, preserve input on error, clear microcopy, autocomplete attributes (`postal-code`, `address-line1`...).
- Feedback for every action (toast/inline). No dead ends: empty states have a CTA.
- Motion: 150–250ms ease, respect `prefers-reduced-motion`.
- Accessibility: semantic HTML, visible focus rings, alt text, aria labels for icon buttons, keyboard-operable menus/modals.

## UK wording
Use "basket" (not "cart") in UI text, "delivery" (not "shipping") for customer-facing copy, "postcode", "County" (optional), "Add to basket", "Checkout", "Order summary", "Returns". Dates DD/MM/YYYY or "20 Dec 2026". Prices "£12.99". Spelling: colour, jewellery, catalogue, organise, favourite, cancelled.

## Imagery
Photography guidance for the owner: white/sand background for packshots, 4:5 portrait ratio for clothing, 2:3 for books, min 1600px long edge; system generates WebP + responsive sizes and keeps originals.
