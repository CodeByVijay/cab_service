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

## CRM and booking operations

- Set `customer_calling_code` in the private configuration to the deployment's default international calling code. The local deployment uses `+91`. A full international number overrides the default. CRM matches the normalized primary mobile number and preserves existing customer data.
- Converting an enquiry creates exactly one booking linked to that enquiry. For a customer who requests another trip, use **Create a separate booking** to keep the customer's history linked while preserving the original conversion record.
- Enable the relevant service in the site configuration and on the active B2 service area. Outstation pickup must allow origins. Airport transfers require an enabled service area in the airport's city. Use active terminals that support the selected direction and publish bookable vehicle categories. Set active fare rules and package validity dates through Pricing. A B2 route can supply directed distance and time even when it is omitted from the marketing listings. Distance-based round trips require a verified total itinerary distance. Send customers to the enquiry or support flow when online pricing lacks required inputs.
- Public and staff bookings start as New Request. Staff confirm them explicitly. Upcoming Trips shows future confirmed bookings. Reserve an eligible vehicle and driver before starting a trip. Record actual usage to complete it. Authorized cancellation closes an active assignment and releases an offer usage slot only before trip start. Releasing and reassigning a reservation retain its history and the B2 manual availability setting.
- Dispatch requires an explicit end time and recorded licence, registration and insurance that are valid through the scheduled trip end. Set `booking_require_permit` to `true` in the private configuration where company policy also requires a current permit. The scheduler checks overlapping windows for both resources and prevents a still-ongoing trip from freeing a resource.
- Fares and selected offers are recalculated on submission. A changed estimate requires explicit acceptance. An accepted fare is stored with its inputs, individual charges and agreed rates. Unstarted bookings may be repriced after releasing any assignment. Repricing requires permission, a reason and acceptance of the revised amount. Offer validity uses the company-local pickup date, and redemptions are counted atomically at booking time. B3 has no customer-specific offer restrictions.
- Trip completion uses the saved fare and agreed rates. Permission-checked manual charges require a reason. Record actual toll and parking amounts against the trip and apply them to final payable only when the snapshot specifies an applicable after-trip billing policy. Payments and collections remain outside these migrations.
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
