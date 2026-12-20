# 17 – Decisions Log and Open Questions

## Decisions made (by documentation author)
| # | Decision | Reason |
|---|----------|--------|
| D1 | Filament for admin | Mature, rich features, fast to build, polished UI |
| D2 | Inertia + Vue 3 with SSR for storefront | SEO, simpler secure auth, still Vue |
| D3 | Money stored as integer pence | Avoid float errors |
| D4 | Prices stored VAT-inclusive | UK consumer convention |
| D5 | Stripe PaymentIntents + Payment Element + webhooks | Best UX, SCA-ready |
| D6 | Single-seller now, `vendors` table prepared | Smooth path to marketplace |
| D7 | UI wording "basket" and "delivery" | UK customer expectation |
| D8 | MySQL FULLTEXT search first | No extra service on XAMPP; Scout-ready |

## Open questions for the owner (agent: use defaults, but flag in final handover)
1. Is Mamabari VAT-registered? **Default:** setting `vat_registered=false` until confirmed; code supports both.
2. Legal entity details (company name/number, registered address) for footer/invoices. **Default:** placeholders in settings, flagged in admin.
3. Delivery carriers and real rates/thresholds. **Default:** Standard £3.99 (free over £50), Express £6.99, Next Day £9.99 – editable.
4. Return policy specifics (who pays return postage). **Default:** customer pays unless faulty.
5. Initial supplier/product data and photography.
6. Email sending provider (default SMTP; recommend Postmark/Resend/Mailgun).
7. International shipping later? **Default:** UK only (zones allow expansion).
8. Hosting target (shared cPanel vs VPS). **Default:** VPS-friendly (needs queue worker, cron, Node for SSR).
9. Logo, brand assets and final colour approval. **Default:** tokens in doc 09.

## Log (append new entries below)
_Format: `YYYY-MM-DD – decision – reason`_
