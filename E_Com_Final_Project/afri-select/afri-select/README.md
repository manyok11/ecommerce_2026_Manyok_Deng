# AFRIX – e-commerce site for AFRI General Trading, Juba

PHP 8.0+ and MySQL/MariaDB (PDO). Extensions needed: pdo_mysql, curl, fileinfo, mbstring.

## Running it locally (quickest way)

1. Install PHP 8+ and MySQL (XAMPP or MAMP both work). Create an empty database, e.g. `afri_select`.
2. Import `sql/schema.sql` in phpMyAdmin, then `sql/seed_sample.sql` for demo products.
3. Copy `app/config.sample.php` to `app/config.php`. Fill in your database details, set `site_url` to `http://localhost:8000`, and set `setup_key` to any random string of 16+ characters.
4. In a terminal inside this folder run: `php -S localhost:8000 -t public`
5. Go to `http://localhost:8000/setup.php`, create the admin account, then delete `public/setup.php` and clear `setup_key` from config.
6. Sign in at `http://localhost:8000/login.php`.

For local testing, set `env` to `development` and `payment_mode` to `demo` — online payments will use a practice page, and emails/SMS are logged to Admin > Notifications instead of being sent.

## Installing on the school server

1. Upload the whole folder (e.g. to `~/public_html/ecomlabs/afri-select/`). The `public/` folder is the site root.
2. Import `sql/schema.sql` in phpMyAdmin (and optionally `sql/seed_sample.sql`).
3. Copy `app/config.sample.php` to `app/config.php`. Set `site_url` to the full URL of the `public/` folder with no trailing slash, and fill in the database credentials and `setup_key`.
4. Make the project-level `storage/` folder writable by PHP (product images and notification logs go there, outside `public/`).
5. Run `/setup.php` once to create the admin, then delete it.
6. For production: set `env` to `production` and use HTTPS. This hides errors and disables the demo payment page.

**Note:** only `public/` is meant to be opened in a browser. Keep `app/config.php` out of `public/`.

## What the site does

**Storefront:** product search, filters and sorting; product pages with image gallery (up to 8 photos), specs, warranty info, compatible accessories, and customer reviews; compare up to 4 products; cart with live stock and price checks; discount codes.

**Company pages:** About us, LG product listing, service/support info, buying guides and blog, rate-limited contact form.

**Checkout:** guest or logged-in, delivery or collection, online payment (Paystack or demo) or cash on delivery, optional SMS updates, stock locked in a database transaction, payment retry from the order page.

**Orders:** private order link, guest tracking by reference + email, timeline of events, status flow (received → confirmed → preparing → ready/out for delivery → completed or cancelled), cancelled orders restock and return discount-code uses, unpaid online orders expire after 60 minutes.

**Notifications:** receipt emailed (and texted if opted in) once payment is confirmed; updates sent for ready, dispatched, completed and cancelled; staff can resend receipts; every attempt is listed in Admin > Notifications.

**Accounts:** register, sign in, forgot/reset password (single-use hashed token, 60 min), saved addresses, order history, password change.

**Reviews:** only customers with a completed order for the product can review; one review each; moderated by staff; staff can add a public reply.

**Admin:** dashboard, orders, products (create/edit/archive, images, specs, compatibility links), review moderation, categories and brands. Admin-only: discount codes, notifications log, user and staff management, audit log.

Staff and admins must set up authenticator-based MFA at first sign-in. Customers can enable it too.

## Payments

- `payment_mode = demo`: no real money, development only.
- `payment_mode = paystack`: add your keys to `config.php`. The server initialises the payment, then verifies it with Paystack's verify endpoint (checks status, amount, currency and reference) before marking the order paid. `webhook.php` checks the `x-paystack-signature` header and re-verifies. Set the webhook URL in your Paystack dashboard.

## Email and SMS

Set drivers in `config.php` under `notify`. `log` (default) only records messages locally. Email `mail` uses PHP's `mail()` function. SMS `africastalking` posts to Africa's Talking (use `sandbox` while testing).

## Security

Prepared statements throughout; output escaped with `e()`; bcrypt password hashing with rehashing; 12-character minimum and HaveIBeenPwned breach check; mandatory staff/admin MFA; login/reset/MFA rate limiting; generic error responses; hashed single-use reset tokens; Secure/HttpOnly/SameSite session cookies; session ID regeneration and timeouts; CSRF tokens on every form; open-redirect protection; server-side role and order-ownership checks; prices and stock recalculated from the database on every order; server-side Paystack verification with idempotency; image uploads content-checked and stored outside the web root; CSP and other security headers; audit log.

For an existing install, apply `sql/migrations/20261205_security_hardening.sql` once, then run `scripts/migrate_product_images.php` once to move product images into private storage. Back up first. Do not re-run the SQL migration.

Local security tests:

```sh
php tests/security_unit.php
bash tests/security_http.sh
```

The HTTP suite defaults to `http://localhost:8081`. Set `AFRIX_BASE_URL` to change that.

## Manual test cases

1. Guest buys with cash on delivery; opens the order link; track page works with the right email and fails with the wrong one.
2. Registered customer checks out with the cart kept after sign-in; order shows up in My orders.
3. Customer A cannot open Customer B's order by editing the URL.
4. A customer cannot open `/admin/` (should get 403); staff cannot open Users, Discounts, Notifications or Audit.
5. Two browsers buy the last unit at the same time: only one succeeds.
6. Cancel an order: stock and discount-code use come back. An unpaid online order expires after 60 minutes.
7. Run the payment callback several times: the order is marked paid once and one receipt is sent.
8. SQL-injection text in search and login: no error, no extra results. `<script>` in names and notes shows as text.
9. Upload a `.php` file renamed `.jpg`: should be rejected.
10. Forgot password: link works once, then says invalid; unknown emails get the same message.
11. Review flow: only possible after a completed order; stays pending until staff publish; stars appear on the product card.
12. Discount codes: percent and fixed, minimum spend, expiry, one per customer, max uses.
13. Upload several images, change the cover, delete one: gallery and listing update correctly.
