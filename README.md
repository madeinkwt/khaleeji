# Khaleeji (خليجي) – water delivery

Laravel 12 app for Khaleeji: a bilingual (Arabic RTL / English) mobile-first customer web app,
an admin panel at `/admin` (Filament 4), and the backend the Flutter app will use later.

## Features
- Login with Kuwaiti mobile + OTP sent by WhatsApp or SMS (demo code `1234` while `OTP_PROVIDER=demo`, the default)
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

## Enable Kapso sandbox OTP

The demo phase can send real WhatsApp login codes through [Kapso](https://kapso.ai)'s free sandbox number. It needs no Meta verification. The sandbox sends plain text only (no templates) and only to phones that have activated a session.

1. Create a Kapso account and create a project.
2. In the project, open WhatsApp → Sandbox, add each tester's phone, and send the activation code from that phone on WhatsApp.
3. Copy the project API key (Integrations → API keys) and the sandbox phone number ID into `.env` as `KAPSO_API_KEY` and `KAPSO_PHONE_NUMBER_ID`. `KAPSO_BASE_URL` is optional and defaults to `https://api.kapso.ai/meta/whatsapp`.
4. Set `OTP_PROVIDER=kapso`.
5. Clear the config cache: `php artisan config:clear`.

`OTP_PROVIDER=demo` stays the default, so the code remains `1234` and nothing calls Kapso until those env vars are set. `GET /api/v1/config` reports the active mode in `otp_provider` and `otp_demo`. A number without an active sandbox session gets a message, in Arabic or English, telling the customer to activate it.

## Still to connect
- WhatsApp Cloud API (when the brand has its own number): in Meta Business Manager add a WhatsApp Business number and create an
  **Authentication** template with a copy-code button, named `khaleeji_login`, in Arabic and English.
  Then set `WHATSAPP_TOKEN` (a permanent system-user token), `WHATSAPP_PHONE_NUMBER_ID` and `OTP_PROVIDER=meta`.
  Leaving `OTP_PROVIDER` unset and setting `OTP_DEMO=false` selects meta as well.
  `OTP_CHANNELS` picks the login options shown (`whatsapp,sms`, first is the default).
- SMS provider for OTP (`App\Services\SmsSender`); until then remove `sms` from `OTP_CHANNELS` once demo mode is off
- Moving to another domain: set `APP_URL` in `.env`, and see `mobile/README.md` for the apps
- Payment gateway (MyFatoorah / Tap / KNET direct) in `App\Services\Payments::start`, then set `PAYMENT_GATEWAY`
- Real product photos, prices, mosques and delivery fees from the admin panel
