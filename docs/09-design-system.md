# 09 – Branding, UI/UX and Design System

## Brand feeling
Premium, warm, trustworthy, modern UK retailer with subtle Bangladeshi heritage. Think refined boutique, not a bazaar. Generous whitespace, editorial photography, restrained ornament.

## Colour tokens (Tailwind theme; adjust only with user approval)
| Token | Hex | Usage |
|-------|-----|-------|
| `brand-green` (deep bottle green, nod to the flag) | `#0B5D3B` | Primary buttons, links, key accents |
| `brand-red` (vermilion/sindoor) | `#B92B27` | Sale badges, festive accents, errors |
| `brand-gold` (shona/turmeric gold) | `#C9932B` | Alpona lines, rating stars, highlights |
| `brand-nougat` (warm literary ochre/parchment) | `#DFC7A3` / `#F3E7D3` | Cultural bands, warm backgrounds |
| `brand-terracotta` (mati/temple clay) | `#A84A2C` | Handicraft accents, cultural dividers |
| `brand-indigo` (Jamdani neel) | `#1B365D` | Hero depth, literature/book accents |
| `ink` | `#1C1917` | Primary text |
| `stone-600` | `#575049` | Secondary text |
| `sand` | `#F6EFE2` | Page background with subtle nakshi-kantha motif |
| `paper` | `#FFFDF8` | Cards (warm handmade paper tone) |
| `line` | `#E3D5BE` | Borders/dividers |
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
