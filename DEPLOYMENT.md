# VeloCab V1.0 — Client Deployment Guide

Concise deployment guide for shared hosting / cPanel environments (Apache, PHP 7.3+ / 8.x, MySQL 8.0+ / MariaDB 10.11.20+).

---

## Fresh Client Installation (Step-by-Step)

1. **Upload the project files** to your document root (e.g. `/home/YOUR_CPANEL_USER/public_html/` or a subfolder like `/cab`). Preserve all `.htaccess` files in root, `app/`, `app/storage/`, `bin/`, `config/`, and `database/`.
2. **Create the client database** and database user in cPanel (**MySQL Databases**), granting full privileges to that user on the new database.
3. **Import `database/cab.sql`** into the empty client database (via phpMyAdmin or CLI).
   - Expected schema: **60 tables**, **22 notification events**, **130 message templates**, and **0 demo bookings/customers/payments/invoices**.
   - **Important:** For a fresh installation, import **only** `database/cab.sql`. Do **not** run historical incremental migration files (`b1_*.sql`–`e4_*.sql`) on top of `cab.sql`.
4. **Copy `config/database.local.example.php` to `config/database.local.php`**.
5. **Configure database credentials** (`host`, `port`, `name`, `user`, `password`, `charset`).
6. **Generate a unique installation-specific `app_secret_key`** (never reuse the database password or share across clients):
   ```bash
   php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
   ```
   Paste the 64-character hex string into `'app_secret_key'` in `config/database.local.php`.
7. **Configure `app_base_url`** to the production HTTPS URL with no trailing slash (e.g. `'https://bookings.example.com'` or `'https://example.com/cab'`).
8. **Configure `company_timezone`** (e.g. `'Asia/Kolkata'`) and **`customer_calling_code`** (e.g. `'+91'`).
9. **Keep `'demo_installation' => false`** for all normal client installations.
10. **Complete owner administrator setup** using either:
    - CLI (recommended): `php bin/create-owner.php`
    - Or temporarily set `'setup_enabled' => true` and a strong `'setup_key'` in `config/database.local.php`, visit `/admin/setup.php` over HTTPS, create the owner account, then immediately set `'setup_enabled' => false` and clear `'setup_key'`.
11. **Configure business masters in Admin:** company branding/profile, cities/locations, service areas, fare rules/pricing, vehicle categories, fleet, and drivers.
12. **Configure payment & tax settings:** UPI QR, bank details, enabled payment methods, GST/tax rules, and invoice prefix/terms.
13. **Configure SMTP and WhatsApp** (where required) under **Admin → Notifications → Email Configuration / WhatsApp Configuration**. Credentials are encrypted using `app_secret_key` and masked in the UI.
14. **Test actual provider delivery** using authorized client credentials from the Email / WhatsApp configuration pages.
15. **Configure cron jobs** using [CRON_SETUP.md](CRON_SETUP.md) (recommended: `bin/process-notifications.php` every 2 minutes).
16. **Complete deployment smoke checks:**
    - Verify HTTPS redirects and admin login work.
    - Verify direct HTTP access to `/config/database.local.php`, `/database/cab.sql`, `/bin/process-notifications.php`, and `/app/storage/` returns `403 Forbidden`.
    - Submit one test booking (or check clean empty states), verify booking confirmation PDF download and tracking page behavior.
    - Verify **Admin → Notifications → Notification Overview** records events properly.

---

## Dedicated Demo Installation

1. Create a **separate database** dedicated strictly to the demo environment.
2. Import `database/cab.sql`, then optionally import `database/demo_data.sql` for sample customers/bookings.
3. In `config/database.local.php`, set:
   ```php
   'demo_installation' => true,
   ```
4. External SMTP and WhatsApp delivery (including test sends, manual resend, and CLI worker runs) is **permanently blocked** on demo installations regardless of the visible Demo Mode toggle in the admin panel.

---

## Incremental Upgrade (Existing Installations Only)

Do **not** re-import `database/cab.sql` on an existing installation with live data. Instead, back up the database first and manually apply only the incremental migration files not yet executed on that database, in order:

- `database/e4_2_secure_tracking_billing.sql` (adds direct tracking & auto-invoice columns to `bookings`)
- `database/e4_3_notification_delivery.sql` (updates `notification_queue` and `notification_attempts` statuses and columns)

See `database/README.md` for full historical migration details.

---

## Configuration Reference (`config/database.local.example.php`)

| Option | Purpose | Safe Default |
|---|---|---|
| `host`, `port`, `name`, `user`, `password`, `charset` | Database connection | placeholders / `3306` / `utf8mb4` |
| `company_timezone` | Business timezone for schedules, cutoffs & invoices | `'Asia/Kolkata'` |
| `customer_calling_code` | Default phone calling code | `'+91'` |
| `booking_require_permit` | Enforce permit flag on applicable bookings | `false` |
| `allow_local_http` | Allow HTTP admin login on localhost only (keep `false` in production) | `false` |
| `setup_enabled`, `setup_key` | One-time web owner setup guard (disable after setup) | `false` / `''` |
| `demo_installation` | Locks Demo Mode & hard-blocks all external SMTP/WhatsApp delivery | `false` |
| `app_secret_key` | AES-256-GCM key for encrypting SMTP/WhatsApp secrets & queued tracking tokens | `''` (must generate unique key) |
| `app_base_url` | Public HTTPS base URL used by CLI worker when building links | `''` |

---

## Backup & Key Management

Back up all of the following on a regular schedule:
1. **MySQL/MariaDB database dump** (`mysqldump`).
2. **`app/storage/`** (private uploaded payment proofs, refund evidence, CMS/media files).
3. **`config/database.local.php`**, specifically **`app_secret_key`**. Without the exact `app_secret_key`, encrypted SMTP and WhatsApp credentials stored in the database cannot be decrypted after a restore.

Never commit `config/database.local.php` or private backups to source control.

---

## Repository File Classification

| Category | Paths | Notes |
|---|---|---|
| **Production runtime** | `*.php`, `admin/`, `app/`, `assets/`, `config/site.php`, `config/database.php`, `includes/`, `bin/create-owner.php`, `bin/process-notifications.php`, `database/cab.sql` | Deploy all to production; keep `.htaccess` protections intact. |
| **Optional demo data** | `database/demo_data.sql` | Import only on a separate dedicated demo database with `'demo_installation' => true`. Never import into a live client database. |
| **Historical migrations** | `database/b1_*.sql`–`database/e4_*.sql`, `database/booking_*.sql`, `database/cms_media_files.sql`, `database/notification_management.sql`, `database/staff_account_fields.sql` | Reference only for upgrading older deployments; do **not** run on top of a fresh `database/cab.sql` import. |
| **Development verification tools & docs** | `bin/check-*.php`, `bin/corporate-*.php`, `bin/verify-*.php`, `bin/migrate-cms-media.php`, `PHASE-*.md`, `database/corporate-billing-verification.md` | Not required for runtime; blocked over HTTP by `bin/.htaccess`. |
