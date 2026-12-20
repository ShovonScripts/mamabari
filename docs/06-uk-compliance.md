# 06 – UK Compliance Requirements

> This is an engineering checklist, **not legal advice**. The business owner should confirm final wording and obligations with an accountant/solicitor before launch.

## VAT
- Prices shown to consumers **include VAT**. Show "Inc. VAT" near prices where relevant.
- Tax classes: Standard 20%, Reduced 5%, Zero-rated 0%. Typical: **books = zero-rated**, adult clothing/jewellery/gifts = standard, children's clothing = zero-rated (check sizing rules with accountant). Admin can change per product.
- Store VAT per order line (`tax_rate_bps`, `tax_pence`) and show VAT breakdown on invoices.
- Invoice shows: business name, address, VAT number (if registered), invoice number, date, items, VAT amounts.
- VAT registration is only required above the government threshold; if not VAT registered, `settings.vat_registered=false` hides VAT lines and VAT number.

## Consumer rights (Consumer Contracts Regulations 2013 / Consumer Rights Act 2015)
- Before payment show: total price including delivery, delivery options/timescales, identity and address of the seller, cancellation rights.
- **14-day cancellation** from delivery, then 14 days to return goods. Show on product page, checkout and in Returns page. Exceptions (e.g. personalised/made-to-measure items) must be flagged per product (`is_returnable` flag).
- Checkout button must clearly indicate payment obligation ("Pay £xx.xx" or "Place order and pay").
- Send order confirmation on a durable medium (email) including terms summary and returns info.
- Refund within 14 days of receiving returned goods (or proof of return). Refund original delivery cost (standard) where legally required.

## UK GDPR / Data Protection Act 2018 / PECR
- Privacy Policy page; collect only needed data; state lawful basis.
- **Marketing emails require explicit opt-in** (unchecked box). Easy unsubscribe link in every marketing email.
- **Cookie consent** banner: only strictly-necessary cookies before consent; analytics/marketing scripts load only after opt-in; allow changing preference later.
- Data subject rights: account page provides data export and account deletion request; admin can anonymise a customer while preserving required accounting records (orders kept for 6 years).
- Never store card data. Stripe handles PCI scope (SAQ A).
- Use HTTPS only in production; HSTS.
- Record consent timestamps (`marketing_opt_in_at`).

## Other UK e-commerce requirements
- Footer/legal page lists: trading name, registered company details (if a company), registered office, contact email, VAT number.
- Terms & Conditions, Delivery policy, Returns policy, Privacy, Cookies pages (seed with editable templates flagged "review before launch").
- Product information accuracy: country of origin where relevant, materials, care labels for textiles.
- **Jewellery:** precious metal items must comply with UK hallmarking rules (state metal/purity; hallmark requirement applies above weight thresholds). Provide fields and admin warnings; do not claim "gold/silver" for plated items.
- **Product safety:** children's products and any electrical items must meet UK safety requirements; admin field for safety warnings.
- **Price Indications:** "Was/Now" prices (`compare_at_price`) must be genuine previous prices; admin helper text warns about misleading pricing.
- Accessibility: aim for WCAG 2.1 AA.
- Online reviews: do not publish fake reviews; mark verified purchases; moderate rather than cherry-pick.
- Delivery: if promised delivery time is missed, customers have rights; keep estimates honest.

## Address and phone handling
- Country default GB. UK postcode validation regex (case-insensitive, normalise to uppercase with a single space):
  `^(GIR ?0AA|[A-PR-UWYZ]([0-9]{1,2}|([A-HK-Y][0-9]([0-9ABEHMNPRV-Y])?)|[0-9][A-HJKPS-UW]) ?[0-9][ABD-HJLNP-UW-Z]{2})$`
- UK phone validation lenient (E.164-compatible); do not block valid international numbers.
- Optional postcode lookup (Postcoder/getAddress) can be added later behind an interface.
