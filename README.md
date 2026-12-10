# Khaleeji (خليجي) – water delivery

Laravel 12 app for Khaleeji: a bilingual (Arabic RTL / English) mobile-first customer web app,
an admin panel at `/admin` (Filament 4), and the backend the Flutter app will use later.

## Features
- Login with Kuwaiti mobile + OTP sent by WhatsApp or SMS (demo code `1234` while `OTP_DEMO=true`)
- Shop with categories and Abraaj-style product cards, cart, checkout
- Deliver to home (saved addresses by area/block/street) or to a mosque (area filter, request a new mosque)
- Wallet (top-up via KNET / card / Apple Pay, non-refundable), loyalty points (10 pts per KWD, 200 pts = KWD 1)
- Yearly / monthly packages with auto-renew from the wallet (`php artisan subscriptions:renew`, daily)
- E-coupon books, paper coupon codes, order deliveries with coupons
- Admin: orders (status flow), products, categories, packages, coupon books, paper coupons, mosques,
  mosque requests, areas and delivery fees, banners, FAQ, customers (wallet / points adjustments)

## Deploy (cPanel Git Version Control)
`vendor/` is committed (built with `composer install --no-dev`, PHP 8.2+), so the server needs no Composer.
1. cPanel → Git Version Control → Create → clone this repo into the subdomain's folder.
2. Manage → Pull or Deploy → **Deploy HEAD Commit**. `.cpanel.yml` runs `deploy/cpanel-deploy.sh`:
   creates `.env` from `deploy/env.production` on first run, SQLite DB, migrations, seed, caches.
   Log: `storage/logs/deploy.log`.
3. First deploy writes the admin login to `storage/admin-password.txt`. Read it in File Manager, then delete it.
4. Optional cron (every minute): `php /path/to/app/artisan schedule:run` for subscription renewals.

The root `.htaccess` sends every request into `public/`, so nothing else is reachable from the web.

## Local
`composer install && cp .env.example .env && php artisan key:generate && touch database/database.sqlite && php artisan migrate --seed && php artisan serve`

## Still to connect
- WhatsApp login codes: in Meta Business Manager add a WhatsApp Business number and create an
  **Authentication** template with a copy-code button, named `khaleeji_login`, in Arabic and English.
  Then set `WHATSAPP_TOKEN` (a permanent system-user token), `WHATSAPP_PHONE_NUMBER_ID` and `OTP_DEMO=false`.
  `OTP_CHANNELS` picks the login options shown (`whatsapp,sms`, first is the default).
- SMS provider for OTP (`App\Services\SmsSender`); until then remove `sms` from `OTP_CHANNELS` once demo mode is off
- Moving to another domain: set `APP_URL` in `.env`, and see `mobile/README.md` for the apps
- Payment gateway (MyFatoorah / Tap / KNET direct) in `App\Services\Payments::start`, then set `PAYMENT_GATEWAY`
- Real product photos, prices, mosques and delivery fees from the admin panel
