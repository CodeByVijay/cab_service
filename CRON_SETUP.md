# VeloCab V1.0 — Cron Job Setup Guide

This file documents every genuine scheduled/cron-compatible operational script in VeloCab V1.0.

> **Important:** Do **not** classify database migrations (`database/*.sql`), owner setup (`bin/create-owner.php`), media migration (`bin/migrate-cms-media.php`), or development verification scripts (`bin/check-corporate-billing.php`, `bin/corporate-*-scenarios.php`, `bin/verify-corporate-finance.php`) as scheduled production cron jobs.
> Do **not** enable external delivery cron jobs on a dedicated demo installation until you understand that demo mode blocks all external sends.

---

## 1. Notification Queue Worker (`bin/process-notifications.php`)

- **Job Name:** VeloCab Notification Queue Worker
- **Purpose:** Atomically claims pending email and WhatsApp notifications from `notification_queue`, decrypts any temporary tracking tokens in memory, builds eligible TCPDF PDF attachments (booking confirmations, quotations, payment receipts, final invoices, refund acknowledgements), sends messages via configured SMTP / WhatsApp providers, records delivery attempts in `notification_attempts`, recovers stale locks older than 5 minutes, and removes temporary encrypted tracking tokens once finished.
- **Required or Optional:** **Required** if email or WhatsApp notifications are enabled for the client installation. Optional if only in-app notifications are used.
- **Script Path:** `bin/process-notifications.php` (CLI-only; direct web access is blocked by both `bin/.htaccess` and a `PHP_SAPI !== 'cli'` guard).
- **Recommended Frequency:** Every **2 minutes** (`*/2 * * * *`).
- **Batch Option:** `--batch=N` (integer `1` to `100`, default `20`).

### Exact cPanel Cron Command Template

Replace `YOUR_CPANEL_USER` and project path with your client-specific values, and verify the hosting PHP CLI executable path in cPanel (commonly `/usr/local/bin/php` or `/opt/cpanel/ea-php81/root/usr/bin/php`).

```bash
*/2 * * * * /usr/local/bin/php /home/YOUR_CPANEL_USER/public_html/bin/process-notifications.php --batch=20 >> /home/YOUR_CPANEL_USER/public_html/app/storage/logs/notifications-cron.log 2>&1
```

If you prefer not to write a log file, discard output:

```bash
*/2 * * * * /usr/local/bin/php /home/YOUR_CPANEL_USER/public_html/bin/process-notifications.php --batch=20 >/dev/null 2>&1
```

### PHP Executable & Extension Requirements

- **PHP Version:** PHP **7.3+** compatible syntax (verified on PHP 8.5.4; target shared hosting PHP 7.3–8.x).
- **Required Extensions:** `pdo`, `pdo_mysql`, `openssl`, `curl`, `mbstring`, `json`, `ctype`, `fileinfo`, `iconv`, `xml` / `SimpleXML`, `zip`.
- **Check CLI PHP path & version on hosting:**
  ```bash
  which php
  /usr/local/bin/php -v
  ```

### Client-Specific Project Path

For a subdomain or subfolder installation (for example `/cab`), adjust the path accordingly:

```bash
*/2 * * * * /usr/local/bin/php /home/YOUR_CPANEL_USER/public_html/cab/bin/process-notifications.php --batch=20 >/dev/null 2>&1
```

### Required Database Schema / Migrations

- Fresh installations: `database/cab.sql` (includes 60 tables, 22 notification events, 130 message templates, E4.2 and E4.3 columns).
- Upgraded installations: ensure `database/e4_2_secure_tracking_billing.sql` and `database/e4_3_notification_delivery.sql` have been applied manually.
- The worker exits with status `1` and a clear stderr message if the E4.3 columns are missing.

### Required Configuration (`config/database.local.php`)

- Valid database credentials (`host`, `port`, `name`, `user`, `password`, `charset`).
- `app_secret_key`: unique installation secret (32+ chars / 64 hex chars / `base64:<44-char>`) required to decrypt stored SMTP/WhatsApp credentials and temporary encrypted tracking tokens.
- `app_base_url`: full public HTTPS URL (e.g. `https://bookings.example.com` or `https://example.com/cab`) so CLI-generated tracking/quotation links use the correct domain without relying on HTTP request headers.
- `demo_installation`: must be `false` for normal client installations.

### Manual Execution & Verification (Before Enabling Cron)

Run the worker once manually over SSH or cPanel Terminal:

```bash
/usr/local/bin/php /home/YOUR_CPANEL_USER/public_html/bin/process-notifications.php --batch=20
```

Expected JSON output on success:

```json
{"claimed":0,"accepted":0,"failed":0,"skipped":0,"requeued":0}
```

- On a dedicated demo installation (`demo_installation => true`), output includes `"demo_blocked":true` and all queued email/WhatsApp items are marked `skipped` without contacting any external provider.
- Exit code `0` means the run completed cleanly; exit code `1` indicates a configuration, migration, or fatal worker error printed to stderr.

### Logging & Troubleshooting

- Recommended protected log location: `app/storage/logs/notifications-cron.log` (inside `app/storage/`, which is blocked from HTTP access via `app/storage/.htaccess` containing `Require all denied`). Ensure the directory exists and is writable by the cPanel user:
  ```bash
  mkdir -p /home/YOUR_CPANEL_USER/public_html/app/storage/logs
  ```
- Inspect delivery attempts and provider rejection/error reasons in **Admin → Notifications → Notification Overview** (credentials and Bearer tokens are automatically redacted).
- Common issues:
  - `E4.3 migration ... has not been executed yet`: import `database/e4_3_notification_delivery.sql` (upgrade) or use `database/cab.sql` (fresh install).
  - Messages stuck `skipped`: check global/channel enable toggles in **Admin → Notifications → Settings**, **Email Configuration**, **WhatsApp Configuration**, or verify `demo_installation => false`.
  - Messages `failed` with authentication/decrypt errors: confirm `app_secret_key` matches the key used when saving SMTP/WhatsApp credentials.
  - Note on idempotency: if a worker process is killed mid-request after an external SMTP/HTTP server already accepted a message, the provider may not support idempotency keys and a retry could duplicate delivery. Stale lock recovery waits 5 minutes (`300` seconds) before releasing abandoned `processing` rows to minimize premature retries.

### Concurrent Execution Protection

- `notif_queue_claim()` uses an atomic `UPDATE ... SET status = 'processing', locked_at = UTC_TIMESTAMP(6), worker_id = ?` followed by selecting only rows matching that unique `worker_id`. Two overlapping cron runs cannot claim the same row.
- Optionally, you may wrap the cron command with `flock` if available on your server:
  ```bash
  */2 * * * * /usr/bin/flock -n /tmp/velocab-notif.lock /usr/local/bin/php /home/YOUR_CPANEL_USER/public_html/bin/process-notifications.php --batch=20 >/dev/null 2>&1
  ```

### Enable / Disable Instructions

- **Enable:** Add the command under **cPanel → Advanced → Cron Jobs** (Common Settings: Once Per Two Minutes, or `*/2 * * * *`).
- **Disable:** Delete the cron entry in cPanel, or toggle off **Global / Email / WhatsApp** delivery inside **Admin → Notifications → Notification Settings** to pause external sending without touching cron.

### Demo Installation Restrictions

When `'demo_installation' => true` in `config/database.local.php`:
- External SMTP and WhatsApp delivery is **hard-blocked** inside `notif_send_email()`, `notif_send_whatsapp()`, connection test endpoints, and `notif_worker_process()`.
- Running `bin/process-notifications.php` marks queued external messages as `skipped` (`Blocked on dedicated demo installation.`) and never contacts any external recipient, regardless of the visible Demo Mode toggle in the admin panel.
- Demo-generated notifications cannot later escape the demo environment.
