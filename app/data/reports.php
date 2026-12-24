<?php
/**
 * Operational Reports Data/Model Layer
 * All SQL queries stay inside app/data/. PHP 7.3 compatible.
 * Reuses existing billing_balances_sql() for accurate outstanding balances.
 */

require_once __DIR__ . '/../business-time.php';
require_once __DIR__ . '/billing-lists.php';

function report_date_window(string $fromInput, string $toInput): array
{
    $zone = cab_business_timezone();
    $today = new DateTimeImmutable('today', $zone);
    $defaultFrom = $today->format('Y-m-01');
    $defaultTo = $today->format('Y-m-d');

    $fromLocal = preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $fromInput) ? $fromInput : $defaultFrom;
    $toLocal = preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $toInput) ? $toInput : $defaultTo;

    $fromDate = DateTimeImmutable::createFromFormat('!Y-m-d', $fromLocal, $zone);
    $toDate = DateTimeImmutable::createFromFormat('!Y-m-d', $toLocal, $zone);
    if (!$fromDate || $fromDate->format('Y-m-d') !== $fromLocal) {
        $fromLocal = $defaultFrom;
        $fromDate = DateTimeImmutable::createFromFormat('!Y-m-d', $fromLocal, $zone);
    }
    if (!$toDate || $toDate->format('Y-m-d') !== $toLocal) {
        $toLocal = $defaultTo;
        $toDate = DateTimeImmutable::createFromFormat('!Y-m-d', $toLocal, $zone);
    }
    if ($fromDate > $toDate) {
        $tmp = $fromDate;
        $fromDate = $toDate;
        $toDate = $tmp;
        $tmpStr = $fromLocal;
        $fromLocal = $toLocal;
        $toLocal = $tmpStr;
    }

    $utc = new DateTimeZone('UTC');
    $startUtc = $fromDate->setTimezone($utc)->format('Y-m-d H:i:s');
    $endUtc = $toDate->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s');

    return [
        'from_local' => $fromLocal,
        'to_local'   => $toLocal,
        'start_utc'  => $startUtc,
        'end_utc'    => $endUtc,
        'timezone'   => $zone->getName(),
    ];
}

function report_format_currency_map(array $rows, string $amountKey = 'amount'): string
{
    if (!$rows) {
        return '—';
    }
    $parts = [];
    foreach ($rows as $row) {
        $code = (string) ($row['currency'] ?? 'INR');
        $minor = (int) round((float) ($row[$amountKey] ?? 0));
        $parts[] = billing_amount($minor, $code);
    }
    return implode(' · ', $parts);
}

function report_booking(PDO $db, array $window, array $filters, int $page = 1, int $size = 20): array
{
    $where = ['b.created_at >= ?', 'b.created_at < ?'];
    $args = [$window['start_utc'], $window['end_utc']];

    $status = (string) ($filters['status'] ?? '');
    if (in_array($status, ['new', 'confirmed', 'ongoing', 'completed', 'cancelled'], true)) {
        $where[] = 'b.status = ?';
        $args[] = $status;
    }
    $service = (string) ($filters['service'] ?? '');
    if (in_array($service, ['one-way', 'round-trip', 'in-city', 'hourly', 'airport', 'driver-only'], true)) {
        $where[] = 'b.service = ?';
        $args[] = $service;
    }
    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . strtr($q, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $where[] = "(b.reference LIKE ? ESCAPE '!' OR b.customer_name LIKE ? ESCAPE '!' OR b.customer_mobile LIKE ? ESCAPE '!')";
        array_push($args, $like, $like, $like);
    }

    $whereSql = implode(' AND ', $where);

    $stmt = $db->prepare("SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN b.status = 'new' THEN 1 ELSE 0 END) AS new_count,
        SUM(CASE WHEN b.status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed_count,
        SUM(CASE WHEN b.status = 'ongoing' THEN 1 ELSE 0 END) AS ongoing_count,
        SUM(CASE WHEN b.status = 'completed' THEN 1 ELSE 0 END) AS completed_count,
        SUM(CASE WHEN b.status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_count
        FROM bookings b WHERE $whereSql");
    $stmt->execute($args);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    $svcStmt = $db->prepare("SELECT b.service, COUNT(*) AS cnt FROM bookings b WHERE $whereSql GROUP BY b.service ORDER BY cnt DESC");
    $svcStmt->execute($args);
    $services = $svcStmt->fetchAll(PDO::FETCH_ASSOC);

    $srcStmt = $db->prepare("SELECT b.source, COUNT(*) AS cnt FROM bookings b WHERE $whereSql GROUP BY b.source ORDER BY cnt DESC");
    $srcStmt->execute($args);
    $sources = $srcStmt->fetchAll(PDO::FETCH_ASSOC);

    $total = (int) ($summary['total'] ?? 0);
    $pages = max(1, (int) ceil($total / $size));
    $page = max(1, min($page, $pages));
    $offset = ($page - 1) * $size;

    $rowsStmt = $db->prepare("SELECT b.id, b.reference, b.service, b.source, b.status, b.starts_at, b.created_at,
        b.customer_name, b.customer_mobile, c.name AS category_name,
        COALESCE(t.final_payable, s.payable, 0) AS payable, COALESCE(s.currency, 'INR') AS currency
        FROM bookings b
        LEFT JOIN vehicle_categories c ON c.id = b.category_id
        LEFT JOIN booking_fare_snapshots s ON s.id = (SELECT MAX(z.id) FROM booking_fare_snapshots z WHERE z.booking_id = b.id)
        LEFT JOIN trip_actuals t ON t.booking_id = b.id
        WHERE $whereSql
        ORDER BY b.created_at DESC, b.id DESC
        LIMIT $size OFFSET $offset");
    $rowsStmt->execute($args);

    return [
        'summary'  => [
            'total'     => $total,
            'new'       => (int) ($summary['new_count'] ?? 0),
            'confirmed' => (int) ($summary['confirmed_count'] ?? 0),
            'ongoing'   => (int) ($summary['ongoing_count'] ?? 0),
            'completed' => (int) ($summary['completed_count'] ?? 0),
            'cancelled' => (int) ($summary['cancelled_count'] ?? 0),
        ],
        'services' => $services,
        'sources'  => $sources,
        'rows'     => $rowsStmt->fetchAll(PDO::FETCH_ASSOC),
        'total'    => $total,
        'page'     => $page,
        'pages'    => $pages,
    ];
}

function report_revenue(PDO $db, array $window, array $filters, int $page = 1, int $size = 20): array
{
    $start = $window['start_utc'];
    $end = $window['end_utc'];

    // 1. Invoiced revenue (only active/non-cancelled invoices)
    $invStmt = $db->prepare("SELECT currency, SUM(total * 100) AS amount, COUNT(*) AS cnt
        FROM invoices WHERE active_slot = 1 AND issued_at >= ? AND issued_at < ?
        GROUP BY currency ORDER BY currency");
    $invStmt->execute([$start, $end]);
    $invoiced = $invStmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Verified collections (only successful, non-reversed payments — excludes pending, failed, corporate allocations duplication)
    $colStmt = $db->prepare("SELECT currency, SUM(amount * 100) AS amount, COUNT(*) AS cnt
        FROM payments WHERE status = 'successful' AND reversed_at IS NULL
        AND COALESCE(credited_at, paid_at) >= ? AND COALESCE(credited_at, paid_at) < ?
        GROUP BY currency ORDER BY currency");
    $colStmt->execute([$start, $end]);
    $collected = $colStmt->fetchAll(PDO::FETCH_ASSOC);

    // 3. Pending payments (reported separately, NEVER counted as collected)
    $pendStmt = $db->prepare("SELECT currency, SUM(amount * 100) AS amount, COUNT(*) AS cnt
        FROM payments WHERE status = 'pending' AND reversed_at IS NULL
        AND paid_at >= ? AND paid_at < ?
        GROUP BY currency ORDER BY currency");
    $pendStmt->execute([$start, $end]);
    $pendingPayments = $pendStmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. Processed refunds (only processed refunds)
    $refStmt = $db->prepare("SELECT p.currency, SUM(r.amount * 100) AS amount, COUNT(*) AS cnt
        FROM refunds r JOIN payments p ON p.id = r.payment_id
        WHERE r.status = 'processed' AND r.processed_at >= ? AND r.processed_at < ?
        GROUP BY p.currency ORDER BY p.currency");
    $refStmt->execute([$start, $end]);
    $refunds = $refStmt->fetchAll(PDO::FETCH_ASSOC);

    // 5. Current outstanding balances (reuses authoritative billing_balances_sql())
    $outStmt = $db->query('SELECT currency, SUM(outstanding * 100) AS amount, COUNT(*) AS cnt
        FROM (' . billing_balances_sql() . ') b WHERE outstanding > 0 GROUP BY currency ORDER BY currency');
    $outstanding = $outStmt->fetchAll(PDO::FETCH_ASSOC);

    // Payment method mix (verified collections only)
    $methodStmt = $db->prepare("SELECT method, currency, SUM(amount * 100) AS amount, COUNT(*) AS cnt
        FROM payments WHERE status = 'successful' AND reversed_at IS NULL
        AND COALESCE(credited_at, paid_at) >= ? AND COALESCE(credited_at, paid_at) < ?
        GROUP BY method, currency ORDER BY amount DESC");
    $methodStmt->execute([$start, $end]);
    $methods = $methodStmt->fetchAll(PDO::FETCH_ASSOC);

    // Paginated ledger of payments in date range (with optional status filter)
    $where = ['COALESCE(p.credited_at, p.paid_at) >= ?', 'COALESCE(p.credited_at, p.paid_at) < ?'];
    $args = [$start, $end];
    $status = (string) ($filters['status'] ?? '');
    if (in_array($status, ['successful', 'pending', 'failed', 'cancelled'], true)) {
        $where[] = 'p.status = ?';
        $args[] = $status;
    }
    $whereSql = implode(' AND ', $where);

    $cntStmt = $db->prepare("SELECT COUNT(*) FROM payments p WHERE $whereSql");
    $cntStmt->execute($args);
    $total = (int) $cntStmt->fetchColumn();
    $pages = max(1, (int) ceil($total / $size));
    $page = max(1, min($page, $pages));
    $offset = ($page - 1) * $size;

    $rowsStmt = $db->prepare("SELECT p.id, p.amount, p.currency, p.method, p.reference, p.status,
        p.reversed_at, p.purpose, p.paid_at, p.credited_at,
        b.reference AS booking_reference, b.customer_name
        FROM payments p
        LEFT JOIN bookings b ON b.id = p.booking_id
        WHERE $whereSql
        ORDER BY COALESCE(p.credited_at, p.paid_at) DESC, p.id DESC
        LIMIT $size OFFSET $offset");
    $rowsStmt->execute($args);

    return [
        'invoiced'         => $invoiced,
        'collected'        => $collected,
        'pending_payments' => $pendingPayments,
        'refunds'          => $refunds,
        'outstanding'      => $outstanding,
        'methods'          => $methods,
        'rows'             => $rowsStmt->fetchAll(PDO::FETCH_ASSOC),
        'total'            => $total,
        'page'             => $page,
        'pages'            => $pages,
    ];
}

function report_customer(PDO $db, array $window, array $filters, int $page = 1, int $size = 20): array
{
    $where = ['1=1'];
    $args = [];
    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . strtr($q, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $where[] = "(c.name LIKE ? ESCAPE '!' OR c.mobile LIKE ? ESCAPE '!' OR c.email LIKE ? ESCAPE '!')";
        array_push($args, $like, $like, $like);
    }
    $type = (string) ($filters['customer_type'] ?? '');
    if (in_array($type, ['individual', 'corporate'], true)) {
        $where[] = 'c.customer_type = ?';
        $args[] = $type;
    }
    $whereSql = implode(' AND ', $where);

    $summaryRow = $db->query("SELECT
        COUNT(*) AS total_customers,
        SUM(CASE WHEN bc.cnt >= 2 THEN 1 ELSE 0 END) AS returning_customers,
        SUM(CASE WHEN bc.cnt = 1 THEN 1 ELSE 0 END) AS single_trip_customers
        FROM customers c
        LEFT JOIN (SELECT customer_id, COUNT(*) AS cnt FROM bookings WHERE status <> 'cancelled' GROUP BY customer_id) bc
          ON bc.customer_id = c.id")->fetch(PDO::FETCH_ASSOC) ?: [];

    $totalCust = (int) ($summaryRow['total_customers'] ?? 0);
    $returning = (int) ($summaryRow['returning_customers'] ?? 0);
    $repeatRate = $totalCust > 0 ? round(($returning / $totalCust) * 100, 1) : 0.0;

    $cntStmt = $db->prepare("SELECT COUNT(*) FROM customers c WHERE $whereSql");
    $cntStmt->execute($args);
    $total = (int) $cntStmt->fetchColumn();
    $pages = max(1, (int) ceil($total / $size));
    $page = max(1, min($page, $pages));
    $offset = ($page - 1) * $size;

    $rowsSql = "SELECT c.id, c.reference, c.name, c.mobile, c.customer_type, c.status,
        l.name AS city_name,
        COALESCE(bk.total_bookings, 0) AS total_bookings,
        COALESCE(bk.completed_bookings, 0) AS completed_bookings,
        bk.last_trip_at,
        COALESCE(pay.collected, 0) AS collected_amount,
        COALESCE(pay.currency, 'INR') AS currency
        FROM customers c
        LEFT JOIN locations l ON l.id = c.city_id
        LEFT JOIN (
            SELECT customer_id,
                COUNT(*) AS total_bookings,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_bookings,
                MAX(starts_at) AS last_trip_at
            FROM bookings
            WHERE created_at >= ? AND created_at < ?
            GROUP BY customer_id
        ) bk ON bk.customer_id = c.id
        LEFT JOIN (
            SELECT b.customer_id, p.currency, SUM(p.amount) AS collected
            FROM payments p JOIN bookings b ON b.id = p.booking_id
            WHERE p.status = 'successful' AND p.reversed_at IS NULL
              AND COALESCE(p.credited_at, p.paid_at) >= ? AND COALESCE(p.credited_at, p.paid_at) < ?
            GROUP BY b.customer_id, p.currency
        ) pay ON pay.customer_id = c.id
        WHERE $whereSql
        ORDER BY total_bookings DESC, collected_amount DESC, c.id DESC
        LIMIT $size OFFSET $offset";
    $rowsArgs = array_merge([$window['start_utc'], $window['end_utc'], $window['start_utc'], $window['end_utc']], $args);
    $rowsStmt = $db->prepare($rowsSql);
    $rowsStmt->execute($rowsArgs);

    return [
        'summary' => [
            'total_customers'     => $totalCust,
            'returning_customers' => $returning,
            'repeat_rate'         => $repeatRate,
        ],
        'rows'    => $rowsStmt->fetchAll(PDO::FETCH_ASSOC),
        'total'   => $total,
        'page'    => $page,
        'pages'   => $pages,
    ];
}

function report_vehicle(PDO $db, array $window, array $filters, int $page = 1, int $size = 20): array
{
    $where = ['1=1'];
    $args = [];
    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . strtr($q, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $where[] = "(v.name LIKE ? ESCAPE '!' OR v.registration LIKE ? ESCAPE '!')";
        array_push($args, $like, $like);
    }
    $status = (string) ($filters['status'] ?? '');
    if (in_array($status, ['available', 'assigned', 'on-trip', 'maintenance'], true)) {
        $where[] = 'v.availability = ?';
        $args[] = $status;
    }
    $whereSql = implode(' AND ', $where);

    $summaryRow = $db->query("SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN availability = 'available' THEN 1 ELSE 0 END) AS available_count,
        SUM(CASE WHEN availability = 'on-trip' THEN 1 ELSE 0 END) AS on_trip_count,
        SUM(CASE WHEN availability = 'maintenance' THEN 1 ELSE 0 END) AS maintenance_count
        FROM vehicles WHERE status = 'active'")->fetch(PDO::FETCH_ASSOC) ?: [];

    $cntStmt = $db->prepare("SELECT COUNT(*) FROM vehicles v WHERE $whereSql");
    $cntStmt->execute($args);
    $total = (int) $cntStmt->fetchColumn();
    $pages = max(1, (int) ceil($total / $size));
    $page = max(1, min($page, $pages));
    $offset = ($page - 1) * $size;

    $rowsSql = "SELECT v.id, v.name, v.registration, v.status, v.availability, c.name AS category_name,
        COALESCE(tr.assigned_trips, 0) AS assigned_trips,
        COALESCE(tr.completed_trips, 0) AS completed_trips,
        COALESCE(tr.cancelled_trips, 0) AS cancelled_trips,
        COALESCE(tr.total_km, 0) AS total_km,
        COALESCE(tr.trip_revenue, 0) AS trip_revenue
        FROM vehicles v
        LEFT JOIN vehicle_categories c ON c.id = v.category_id
        LEFT JOIN (
            SELECT ta.vehicle_id,
                COUNT(*) AS assigned_trips,
                SUM(CASE WHEN b.status = 'completed' THEN 1 ELSE 0 END) AS completed_trips,
                SUM(CASE WHEN b.status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_trips,
                SUM(CASE WHEN b.status = 'completed' THEN COALESCE(act.actual_km, 0) ELSE 0 END) AS total_km,
                SUM(CASE WHEN b.status = 'completed' THEN COALESCE(act.final_payable, snap.payable, 0) ELSE 0 END) AS trip_revenue
            FROM trip_assignments ta
            JOIN bookings b ON b.id = ta.booking_id
            LEFT JOIN trip_actuals act ON act.booking_id = b.id
            LEFT JOIN booking_fare_snapshots snap ON snap.id = (SELECT MAX(z.id) FROM booking_fare_snapshots z WHERE z.booking_id = b.id)
            WHERE ta.starts_at >= ? AND ta.starts_at < ?
            GROUP BY ta.vehicle_id
        ) tr ON tr.vehicle_id = v.id
        WHERE $whereSql
        ORDER BY completed_trips DESC, assigned_trips DESC, v.id DESC
        LIMIT $size OFFSET $offset";
    $rowsArgs = array_merge([$window['start_utc'], $window['end_utc']], $args);
    $rowsStmt = $db->prepare($rowsSql);
    $rowsStmt->execute($rowsArgs);

    return [
        'summary' => [
            'total'       => (int) ($summaryRow['total'] ?? 0),
            'available'   => (int) ($summaryRow['available_count'] ?? 0),
            'on_trip'     => (int) ($summaryRow['on_trip_count'] ?? 0),
            'maintenance' => (int) ($summaryRow['maintenance_count'] ?? 0),
        ],
        'rows'    => $rowsStmt->fetchAll(PDO::FETCH_ASSOC),
        'total'   => $total,
        'page'    => $page,
        'pages'   => $pages,
    ];
}

function report_driver(PDO $db, array $window, array $filters, int $page = 1, int $size = 20): array
{
    $where = ['1=1'];
    $args = [];
    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . strtr($q, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $where[] = "(d.name LIKE ? ESCAPE '!' OR d.phone LIKE ? ESCAPE '!')";
        array_push($args, $like, $like);
    }
    $status = (string) ($filters['status'] ?? '');
    if (in_array($status, ['available', 'assigned', 'on-trip', 'leave'], true)) {
        $where[] = 'd.availability = ?';
        $args[] = $status;
    }
    $whereSql = implode(' AND ', $where);

    $summaryRow = $db->query("SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN availability = 'available' THEN 1 ELSE 0 END) AS available_count,
        SUM(CASE WHEN availability = 'on-trip' THEN 1 ELSE 0 END) AS on_trip_count
        FROM drivers WHERE status = 'active'")->fetch(PDO::FETCH_ASSOC) ?: [];

    $cntStmt = $db->prepare("SELECT COUNT(*) FROM drivers d WHERE $whereSql");
    $cntStmt->execute($args);
    $total = (int) $cntStmt->fetchColumn();
    $pages = max(1, (int) ceil($total / $size));
    $page = max(1, min($page, $pages));
    $offset = ($page - 1) * $size;

    $rowsSql = "SELECT d.id, d.name, d.phone, d.status, d.availability,
        COALESCE(tr.assigned_trips, 0) AS assigned_trips,
        COALESCE(tr.completed_trips, 0) AS completed_trips,
        COALESCE(tr.cancelled_trips, 0) AS cancelled_trips
        FROM drivers d
        LEFT JOIN (
            SELECT ta.driver_id,
                COUNT(*) AS assigned_trips,
                SUM(CASE WHEN b.status = 'completed' THEN 1 ELSE 0 END) AS completed_trips,
                SUM(CASE WHEN b.status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_trips
            FROM trip_assignments ta
            JOIN bookings b ON b.id = ta.booking_id
            WHERE ta.starts_at >= ? AND ta.starts_at < ?
            GROUP BY ta.driver_id
        ) tr ON tr.driver_id = d.id
        WHERE $whereSql
        ORDER BY completed_trips DESC, assigned_trips DESC, d.id DESC
        LIMIT $size OFFSET $offset";
    $rowsArgs = array_merge([$window['start_utc'], $window['end_utc']], $args);
    $rowsStmt = $db->prepare($rowsSql);
    $rowsStmt->execute($rowsArgs);

    return [
        'summary' => [
            'total'     => (int) ($summaryRow['total'] ?? 0),
            'available' => (int) ($summaryRow['available_count'] ?? 0),
            'on_trip'   => (int) ($summaryRow['on_trip_count'] ?? 0),
        ],
        'rows'    => $rowsStmt->fetchAll(PDO::FETCH_ASSOC),
        'total'   => $total,
        'page'    => $page,
        'pages'   => $pages,
    ];
}

function report_enquiry(PDO $db, array $window, array $filters, int $page = 1, int $size = 20): array
{
    $where = ['e.created_at >= ?', 'e.created_at < ?'];
    $args = [$window['start_utc'], $window['end_utc']];
    $status = (string) ($filters['status'] ?? '');
    if (in_array($status, ['new', 'contacted', 'quoted', 'converted', 'lost'], true)) {
        $where[] = 'e.status = ?';
        $args[] = $status;
    }
    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . strtr($q, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $where[] = "(e.reference LIKE ? ESCAPE '!' OR e.name LIKE ? ESCAPE '!' OR e.mobile LIKE ? ESCAPE '!')";
        array_push($args, $like, $like, $like);
    }
    $whereSql = implode(' AND ', $where);

    $stmt = $db->prepare("SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN e.status = 'new' THEN 1 ELSE 0 END) AS new_count,
        SUM(CASE WHEN e.status = 'contacted' THEN 1 ELSE 0 END) AS contacted_count,
        SUM(CASE WHEN e.status = 'quoted' THEN 1 ELSE 0 END) AS quoted_count,
        SUM(CASE WHEN e.status = 'converted' THEN 1 ELSE 0 END) AS converted_count,
        SUM(CASE WHEN e.status = 'lost' THEN 1 ELSE 0 END) AS lost_count
        FROM enquiries e WHERE $whereSql");
    $stmt->execute($args);
    $sum = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    $total = (int) ($sum['total'] ?? 0);
    $converted = (int) ($sum['converted_count'] ?? 0);
    $convRate = $total > 0 ? round(($converted / $total) * 100, 1) : 0.0;

    $srcStmt = $db->prepare("SELECT e.source, COUNT(*) AS cnt FROM enquiries e WHERE $whereSql GROUP BY e.source ORDER BY cnt DESC");
    $srcStmt->execute($args);
    $sources = $srcStmt->fetchAll(PDO::FETCH_ASSOC);

    $fuStmt = $db->prepare("SELECT COUNT(*) FROM follow_ups WHERE created_at >= ? AND created_at < ?");
    $fuStmt->execute([$window['start_utc'], $window['end_utc']]);
    $followUps = (int) $fuStmt->fetchColumn();

    $pages = max(1, (int) ceil($total / $size));
    $page = max(1, min($page, $pages));
    $offset = ($page - 1) * $size;

    $rowsStmt = $db->prepare("SELECT e.id, e.reference, e.name, e.mobile, e.source, e.service, e.status,
        e.estimated_fare, e.created_at
        FROM enquiries e WHERE $whereSql
        ORDER BY e.created_at DESC, e.id DESC
        LIMIT $size OFFSET $offset");
    $rowsStmt->execute($args);

    return [
        'summary' => [
            'total'           => $total,
            'new'             => (int) ($sum['new_count'] ?? 0),
            'contacted'       => (int) ($sum['contacted_count'] ?? 0),
            'quoted'          => (int) ($sum['quoted_count'] ?? 0),
            'converted'       => $converted,
            'lost'            => (int) ($sum['lost_count'] ?? 0),
            'conversion_rate' => $convRate,
            'follow_ups'      => $followUps,
        ],
        'sources' => $sources,
        'rows'    => $rowsStmt->fetchAll(PDO::FETCH_ASSOC),
        'total'   => $total,
        'page'    => $page,
        'pages'   => $pages,
    ];
}

function report_csv_cell($value): string
{
    $str = (string) $value;
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $str;
    }
    return $str;
}

function report_export_csv(string $type, array $headers, array $rows): void
{
    $filename = 'velocab-' . preg_replace('/[^a-z0-9_-]/', '', $type) . '-report-' . date('Ymd') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('X-Content-Type-Options: nosniff');
    $out = fopen('php://output', 'w');
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        $safe = [];
        foreach ($row as $cell) {
            $safe[] = report_csv_cell($cell);
        }
        fputcsv($out, $safe);
    }
    fclose($out);
    exit;
}
