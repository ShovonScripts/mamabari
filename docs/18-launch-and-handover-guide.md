# 18 – Production Launch & Owner Handover Guide

> **Note:** Legal templates (Privacy, Terms, Returns, Delivery, Cookies) are seeded in the CMS and must be reviewed by a UK solicitor/accountant before accepting live orders.

## 1. Production Deployment Guide

### Server prerequisites
- PHP **8.2+** (8.3 recommended) with extensions: `intl`, `mbstring`, `openssl`, `pdo_mysql`, `fileinfo`, `gd` (or `imagick`), `curl`, `zip`, `exif`, `bcmath`, `opcache`.
- MySQL 8.0+ or MariaDB 10.4+ (`utf8mb4_unicode_ci`).
- Node.js 20+ (only required at build time).
- HTTPS/SSL certificate (e.g. Let's Encrypt) enforcing HTTPS redirects.

### First-time deployment steps
```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
# Configure DB, APP_URL, MAIL_*, STRIPE_*, ADMIN_EMAIL, ADMIN_PASSWORD in .env
# Ensure APP_ENV=production and APP_DEBUG=false
php artisan migrate --force
php artisan db:seed --class=RolesAndPermissionsSeeder --force
php artisan db:seed --class=SettingsSeeder --force
php artisan db:seed --class=ShippingSeeder --force
php artisan db:seed --class=ContentSeeder --force
php artisan storage:link
npm ci && npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

### Queue worker (Supervisor)
Run `php artisan queue:work --sleep=3 --tries=3 --max-time=3600` under Supervisor so confirmation emails, invoice PDFs, dispatch emails, and newsletter confirmations are sent reliably.

### Scheduler (Cron)
Add to crontab:
```cron
* * * * * cd /path/to/mamabari && php artisan schedule:run >> /dev/null 2>&1
```

### Backups
Schedule nightly automated backups of:
1. MySQL database (`mysqldump mamabari | gzip > mamabari-$(date +%F).sql.gz`)
2. Uploaded media (`storage/app/public/`)
Store backups off-site and test a full restore once prior to launch.

---

## 2. Stripe Live-Mode Checklist
1. Complete Stripe UK business verification and bank payout setup.
2. Switch `.env` keys to live values:
   - `STRIPE_KEY=pk_live_...`
   - `STRIPE_SECRET=sk_live_...`
3. In Stripe Dashboard → **Developers → Webhooks**, add endpoint:
   `https://yourdomain.co.uk/webhooks/stripe`
4. Subscribe to events:
   - `payment_intent.succeeded`
   - `payment_intent.payment_failed`
   - `payment_intent.canceled`
   - `charge.refunded`
   - `charge.dispute.created`
5. Copy the signing secret into `STRIPE_WEBHOOK_SECRET=whsec_...` and run `php artisan config:cache`.
6. Enable Apple Pay / Google Pay / Cards under Payment Methods in Stripe.
7. Run one real £1 test order and refund it to confirm end-to-end webhook + invoice email delivery.

---

## 3. Transactional Email (SPF / DKIM / DMARC)
Configure a reliable SMTP/API provider (e.g. Postmark, Resend, or Amazon SES) in `.env`:
- Add the provider's **SPF** `TXT` record on your sending domain.
- Add the provider's **DKIM** `CNAME`/`TXT` records.
- Add a **DMARC** record (`_dmarc.mamabari.co.uk` → `v=DMARC1; p=quarantine; rua=mailto:dmarc@mamabari.co.uk`).
- Confirm test order confirmations land in the inbox (not spam) on Gmail, Outlook, and Apple Mail.

---

## 4. Final Pre-Launch QA Checklist
- [ ] All admin accounts have **2FA (Authenticator app)** enabled under `/admin/profile`.
- [ ] UK legal CMS pages reviewed and updated in `/admin/pages`.
- [ ] Real product photos, prices (incl. VAT), weights, SKUs, and stock quantities entered.
- [ ] VAT registration number added in settings if VAT-registered.
- [ ] `composer audit` and `npm audit --omit=dev` clean.
- [ ] Mobile (360px), tablet (768px), and desktop (1280px+) checkout tested.
- [ ] Cookie consent banner verified (reject optional / accept all / preferences).

---

## 5. Owner Handover Guide

### How to add a product
1. Sign in at **`/admin`** (with your email, password, and 2FA code).
2. Go to **Catalogue → Products → New Product**.
3. **General tab**: Enter Name (slug auto-fills), choose Primary Category, set Type (*Simple* or *Variable*), Status (*Active*), and add short/full descriptions.
4. **Pricing & Tax tab**: Enter price in **pence** (e.g. `2499` = £24.99) and pick Tax Class (*Standard 20%* for adult clothing/crafts, *Zero rated* for printed books & most tea/food).
5. **Inventory & Shipping tab**: Enter SKU, stock quantity, low-stock threshold, and weight in grams.
6. **Variants** (for *Variable* products): Save the product first, scroll to the **Variants** tab at the bottom, click **Generate variants**, pick Sizes/Colours, and set initial stock.
7. Save changes — the product appears immediately on the storefront.

### How to process & dispatch an order
1. Go to **Sales → Orders**.
2. Open paid orders (status **Paid**).
3. Click **Invoice PDF** to download/print the VAT invoice for packing.
4. Once packed, click **Dispatch** on the order row, enter the carrier (e.g. *Royal Mail Tracked 48*), tracking number, and optional tracking URL, then submit.
5. The customer automatically receives a queued dispatch email with their tracking details.

### How to process a return or refund
1. **Returns**: Go to **Returns** in `/admin`, review the customer's request, click **Approve** (optionally adding return instructions). Once the parcel arrives and is inspected, click **Mark received**.
2. **Refunds**: Go to **Sales → Orders**, click **Refund** on the paid order, enter the amount in **pence** (e.g. full total or partial amount), add a reason, and toggle **Restock items** if returning stock to shelves.
3. Stripe processes the refund automatically and the order status updates to *Partially refunded* or *Refunded*.

### Reports & GDPR
- Go to **Reports** in `/admin` to view 7-day / 30-day / 90-day / yearly sales, VAT breakdown, top products, and stock valuation, or export **VAT CSV** / **Stock CSV**.
- Go to **Users** in `/admin` to run a customer **GDPR Export** (JSON) or **Anonymise** a customer (preserves accounting order totals while removing personal details).
