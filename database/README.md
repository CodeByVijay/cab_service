# VeloCab database deployment

## First-time deployment

1. Upload and extract the project files. Include the directory rules in the hidden `.htaccess` files.
2. Create an empty MySQL database and a database user in the hosting panel.
3. Import `database/cab.sql` into that database using the hosting panel’s SQL import tool.
4. Copy `config/database.local.example.php` to `config/database.local.php`. Add the database credentials, set `setup_enabled` to `true`, and set `setup_key` to a strong, unique random key. A long random string of letters and numbers works.
5. Open the project’s `/admin/` URL. For a subfolder deployment, include that folder before `/admin/`.
6. Enter the setup key and create the initial owner administrator. The application takes you to the sign-in page.
7. Set `setup_enabled` to `false` and clear `setup_key` in the private config file.
8. Sign in normally. The database completion record keeps owner setup closed even if someone re-enables the flag.

## Existing installations

Apply `database/b1_owner_setup.sql` once to installations that already have the B1 foundation. It adds the setup completion record and marks installations with existing administrators complete without updating their accounts. Fresh installations that import `cab.sql` already have this migration.

Apply `database/b2_master_crud.sql` once after the B1 owner setup migration to enable the location, route, fleet and driver master pages. Fresh installations that import `cab.sql` already have these tables. The B2 migration adds no operational records and leaves the B1 installation and permissions untouched.

B2 stores vehicle and driver photos and documents in the client database, so database backups include the uploaded files. Install PHP Fileinfo and allow uploads of up to 2 MB per file. Set PHP's `post_max_size` to at least 10 MB to support four vehicle photos in one submission. Documents download only through the permission-checked admin endpoint. Review backup size and retention as document volume grows.

Vehicle and driver availability is manually maintained in B2. The dispatch module adds reservation and on-trip badges alongside those manual settings. Route and destination publication records the intended marketing visibility.

Apply `database/b3_pricing.sql` once after B2. Fresh installations that import `cab.sql` already have B3. The migration adds fare and package rules, additional charges, and discounts. It leaves existing users, roles, permissions, setup state, and master records untouched and seeds no prices.

Apply `database/b4_crm.sql` and then `database/b5_bookings.sql` once to an installation already on B3. Import only `cab.sql` for a new database. B4 adds customers, enquiries, enquiry history, follow-ups and communication logs. B5 adds bookings, fare snapshots, booking status history, trip assignments, trip actuals and offer redemptions. It links communication logs to bookings and grants the existing owner role the two new permissions for repricing and manual actual charges. Neither migration seeds customers, bookings, vehicles or prices. Existing administrator setup stays complete.

Apply `database/b6_billing.sql` and then `database/b7_website_cms.sql` once to an existing B5 database. Take a database backup before applying either file. New installations import only `cab.sql`. Both paths create 42 tables and the two owner-protection triggers. The migrations add two billing permissions and seed website copy without seeding payments, invoices, refunds, media, reviews, prices, or operational records.

The cumulative import and incremental chain were tested on MySQL 8.4.13 and MariaDB 11.8.6. These are the lowest versions verified in this environment. The B1 files now use `utf8mb4_unicode_ci` for table defaults and retain the explicit `utf8mb4_bin` identifiers. The migrations leave the collations of existing tables intact. Verify the target hosting version and trigger privileges before importing on a different server.

## Advanced pricing, quotations and trip management

Apply `database/e1_pricing_quotations.sql` once after B7. Then complete the CMS image upgrade below and apply `database/e2_advance_payments.sql` once. New installations import only `cab.sql` and start with 47 tables. MySQL 8.4.13 and MariaDB 11.8.6 imports were verified. Back up the target database and review the supported hosting version before deploying. Existing fare snapshots and invoice snapshots remain in place.

- **Package pricing.** A blank package code uses the standard fare family. Use distinct codes for customer-selectable packages, and reuse a code for dated variants of that same package in the same scope. The existing location, area and airport/terminal priority wins before period priority. Within a matching package and scope, festival outranks seasonal, then selected weekdays, then standard. Overlapping equal-priority rules are rejected when their weekday masks intersect. Weekday numbers run from 1 (Monday) to 7 (Sunday).
- **Distance and waiting.** Garage-to-garage uses configured garage legs. One-way pickup-to-drop pricing can add separately agreed empty return kilometres. A package that needs distance stays unavailable if verified passenger distance is missing. Free waiting is deducted before applying the agreed waiting rate. Record actual passenger-trip distance or odometer segments separately from configured garage and empty return distance.
- **Expenses.** Set applicable treatments in **Pricing & Packages → Expense Responsibility**. The accepted booking snapshot retains these rules. An included, direct or fixed amount is never charged again as an actual reimbursement. Authorized staff record actual amounts and proofs in **Trip Expenses**. Approve or reject operator-paid expenses before completing the trip. Customer-direct amounts remain visible in the expense history without increasing the final payable. Configure applicable sales tax separately under the existing billing settings.
- **Quotations.** Staff can save, issue, supersede, withdraw or record offline acceptance under **Bookings → Quotations & Offers**. Share the quote link and verification code separately with the intended customer. WhatsApp opens a share action. Accepted revisions preserve payment records and require staff to confirm the revised booking. Release earlier dispatch assignments before accepting a material revision. Accepted offers keep the agreed advance and cancellation terms in the booking snapshot.
- **Special services.** Enable applicable options under **Bookings → Special Services**. Grouped or recurring offers use per-booking prices and create individual linked trip records. A recurring offer supports at most 60 trips within one year. Staff confirm linked bookings together and reserve resources for each trip separately. Driver-only trips require a driver and no vehicle assignment. Open returns require an accepted return schedule before confirmation. School transport requires configured operational requirements and staff review. Immediate requests remain subject to confirmation and availability.

## Billing and website configuration

- Configure the brand, legal company name and registered billing address in **Company Profile**. **Branding & Theme**, **Contact & Support**, and **SEO & Metadata** share the same company settings store. Set the canonical site URL including any deployment folder. Point search tools to `sitemap.php`; the sitemap excludes booking, tracking, and other private flows.
- In **Payment Settings**, choose which manual recording methods are available. Staff record a payment, verify receipt, and can print a receipt after verification. A reversal corrects a recording error and requires a reason. Sending money back uses the separate refund request, approval, and processing workflow. Booking cancellation preserves the existing coupon release rules.
- **Tax & Invoice Settings** defaults to tax disabled. Inclusive tax settings require approval and only itemize tax inside the already agreed final payable. The configured charge codes identify taxable lines, including `base` when appropriate. The discount is allocated proportionally before deriving included tax. Configure the invoice prefix and calendar or financial year sequence here. Final invoices require a completed trip and retain their issuance snapshot. Cancellation retains the original number and audit trail.
- Invoice, receipt and quotation PDFs use the bundled TCPDF library. Keep `app/storage/pdf-cache/` writable by PHP. PDF downloads are generated on demand through authorized endpoints.
- Website editors can save drafts, preview them, publish approved changes, and hide existing content. Set **Display order** to position compatible homepage blocks and menu entries. Legal drafts require explicit approval before publication. Use JPEG, PNG, or WebP for public media. PHP Fileinfo and DOM are required, and the media form accepts files up to 2 MB and 6,000 pixels per side within a 20-megapixel limit. CMS image files are stored in the protected project storage directory. B2 private documents use their existing storage.
- Online gateway activation, automatic reminders, notification delivery, integrations, full settings and staff management, and reporting remain outside B6/B7. Keep private configuration, database files, application files, and the CLI directory denied over HTTP.

## Booking financial policies

- Under **Settings → Booking Policies**, effective dates match company-local pickup dates. Customer-specific rules take precedence, then package, special service, booking service and vehicle category. An explicit negotiated policy takes precedence on the quotation. Slabs use inclusive upper limits and a final unbounded range. Public requests use company and service policies. Customer-specific agreements can be applied to staff bookings for an identified customer or to secure quotations.
- New accepted fares snapshot their policy. Confirmation requires verified net receipts to cover the advance or an authorized waiver. Staff review late payments, check resources and explicitly confirm. Past bookings retain their history. Publishing payment instructions makes only the selected methods and their applicable details available to verified booking guests.
- Customer and offline proof submissions go to **Payments & Billing → Payment Proofs**. Verify the credited amount before approving. Cash has a separate authorization and verification policy. A cancellation records its fee and releases existing dispatch reservations as applicable. Refund processing is recorded only after staff send funds. Invoice corrections preserve the issued snapshot and number.

## Staff accounts and permissions

Apply `database/staff_account_fields.sql` once after E2 to add optional `mobile` and `must_change_password` columns to `admin_users`. Fresh installations import only `database/cab.sql`. Existing owner protection triggers, roles and permissions remain untouched.

## Notification management and communication configuration

Apply `database/notification_management.sql` once after `staff_account_fields.sql` to add `notification_events`, `message_templates` (including `template_code` and `recipient_type`), `notification_queue` and `notification_attempts` along with default disabled settings in `company_settings` (`notifications`, `email`, `whatsapp`), all 130 EN/HI multi-channel templates, and default event-template mappings. Fresh installations import only `database/cab.sql`.

External delivery defaults to disabled. Credentials (`smtp_password`, WhatsApp `credential`, `verify_token`) are masked in UI and omitted from logs, and currently require Codex to add encrypted/environment-backed secret storage before enabling live external delivery adapters.

## Booking settings and integration settings

Apply `database/booking_integration_settings.sql` once after `notification_management.sql` to seed default `booking-settings` and `integrations` rows in the existing `company_settings` table (no new tables or columns; external Maps integration defaults to disabled). Then apply `database/booking_tracking_settings.sql` to add missing default customer tracking keys (`mobile_reference_enabled: true`, `direct_link_enabled: true`, `mobile_otp_enabled: false`) to `booking-settings` without overwriting existing values. Fresh installations import only `database/cab.sql`.

## CMS image files and backups

- Upload `app/` with its hidden `.htaccess` file and included storage subdirectory. The PHP worker needs write access to `app/storage/cms-media/`, `app/storage/payment-evidence/` and `app/storage/pdf-cache/`. Keep `app/storage/` denied over HTTP. CMS media is served through the existing `cms-image.php` URLs.
- For an existing B7 database, pause CMS writes and take a database backup. Apply `database/cms_media_files.sql` once. Run `php bin/migrate-cms-media.php migrate --cms-writes-paused` using the target deployment configuration. The command compares each stored file to the original bytes before removing the BLOB column. Existing media keys and CMS references remain intact. For a fresh install, import only `cab.sql`.
- Keep the pre-migration backup until the deployment and its backups have been verified. Back up the database, `app/storage/cms-media/` and `app/storage/payment-evidence/` together while writes are paused. Restore them from the same backup generation. PDF cache files are temporary. Preserve relative filenames and reapply directory permissions on restore. For a rollback to the earlier code, pause CMS writes, back up both stores, and run `php bin/migrate-cms-media.php restore --cms-writes-paused` before deploying the earlier code. Keep the files until the restored deployment is verified.

## CRM and booking operations

- Set `customer_calling_code` in the private configuration to the deployment's default international calling code. The local deployment uses `+91`. A full international number overrides the default. CRM matches the normalized primary mobile number and preserves existing customer data.
- Converting an enquiry creates exactly one booking linked to that enquiry. For a customer who requests another trip, use **Create a separate booking** to keep the customer's history linked while preserving the original conversion record.
- Enable the relevant service in the site configuration and on the active B2 service area. Outstation pickup must allow origins. Airport transfers require an enabled service area in the airport's city. Use active terminals that support the selected direction and publish bookable vehicle categories. Set active fare rules and package validity dates through Pricing. A B2 route can supply directed distance and time even when it is omitted from the marketing listings. Distance-based round trips require a verified total itinerary distance. Send customers to the enquiry or support flow when online pricing lacks required inputs.
- Public and staff bookings start as New Request. Staff confirm them explicitly. Upcoming Trips shows future confirmed bookings. Reserve an eligible vehicle and driver before starting a trip. Record actual usage to complete it. Authorized cancellation closes an active assignment and releases an offer usage slot only before trip start. Releasing and reassigning a reservation retain its history and the B2 manual availability setting.
- Dispatch requires an explicit end time and recorded licence, registration and insurance that are valid through the scheduled trip end. Set `booking_require_permit` to `true` in the private configuration where company policy also requires a current permit. The scheduler checks overlapping windows for both resources and prevents a still-ongoing trip from freeing a resource.
- Fares and selected offers are recalculated on submission. A changed estimate requires explicit acceptance. An accepted fare is stored with its inputs, individual charges and agreed rates. Unstarted bookings may be repriced after releasing any assignment. Repricing requires permission, a reason and acceptance of the revised amount. Offer validity uses the company-local pickup date, and redemptions are counted atomically at booking time. B3 has no customer-specific offer restrictions.
- Trip completion uses the saved fare and agreed rates. Permission-checked manual charges require a reason. Record actual toll and parking amounts against the trip and apply them to final payable only when the snapshot specifies an applicable after-trip billing policy. Billing reads the recorded estimate and final payable directly.
- Public tracking requires both the booking reference and a private tracking code. Share them directly with the passenger. Public tracking reveals a limited operational view and omits private documents and internal remarks.
- Review the public terms, contact information and any static marketing sample content before deploying to customers. Delivery of emails, SMS and WhatsApp messages is outside these migrations.

## B3 pricing and time

Use 64-bit PHP for exact minor-unit arithmetic. Set `company_timezone` in the portable `config/database.local.php` when the company uses a timezone other than `Asia/Kolkata`. Use an IANA timezone name. New pricing pages interpret pickup and return times in that timezone and apply date-only validity windows to the local pickup date, including the end date. Pricing uses the existing site currency code. The timezone helper is the integration point for future company settings.

The PHP default on the development server is UTC. MySQL's system timezone is IST, but the application PDO connection sets each session to UTC. Setup, login, resets and activity timestamps use UTC. Session expiry and rate limiting use elapsed time. B2 stores document dates as calendar dates and its status badges still compare those dates against the UTC database day. B3 leaves existing timestamps, B2 expiry display and the locked customer frontend unchanged.

### Fare rules

- **One way.** A rule matches the exact pickup, destination and vehicle category. Choose fixed pricing or a distance rate. Reverse routes need their own rules.
- **Round trip.** A rule requires a daily billing basis without a default. Calendar Days counts both local calendar dates. 24-Hour Basis rounds any partial elapsed 24-hour period up. The same day count drives daily minimum kilometres and driver allowance. Use total itinerary distance for distance-based round trips. Configured overnight allowances count crossed local midnights separately.
- **In-city.** An explicitly selected service area takes precedence over a matching location and then its parent city. A fixed base can include kilometres and a separately configured excess rate. Waiting time uses supplied waiting minutes.
- **Hourly rental.** Select a package for the vehicle category and scope. The base includes its configured minutes and kilometres. Independent time and distance excesses use supplied estimates. Without usage, the preview shows the package base and flags pending overages.
- **Airport.** Match airport, pickup or drop-off direction, category and location. A matching terminal rate takes precedence over an airport-level rate. Invalid terminal, airport and transfer combinations are rejected.

Distance comes from a supplied estimate or an exact, active directed B2 route where applicable. There is no reverse lookup, map dependency or fabricated distance. Required missing distance returns an unavailable estimate. Fixed fares apply their floor to the base and configured excesses afterward. Distance fares apply the selected monetary floor to base plus the distance component. Minimum billable distance is applied before subtracting included kilometres.

### Charges and offers

Additional charge scopes prioritize a specific fare or package, then an exact directed route, then a matching location or parent city, then service/category scope. Reuse the same charge code for overrides. Use `extra-km`, `extra-hours`, `driver-allowance`, `overnight` and `waiting` for these specific components. An explicitly configured fare or package component takes precedence over a surcharge with the same code. The per-km calculation uses billable distance; the extra-km code uses only excess distance. Per-hour pricing uses trip minutes; the waiting and extra-hours codes use their own minutes. Per-day charges use the configured round-trip day count or one service day outside round trips. The overnight code uses crossed local midnights when billed per day.

Percentage surcharges use the computed fare base after its minimum, before other line items. A night window tests local pickup time, with the end excluded, and can cross midnight. Included charges do not add to the estimate. Separate and after-trip charges appear outside the payable estimate. Actuals have no amount until confirmed.

The calculator rounds each monetary line to the minor unit, sums estimated lines, and evaluates one discount against that subtotal. A supplied coupon is the only coupon considered. Without a coupon, the largest eligible automatic saving wins, with the oldest rule breaking ties. Discounts honor their caps and keep the estimate at or above zero. Previews leave usage counters unchanged.

### Testing examples

The following amounts are isolated test examples, not deployable defaults.

| Example | Estimate |
|---|---|
| One way with adjustments | 1,000 fixed + 306 extra km + 50 fixed charge + 100 percentage charge = 1,456 subtotal. Automatic 50 discount leaves 1,406, with toll payable separately. |
| Round trip crossing midnight | Calendar basis bills two days. 500 minimum km × 10 + 600 daily allowance + 50 overnight = 5,650. The same schedule under an elapsed rule bills one day. |
| In-city | 450 base + 24 excess distance + 30 waiting = 504. |
| Hourly | 2,000 package + 50 excess distance + 120 extra time = 2,170. |
| Airport | Terminal pickup 850 + 20 excess distance = 870. Airport-level pickup or drop-off can have separate amounts. |

## Database configuration

```sh
mysql --host=localhost --user=DEPLOYMENT_DB_USER --password CLIENT_DB < database/cab.sql
```

Update `cab.sql` whenever a later batch changes the schema or deployable defaults. Add one incremental SQL file per backend batch. Keep schema, indexes, constraints, triggers and required non-sensitive seed records synchronized. Use an import tool that supports MySQL trigger delimiters for the cumulative schema and the B1 foundation.

Enter the database host and port supplied by your host and keep the charset set to `utf8mb4`. On Unix, PDO MySQL typically uses a local socket for `localhost`. For a local database that requires a custom TCP port, use `127.0.0.1` as the host. For cPanel and shared hosting, use the full database and user names displayed by the hosting panel.

The local config file is excluded from Git. Grant read access only to the PHP worker and the deployment operator. Use a dedicated database-scoped account at runtime and keep DDL privileges with the deployment account.

Before running the application, verify that `/config/` and direct requests for files under it return HTTP 403 or 404. The included Apache rule requires `.htaccess` support. On a server that handles access rules centrally, deny the entire `config/` directory in the site configuration. Apply equivalent protection for `database/`, `app/` and `bin/`, and verify that SQL exports return HTTP 403 or 404.

Use a compatible supported PHP runtime with PDO MySQL, mbstring and Argon2id support. PHP 8.5 is the verified runtime for this project. Use HTTPS on client deployments and leave `allow_local_http` disabled there. Enable it only when testing directly from the local machine over HTTP. Use separate PHP session storage for each client.

## Optional interactive CLI setup

You can also create the initial owner from an interactive terminal at the project root. The command sets the same database completion record and works with the browser setup flag disabled.

```sh
php8.5 bin/create-owner.php OWNER_USERNAME OWNER_EMAIL 'Owner Name'
```

The CLI command prompts for the password without echo. New administrator passwords must have at least 8 characters and fit within 72 bytes. Owner creation and password reset use `cab_valid_new_password()`. Use that same validator for future admin account creation and password changes.

The account uses the seeded owner role. The schema prevents owner deactivation, role reassignment and deletion. The other initial role has dashboard access only. The authorization catalog includes page and action permissions for later module batches.

Recovery email delivery is pending Email Configuration. When delivery is implemented, pass the live token to the delivery adapter without logging it. Redact reset-link query strings from the web server and proxy access logs. Keep database passwords, owner credentials, reset tokens, sessions and real customer information out of schema files. Set an operational retention policy for expired rate buckets, reset records and audit entries.
