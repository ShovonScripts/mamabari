# 15 – Local Setup (XAMPP, Windows/macOS/Linux)

## Prerequisites
- XAMPP with **PHP 8.3+** (Apache + MySQL/MariaDB). Enable PHP extensions in `php.ini`: `intl`, `mbstring`, `openssl`, `pdo_mysql`, `fileinfo`, `gd` (or `imagick`), `curl`, `zip`, `exif`, `bcmath`.
- Composer 2.x, Node.js LTS (20+), Git.
- Optional: Stripe CLI, Mailpit.

## Database
1. Start MySQL in XAMPP. Open phpMyAdmin → create databases `mamabari` and `mamabari_test` with collation `utf8mb4_unicode_ci`.
2. `.env`:
```
APP_NAME=Mamabari
APP_ENV=local
APP_URL=http://localhost:8000
APP_LOCALE=en_GB
APP_TIMEZONE=Europe/London

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=mamabari
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database
MAIL_MAILER=log        # or smtp to Mailpit 127.0.0.1:1025
FILESYSTEM_DISK=public
```
3. Create `.env.testing` pointing at `mamabari_test`.

## Install and run
```
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install
npm run dev                  # Vite
php artisan serve            # http://localhost:8000  (or use Apache vhost mamabari.test)
php artisan queue:work       # separate terminal
php artisan schedule:work    # separate terminal (scheduler)
```
Optional Apache virtual host: point `DocumentRoot` to `<project>/public`, add `mamabari.test` to hosts file.

## Admin access
Seeder creates a Super Admin using `ADMIN_EMAIL` / `ADMIN_PASSWORD` from `.env` (set before seeding). Panel: `/admin`.

## Handy commands
```
php artisan migrate:fresh --seed
php artisan test
./vendor/bin/pint && ./vendor/bin/phpstan analyse
npm run build
stripe listen --forward-to http://localhost:8000/webhooks/stripe
```

## Common XAMPP gotchas
- Increase `upload_max_filesize` and `post_max_size` (e.g. 20M) and `memory_limit` (512M) for image uploads.
- If MySQL index key too long errors appear, use `utf8mb4` and keep indexed strings ≤ 191 chars or set `Schema::defaultStringLength(191)` only if needed.
- Windows paths: avoid spaces in project folder path.
