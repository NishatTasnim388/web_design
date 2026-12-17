# Deployment Guide (Day 56)

This project is **one Laravel app** (Blade pages): there is no separate API and no React build, so there is **one** thing to deploy, and no CORS setting is needed
(the pages and the server are on the same address).

The deployment itself needs a hosting account, which only the owner can create. This guide and `.env.production.example` make it a short checklist.

## 1. What the server needs
PHP 8.2+ (extensions: mbstring, openssl, pdo_mysql, fileinfo, curl, ctype, xml), MySQL 8 or MariaDB 10.4+, Composer, and Node (only to build the CSS; it can also be built on your computer and uploaded).
The web server must point to the **`public/`** folder.

## 2. Steps
1. Upload the project (git clone or zip). Do not upload `.env`, `node_modules`, or `vendor` from your computer.
2. `composer install --no-dev --optimize-autoloader`
3. `copy .env.production.example .env`, fill in the values (see section 3), then `php artisan key:generate --force`.
4. Create an empty MySQL database and its user; put them in `.env`.
5. `php artisan migrate --force` (creates the tables). Demo data is optional: `php artisan db:seed` (change the demo passwords first, section 4).
6. `npm ci && npm run build` (makes `public/build`), or upload the `public/build` folder built locally.
7. `php artisan storage:link` is not needed (private files are served by the app); make sure `storage/` and `bootstrap/cache/` are writable by the web server.
8. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
9. Make sure `public/portfolio-uploads/` exists and is writable (admin portfolio pictures are saved there).

## 3. Production variables (`.env.production.example`)
| Variable | Value | Why |
|----------|-------|-----|
| APP_ENV, APP_DEBUG | production, false | debug pages show secrets |
| APP_URL | https://your-domain | used for the payment return addresses |
| DB_* | the hosting database | |
| SESSION_SECURE_COOKIE, SESSION_ENCRYPT | true, true | HTTPS only cookie, encrypted sessions |
| BKASH_BASE_URL | https://tokenized.sandbox.bka.sh/v2 | stays the sandbox address: no real money |
| BKASH_USERNAME, BKASH_PASSWORD, BKASH_APP_KEY, BKASH_APP_SECRET | sandbox keys from bKash | test payments |
| BKASH_CALLBACK_URL | empty | then `APP_URL/api/payment/bkash/callback` is used |

## 4. Sandbox payments on the server
bKash sends the customer's browser back to `https://your-domain/api/payment/bkash/callback/{transactionId}`; our server then calls bKash to take and confirm the payment.
The hosting must allow outgoing HTTPS calls to `tokenized.sandbox.bka.sh`. Pay with the sandbox test wallet number, OTP and PIN.
The bKash login token is kept in the cache for 50 minutes (bKash allows only two logins per hour), so `CACHE_STORE` must not be `array`. After changing the keys run `php artisan cache:clear`.
Change `SEED_ADMIN_PASSWORD` (or create the admin by hand) before seeding, because the demo passwords are public in the README.

## 5. Check after deploying (run on the deployed site)
| # | Check | Expected |
|---|-------|----------|
| 1 | Open `/` and `/portfolio` | pages load, no debug page |
| 2 | Open `/.env` and `/storage/logs/laravel.log` | 404 |
| 3 | Open a wrong address | the friendly 404 page |
| 4 | Log in as admin, customer, team | each lands on its own dashboard |
| 5 | Run the manual flow of `docs/manual_test_and_bug_report.md` | all pass |
| 6 | Pay the 30% with the bKash sandbox wallet | order becomes Advance Paid, banner "Payment successful" |
| 7 | Response headers | `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy` present |
| 8 | Cookie flags (browser tools) | `Secure` and `HttpOnly` |

`php artisan test` should be run on the computer, **not** on the live database (it uses its own in-memory database, but never run tests with the production `.env` loaded).
Before deploying, on your computer: `php artisan test` must be green and `php artisan view:cache` must finish without an error (then `php artisan view:clear`).

## 6. Update later
`git pull`, `composer install --no-dev`, `php artisan migrate --force`, `npm run build`, then the three `:cache` commands again.
