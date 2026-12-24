# Corporate billing verification

**Latest status: Part B complete.** 73 distinct financial, security/receipt and concurrency checks passed across targeted isolated runs. Three defects were corrected. The verified MySQL financial/concurrency gate has passed; operational deployment still requires the normal manual migration/deployment process. Exact MariaDB 10.11.20 validation and responsive browser QA remain deferred to E4. No E4 work was started.

## Part A handoff (historical record)

Implemented corporate customers and contacts using Customer Directory, booking-specific references and immutable billing identity, standard/discount/quotation reuse, immediate/partial/full-credit arrangements, limit and facility checks with account locking, audited credit exceptions, individual/consolidated invoices, trip-wise PDF details, verified payment allocations and reversals, outstanding/ageing summaries and dated statement PDFs. Corporate account advances retain one existing booking as their payment-ledger reference.

Migration: `database/e3_corporate_billing.sql`, manually applied after E3.3. Expected tables: **60** (57 existing + contacts, invoice trips and allocations). No operational migration was applied. Local read-only checks confirmed MySQL 8.4.13, 57 tables, 130 templates and 22 notification events; disposable test databases were removed.

## Added files

- `app/data/corporate.php`
- `admin/corporate-accounts.php`, `admin/corporate-billing.php`, `admin/corporate-statements.php`
- `admin/includes/corporate-page.php`, `corporate-view.php`, `corporate-contact-form.php`, `corporate-booking-fields.php`, `corporate-statement.php`
- `admin/assets/js/corporate-billing.js`
- `bin/check-corporate-billing.php`
- `database/e3_corporate_billing.sql`, `database/corporate-billing-verification.md`

## Extended existing files

- `app/data/crm.php`, `app/data/bookings.php`, `app/bookings.php`
- `app/data/billing.php`, `app/data/billing-lists.php`, `app/data/booking-policies.php`, `app/data/trips.php`, `app/data/invoices.php`, `app/data/quotations.php`
- `admin/booking-create.php`, `admin/booking-view.php`, `admin/quotations.php`
- `admin/includes/crm/page.php`, `admin/includes/crm/view.php`, `admin/includes/admin-menu.php`
- `admin/includes/billing-page.php`, `admin/includes/billing-view.php`, `admin/includes/billing-record.php`, `admin/includes/billing-document.php`, `admin/includes/invoice-content.php`
- `admin/includes/quotation-view.php`, `admin/includes/quotation-content.php`
- `admin/assets/js/crm-booking.js`, `admin/assets/js/billing.js`
- `database/cab.sql`, `database/README.md`

Pre-existing E3.1–E3.3 and Antigravity edits were preserved. The list above identifies this implementation's scope, not every dirty file in the existing working tree.

## Shared function changes

- `billing_summary()` and `billing_balances_sql()` distinguish account-wide payments from booking credits, read verified active allocations and recognize consolidated invoice links. Personal payments follow the existing path.
- `billing_transaction()` locks the customer before bookings and uses READ COMMITTED so a wait cannot leave a stale credit/allocation snapshot. `billing_payment()` retains recording, cash verification, reference/idempotency and reversal controls, adding the account payment flag. `billing_refund_available()` protects allocated funds.
- `booking_create()` captures corporate identity/details and arrangement in booking/fare snapshots; `booking_submit_quote()` passes staff billing inputs without adding another pricing engine. Quotation input/acceptance preserves its corporate identity and single negotiated discount.
- `booking_advance_state()` reads corporate-specific arrangements while preserving personal policies. `trip_manage()` and `trip_group_confirm()` enforce credit within their transactions. `trip_group_confirm()` has an optional fourth input argument for audited exceptions; all existing three-argument callers remain compatible.
- `invoice_issue()` reuses tax, fare, numbering and identity infrastructure for one or multiple trips. `invoice_cancel()` protects allocations and releases active trip links only through the existing cancellation workflow.

## Actual smoke results

`php bin/check-corporate-billing.php`: **35 checks passed** on MySQL 8.4.13 / PHP 8.5.4:

- Fresh import: 60 tables, 130 templates and 22 events.
- Incremental import: 57 → 60 tables, preserving templates/events.
- Corporate creation, contact creation, booking persistence and master snapshot isolation.
- Credit availability, over-limit rejection and reasoned facility exceptions.
- Final-fare eligibility, individual/consolidated invoice creation, duplicate billing prevention and no exposure double-counting.
- Pending-payment exclusion, verified unallocated advances, manual/oldest-first allocation, payment/invoice allocation caps and one payment ledger entry.
- Outstanding balances in both corporate and existing billing views, statement closing balance, allocation/payment reversal effects and allocated-refund protection.
- Personal conditional validation, quotation identity and one negotiated discount.
- Corporate invoice layout, consolidated invoice PDF and distinct statement PDF generation.

All changed PHP files pass installed-runtime `php -l`; all three changed JavaScript files pass `node --check`; `git diff --check` passes. These are syntax checks on the installed runtimes, not PHP 7.3 execution or responsive browser QA.

No known Part A implementation blocker remains. Ready for **Part B financial scenario and concurrency verification**. Exact MariaDB runtime validation and full responsive browser QA remain deferred as requested. **Not approved for rollout. E4 was not started.**


## Part B financial and concurrency verification

Verified with MySQL **8.4.13** and PHP **8.5.4**. The original 35 Part A smoke checks and previous-phase regression suites were not rerun. Part B used synthetic accounts, staff, trips and financial records in uniquely named isolated databases. Endpoint tests used a disposable private application copy configured exclusively for its isolated database. No operational migration or financial write was performed.

### Actual results: 73 distinct checks passed

| Group | Checks | Actual result |
|---|---:|---|
| Remaining financial scenarios | 31 | Mixed confirmed/unbilled and consolidated-invoice exposure reconciled; allocating advances left exposure unchanged; partial advances, refunds/reservations, cross-account rejection, exception authorization/audit, historical balances and ageing passed. Nonzero driver advance and vendor payout baselines remained unchanged by corporate bank payment/allocation/reversal. |
| Targeted regressions and financial integrity | 15 | Forged proof flag blocked with no payment/credit; explicit authorized excess flow preserved; consolidated/payment request replay and unique external references preserved one record; rejected payments gave no credit; independent corporate cash verification and unchanged custody on allocation passed; inclusive tax, immutable issued snapshots, authorized correction and restricted profile/credit fields passed. |
| Real controller/receipt checks | 15 | Actual controller entry points denied unauthorized verification, reversal, invoicing, allocation, refunds and downloads. CSRF failures caused no ledger changes. Pending/reversed receipts were unavailable; allocation preserved the original verified receipt byte-for-byte and retained one payment row. |
| Real concurrency scenarios | 12 | Separate PHP processes with independent PDO connections competed on InnoDB account locks. Every race observed two real lock waits before release. No duplicate supply, over-allocation, stale-limit acceptance or unexpected SQL/deadlock error occurred. |

Historical fixtures verified that cash/bank credit appears on the verification date, not an earlier payment/clearance date; statement opening/closing balances reflected later allocation reversals without duplicate movements, and payment reversals restored balances on their actual reversal date. Company-local midnight inclusion was tested. Current ageing tested due-today, future-due and the 1/30/31/60/61/90/91-day boundaries using partial outstanding amounts.

### Concurrency outcomes

| Competing operations | Observed outcome |
|---|---|
| Two 60 credit requests against a 100 limit | One confirmed, the other rejected; used credit 60. |
| Individual vs consolidated invoice, individual first | Individual issued; overlapping consolidation rejected; no duplicate trip link. |
| Individual vs consolidated invoice, consolidation first | Consolidation issued; individual returned that invoice; no second invoice. |
| Same consolidated request submitted concurrently | Both returned the same invoice ID and number. |
| Two 60 allocations from one 100 payment | One allocated 60; second rejected; 40 remained unallocated. |
| Two payments against one 100 invoice | One settled it; second rejected and retained its full unallocated amount. |
| Allocation before payment reversal | Allocation committed, then reversal removed its effective credit and restored outstanding. |
| Payment reversal before allocation | Reversal committed; allocation rejected. |
| Confirmation before exposure-increasing reversal | Confirmation used the then-valid limit; later reversal truthfully restored over-limit exposure. |
| Exposure-increasing reversal before confirmation | Confirmation saw restored exposure and rejected the request. |
| Confirmation before pending payment verification | Confirmation rejected; subsequent verification released credit. |
| Payment verification before confirmation | Confirmation used the newly verified funds and succeeded. |

A later reversal can legitimately move an already confirmed account above its limit. Tests checked that this remains visible with zero available credit; they did not suppress a required reversal or rewrite an earlier valid confirmation.

### Defects corrected

1. **Payment-proof corporate flag bypass.** `billing_check_posting()` previously trusted posted `corporate_payment=1`, even when proof approval would create an ordinary trip payment. A proof approver with allocation permission could bypass the explicit excess-payment permission/flag/reason path. The helper now accepts an optional, internally authorized account-payment argument; existing-payment verification reads its stored account flag. Proof input cannot grant this treatment. Existing callers remain compatible, and legitimate account payments and authorized excess recording were retested.
2. **Consolidated invoice replay.** Eligibility validation previously ran before request-key lookup, so a repeated request rejected its own already-invoiced trips. The existing actor/booking-bound idempotency lookup now runs before eligibility validation under the same transaction/account lock. Sequential and concurrent replay returned one existing invoice; both individual/consolidated race orders were rerun successfully.
3. **Profile edits with restricted credit controls.** A saved integer payment-term value was injected into the string-only field validator when the editor lacked credit permission. Protected values are now restored as strings. Authorized profile edits succeeded, while omitted or forged credit configuration left all protected values unchanged.

Failed cases were reproduced before fixes. Only affected regressions and invoice concurrency cases were rerun after their corrections; successful Part A smoke tests were not repeated.

### Files changed for Part B

Application model fixes:

- `app/data/billing.php`
- `app/data/invoices.php`
- `app/data/crm.php`

Verification tooling:

- `bin/check-corporate-billing.php` — adds a helpers-only guard so Part B can reuse the SQL importer without rerunning Part A.
- `bin/verify-corporate-finance.php`
- `bin/corporate-financial-scenarios.php`
- `bin/corporate-financial-regressions.php`
- `bin/corporate-concurrency-scenarios.php`
- `bin/corporate-security-scenarios.php`
- `bin/corporate-endpoint-worker.php`

Documentation: `database/README.md`, `database/corporate-billing-verification.md`.

No UI/assets, settlements, third-party libraries or previously executed migrations were changed in Part B. `database/e3_corporate_billing.sql` and `database/cab.sql` needed no correction and remain synchronized; the schema still has **60 tables**. The operational database read-only check during Part B reported 60 tables. No migration was applied by this execution. All disposable verification databases and private endpoint workspaces were removed.

Changed PHP files passed `php -l` on the installed runtime, and `git diff --check` passed. PHP 7.3-compatible syntax and APIs were retained, including shell-quoted string commands for `proc_open`; actual PHP 7.3 execution remains unverified because that runtime is unavailable.

### Reproduction and readiness

Run `php bin/verify-corporate-finance.php` for all 73 Part B checks. Targeted modes are `financial`, `regressions`, `credit-permissions`, `security`, `concurrency` and `invoice-concurrency`. The verifier requires CREATE/DROP DATABASE privileges and read access to the relevant `performance_schema` lock-wait/connection views. It creates/drops only its own uniquely named databases. Controller tests create and remove only their private project-local workspace; no operational configuration is replaced. No extra tools or browsers are required.

**Part B is complete with no remaining financial/concurrency blocker on the tested MySQL stack.** E3.4 has passed its financial/concurrency gate for controlled deployment through the existing manual migration process. This is not a claim of completed MariaDB or responsive-browser validation: those remain deferred to E4 as requested. E4 was not started.
