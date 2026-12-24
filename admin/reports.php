<?php
/**
 * Operational Reports Suite (Database-Driven)
 * booking | revenue | customer | vehicle | driver | enquiry
 */
require_once __DIR__ . '/includes/admin-config.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/data/reports.php';

$report_types = [
    'booking'  => ['submenu' => 'booking-report',            'title' => 'Booking Report',              'sub' => 'Booking volume, status totals, service mix and booking records.'],
    'revenue'  => ['submenu' => 'revenue-report',            'title' => 'Revenue Report',              'sub' => 'Separates invoiced revenue, verified collections, pending payments, refunds and outstanding balances.'],
    'customer' => ['submenu' => 'customer-report',           'title' => 'Customer Report',             'sub' => 'Customer base, repeat rate, booking counts and verified collections.'],
    'vehicle'  => ['submenu' => 'vehicle-performance',       'title' => 'Vehicle Performance',         'sub' => 'Assigned trips, completed trips, recorded km and trip value per vehicle.'],
    'driver'   => ['submenu' => 'driver-performance',        'title' => 'Driver Performance',          'sub' => 'Assigned trips, completed trips, cancellations and completion rate per driver.'],
    'enquiry'  => ['submenu' => 'enquiry-conversion-report', 'title' => 'Enquiry & Conversion Report', 'sub' => 'Enquiry statuses, conversion rate, sources and follow-up count.'],
];

$type = isset($_GET['type']) && isset($report_types[$_GET['type']]) ? $_GET['type'] : 'booking';
$meta = $report_types[$type];

$active_menu    = 'reports';
$active_submenu = $meta['submenu'];
$page_heading   = $meta['title'];
$breadcrumbs    = ['Reports', $meta['title']];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

$staff     = cab_require_admin('reports.' . $meta['submenu'] . '.view');
$actor     = (int) $staff['id'];
$db        = cab_pdo();
$canExport = cab_admin_can($db, $actor, 'reports.' . $meta['submenu'] . '.export');

$window = report_date_window((string) ($_GET['from'] ?? ''), (string) ($_GET['to'] ?? ''));
$filters = [
    'status'        => trim((string) ($_GET['status'] ?? '')),
    'service'       => trim((string) ($_GET['service'] ?? '')),
    'customer_type' => trim((string) ($_GET['customer_type'] ?? '')),
    'q'             => trim((string) ($_GET['q'] ?? '')),
];
$page = max(1, (int) ($_GET['page'] ?? 1));
$isExport = (($_GET['export'] ?? '') === 'csv');
$size = $isExport ? 5000 : 20;

$tzDisplay = new DateTimeZone($window['timezone']);
$fmtUtc = static function (?string $utcVal) use ($tzDisplay): string {
    if (!$utcVal) {
        return '—';
    }
    $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $utcVal, new DateTimeZone('UTC'));
    return $dt ? $dt->setTimezone($tzDisplay)->format('Y-m-d H:i') : $utcVal;
};

if ($type === 'booking') {
    $data = report_booking($db, $window, $filters, $page, $size);
    if ($isExport) {
        if (!$canExport) {
            http_response_code(403);
            exit('Export permission required.');
        }
        $csvRows = [];
        foreach ($data['rows'] as $r) {
            $csvRows[] = [$r['reference'], $r['customer_name'], $r['customer_mobile'], $r['service'], $r['source'], $r['status'], $fmtUtc($r['starts_at']), $r['currency'], $r['payable']];
        }
        report_export_csv('booking', ['Reference', 'Customer', 'Mobile', 'Service', 'Source', 'Status', 'Pickup (' . $window['timezone'] . ')', 'Currency', 'Fare'], $csvRows);
    }
} elseif ($type === 'revenue') {
    $data = report_revenue($db, $window, $filters, $page, $size);
    if ($isExport) {
        if (!$canExport) {
            http_response_code(403);
            exit('Export permission required.');
        }
        $csvRows = [];
        foreach ($data['rows'] as $r) {
            $st = $r['reversed_at'] ? 'reversed' : $r['status'];
            $csvRows[] = [$r['booking_reference'] ?? '—', $r['customer_name'] ?? '—', $r['method'], $r['reference'] ?? '', $r['purpose'] ?? '', $st, $r['currency'], $r['amount'], $fmtUtc($r['credited_at'] ?: $r['paid_at'])];
        }
        report_export_csv('revenue', ['Booking', 'Customer', 'Method', 'Reference', 'Purpose', 'Status', 'Currency', 'Amount', 'Date (' . $window['timezone'] . ')'], $csvRows);
    }
} elseif ($type === 'customer') {
    $data = report_customer($db, $window, $filters, $page, $size);
    if ($isExport) {
        if (!$canExport) {
            http_response_code(403);
            exit('Export permission required.');
        }
        $csvRows = [];
        foreach ($data['rows'] as $r) {
            $csvRows[] = [$r['reference'], $r['name'], $r['mobile'], $r['customer_type'], $r['city_name'] ?? '—', $r['total_bookings'], $r['completed_bookings'], $r['currency'], $r['collected_amount'], $fmtUtc($r['last_trip_at'])];
        }
        report_export_csv('customer', ['Reference', 'Customer', 'Mobile', 'Type', 'City', 'Bookings', 'Completed', 'Currency', 'Verified Collected', 'Last Trip (' . $window['timezone'] . ')'], $csvRows);
    }
} elseif ($type === 'vehicle') {
    $data = report_vehicle($db, $window, $filters, $page, $size);
    if ($isExport) {
        if (!$canExport) {
            http_response_code(403);
            exit('Export permission required.');
        }
        $csvRows = [];
        foreach ($data['rows'] as $r) {
            $csvRows[] = [$r['name'], $r['registration'], $r['category_name'] ?? '—', $r['availability'], $r['assigned_trips'], $r['completed_trips'], $r['cancelled_trips'], $r['total_km'], $r['trip_revenue']];
        }
        report_export_csv('vehicle', ['Vehicle', 'Registration', 'Category', 'Availability', 'Assigned', 'Completed', 'Cancelled', 'Recorded Km', 'Completed Trip Value'], $csvRows);
    }
} elseif ($type === 'driver') {
    $data = report_driver($db, $window, $filters, $page, $size);
    if ($isExport) {
        if (!$canExport) {
            http_response_code(403);
            exit('Export permission required.');
        }
        $csvRows = [];
        foreach ($data['rows'] as $r) {
            $rate = $r['assigned_trips'] > 0 ? round(($r['completed_trips'] / $r['assigned_trips']) * 100, 1) : 0;
            $csvRows[] = [$r['name'], $r['phone'], $r['availability'], $r['assigned_trips'], $r['completed_trips'], $r['cancelled_trips'], $rate . '%'];
        }
        report_export_csv('driver', ['Driver', 'Phone', 'Availability', 'Assigned', 'Completed', 'Cancelled', 'Completion Rate'], $csvRows);
    }
} else {
    $data = report_enquiry($db, $window, $filters, $page, $size);
    if ($isExport) {
        if (!$canExport) {
            http_response_code(403);
            exit('Export permission required.');
        }
        $csvRows = [];
        foreach ($data['rows'] as $r) {
            $csvRows[] = [$r['reference'], $r['name'], $r['mobile'], $r['source'], $r['service'], $r['status'], $r['estimated_fare'] ?? '', $fmtUtc($r['created_at'])];
        }
        report_export_csv('enquiry', ['Reference', 'Name', 'Mobile', 'Source', 'Service', 'Status', 'Estimated Fare', 'Created (' . $window['timezone'] . ')'], $csvRows);
    }
}

$baseQuery = [
    'type'          => $type,
    'from'          => $window['from_local'],
    'to'            => $window['to_local'],
    'status'        => $filters['status'],
    'service'       => $filters['service'],
    'customer_type' => $filters['customer_type'],
    'q'             => $filters['q'],
];
$exportUrl = admin_page_url('reports.php?' . http_build_query(array_filter($baseQuery) + ['export' => 'csv']));
$pageUrl = static function (int $p) use ($baseQuery): string {
    return admin_page_url('reports.php?' . http_build_query(array_filter($baseQuery) + ['page' => $p]));
};

require __DIR__ . '/includes/app-header.php';
$currency = isset($site['currency_symbol']) ? $site['currency_symbol'] : '₹';
?>

<div class="mod-stack">
  <div class="mod-head b2-no-print">
    <div>
      <h1 class="mod-head__title"><?php echo e($meta['title']); ?></h1>
      <p class="mod-head__sub"><?php echo e($meta['sub']); ?> (Timezone: <?php echo e($window['timezone']); ?>)</p>
    </div>
    <div class="mod-head__actions">
      <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" onclick="window.print();"><i data-lucide="printer" aria-hidden="true"></i><span>Print</span></button>
      <?php if ($canExport): ?>
        <a href="<?php echo e($exportUrl); ?>" class="adm-btn adm-btn--primary adm-btn--sm"><i data-lucide="download" aria-hidden="true"></i><span>Export CSV</span></a>
      <?php endif; ?>
    </div>
  </div>

  <!-- Report Selector Tabs -->
  <div class="adm-tabs b2-no-print" role="navigation" aria-label="Report selector">
    <?php foreach ($report_types as $rk => $rmeta): ?>
      <?php if (!cab_admin_can($db, $actor, 'reports.' . $rmeta['submenu'] . '.view')) continue; ?>
      <a href="<?php echo e(admin_page_url('reports.php?type=' . $rk)); ?>" class="adm-tab<?php echo $type === $rk ? ' is-active' : ''; ?>"><?php echo e($rmeta['title']); ?></a>
    <?php endforeach; ?>
  </div>

  <!-- Filter Form -->
  <form method="get" action="<?php echo e(admin_page_url('reports.php')); ?>" class="adm-card b2-no-print">
    <input type="hidden" name="type" value="<?php echo e($type); ?>">
    <div class="mod-toolbar" style="border-bottom:0;flex-wrap:wrap;gap:0.65rem;">
      <div class="mod-filters" style="flex-wrap:wrap;">
        <span style="display:inline-flex;align-items:center;gap:0.35rem;">
          <label for="rep-from" style="font-size:0.8rem;font-weight:600;color:var(--adm-muted);">From</label>
          <input type="date" id="rep-from" name="from" class="mod-select" value="<?php echo e($window['from_local']); ?>">
        </span>
        <span style="display:inline-flex;align-items:center;gap:0.35rem;">
          <label for="rep-to" style="font-size:0.8rem;font-weight:600;color:var(--adm-muted);">To</label>
          <input type="date" id="rep-to" name="to" class="mod-select" value="<?php echo e($window['to_local']); ?>">
        </span>
        <?php if ($type === 'booking'): ?>
          <select name="status" class="mod-select" aria-label="Status">
            <option value="">All Statuses</option>
            <?php foreach (['new' => 'New', 'confirmed' => 'Confirmed', 'ongoing' => 'Ongoing', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $sk => $sl): ?>
              <option value="<?php echo e($sk); ?>" <?php echo $filters['status'] === $sk ? 'selected' : ''; ?>><?php echo e($sl); ?></option>
            <?php endforeach; ?>
          </select>
          <select name="service" class="mod-select" aria-label="Service">
            <option value="">All Services</option>
            <?php foreach (['one-way' => 'One Way', 'round-trip' => 'Round Trip', 'in-city' => 'In-City', 'hourly' => 'Hourly', 'airport' => 'Airport', 'driver-only' => 'Driver Only'] as $svk => $svl): ?>
              <option value="<?php echo e($svk); ?>" <?php echo $filters['service'] === $svk ? 'selected' : ''; ?>><?php echo e($svl); ?></option>
            <?php endforeach; ?>
          </select>
        <?php elseif ($type === 'revenue'): ?>
          <select name="status" class="mod-select" aria-label="Payment status">
            <option value="">All Statuses</option>
            <?php foreach (['successful' => 'Verified / Successful', 'pending' => 'Pending Verification', 'failed' => 'Failed', 'cancelled' => 'Cancelled'] as $sk => $sl): ?>
              <option value="<?php echo e($sk); ?>" <?php echo $filters['status'] === $sk ? 'selected' : ''; ?>><?php echo e($sl); ?></option>
            <?php endforeach; ?>
          </select>
        <?php elseif ($type === 'customer'): ?>
          <select name="customer_type" class="mod-select" aria-label="Customer type">
            <option value="">All Types</option>
            <option value="individual" <?php echo $filters['customer_type'] === 'individual' ? 'selected' : ''; ?>>Individual</option>
            <option value="corporate" <?php echo $filters['customer_type'] === 'corporate' ? 'selected' : ''; ?>>Corporate</option>
          </select>
        <?php elseif ($type === 'vehicle'): ?>
          <select name="status" class="mod-select" aria-label="Vehicle availability">
            <option value="">All Availability</option>
            <?php foreach (['available' => 'Available', 'assigned' => 'Assigned', 'on-trip' => 'On Trip', 'maintenance' => 'Maintenance'] as $sk => $sl): ?>
              <option value="<?php echo e($sk); ?>" <?php echo $filters['status'] === $sk ? 'selected' : ''; ?>><?php echo e($sl); ?></option>
            <?php endforeach; ?>
          </select>
        <?php elseif ($type === 'driver'): ?>
          <select name="status" class="mod-select" aria-label="Driver availability">
            <option value="">All Availability</option>
            <?php foreach (['available' => 'Available', 'assigned' => 'Assigned', 'on-trip' => 'On Trip', 'leave' => 'On Leave'] as $sk => $sl): ?>
              <option value="<?php echo e($sk); ?>" <?php echo $filters['status'] === $sk ? 'selected' : ''; ?>><?php echo e($sl); ?></option>
            <?php endforeach; ?>
          </select>
        <?php else: ?>
          <select name="status" class="mod-select" aria-label="Enquiry status">
            <option value="">All Statuses</option>
            <?php foreach (['new' => 'New', 'contacted' => 'Contacted', 'quoted' => 'Quoted', 'converted' => 'Converted', 'lost' => 'Lost'] as $sk => $sl): ?>
              <option value="<?php echo e($sk); ?>" <?php echo $filters['status'] === $sk ? 'selected' : ''; ?>><?php echo e($sl); ?></option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
        <?php if ($type !== 'revenue'): ?>
          <input type="search" name="q" class="mod-select" value="<?php echo e($filters['q']); ?>" placeholder="Search by name, mobile, or reference">
        <?php endif; ?>
      </div>
      <div class="mod-filters">
        <button type="submit" class="adm-btn adm-btn--soft adm-btn--sm">Apply</button>
        <a href="<?php echo e(admin_page_url('reports.php?type=' . $type)); ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Reset</a>
      </div>
    </div>
  </form>

  <?php if ($type === 'booking'): $s = $data['summary']; ?>
    <div class="mod-stats">
      <div class="mod-stat mod-stat--icon"><div><span class="mod-stat__label">Total Bookings</span><strong class="mod-stat__value"><?php echo (int) $s['total']; ?></strong></div><span class="mod-stat__icon"><i data-lucide="calendar-check-2" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--info"><div><span class="mod-stat__label">New / Confirmed / Ongoing</span><strong class="mod-stat__value" style="color:var(--adm-info);"><?php echo (int) ($s['new'] + $s['confirmed'] + $s['ongoing']); ?></strong></div><span class="mod-stat__icon"><i data-lucide="clock-3" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--success"><div><span class="mod-stat__label">Completed</span><strong class="mod-stat__value" style="color:var(--adm-success);"><?php echo (int) $s['completed']; ?></strong></div><span class="mod-stat__icon"><i data-lucide="check-circle-2" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--danger"><div><span class="mod-stat__label">Cancelled</span><strong class="mod-stat__value" style="color:var(--adm-danger);"><?php echo (int) $s['cancelled']; ?></strong></div><span class="mod-stat__icon"><i data-lucide="x-circle" aria-hidden="true"></i></span></div>
    </div>

    <section class="adm-card">
      <?php if (!$data['rows']): ?>
        <div class="mod-empty"><strong>No bookings found</strong><span>No bookings match the selected date range and filters.</span></div>
      <?php else: ?>
        <div class="mod-desktop-view adm-table-wrap">
          <table class="adm-table">
            <thead><tr><th>Reference</th><th>Customer</th><th>Service</th><th>Source</th><th>Pickup</th><th>Status</th><th>Fare</th></tr></thead>
            <tbody>
              <?php foreach ($data['rows'] as $r): ?>
                <tr>
                  <td><a href="<?php echo e(admin_page_url('booking-view.php?id=' . (int) $r['id'])); ?>"><strong><?php echo e($r['reference']); ?></strong></a></td>
                  <td><?php echo e($r['customer_name']); ?><br><span style="font-size:0.75rem;color:var(--adm-muted);"><?php echo e($r['customer_mobile']); ?></span></td>
                  <td><?php echo e($r['service']); ?></td>
                  <td><?php echo e($r['source']); ?></td>
                  <td><?php echo e($fmtUtc($r['starts_at'])); ?></td>
                  <td><span class="adm-badge adm-badge--neutral"><?php echo e($r['status']); ?></span></td>
                  <td><strong><?php echo e($r['currency'] . ' ' . number_format((float) $r['payable'], 2, '.', ',')); ?></strong></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="mod-mobile-view">
          <?php foreach ($data['rows'] as $r): ?>
            <article class="mod-record-card">
              <div class="mod-record-card__top"><div><div class="mod-record-card__title"><?php echo e($r['reference']); ?></div><span class="mod-record-card__sub"><?php echo e($r['customer_name']); ?> · <?php echo e($r['service']); ?></span></div><span class="adm-badge adm-badge--neutral"><?php echo e($r['status']); ?></span></div>
              <div class="mod-record-card__grid"><div><span>Pickup</span><strong><?php echo e($fmtUtc($r['starts_at'])); ?></strong></div><div><span>Fare</span><strong><?php echo e($r['currency'] . ' ' . number_format((float) $r['payable'], 2, '.', ',')); ?></strong></div></div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

  <?php elseif ($type === 'revenue'): ?>
    <div class="mod-stats">
      <div class="mod-stat mod-stat--icon"><div><span class="mod-stat__label">Invoiced Revenue (Active)</span><strong class="mod-stat__value"><?php echo e(report_format_currency_map($data['invoiced'])); ?></strong></div><span class="mod-stat__icon"><i data-lucide="file-text" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--success"><div><span class="mod-stat__label">Verified Collections</span><strong class="mod-stat__value" style="color:var(--adm-success);"><?php echo e(report_format_currency_map($data['collected'])); ?></strong></div><span class="mod-stat__icon"><i data-lucide="wallet" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--danger"><div><span class="mod-stat__label">Processed Refunds</span><strong class="mod-stat__value" style="color:var(--adm-danger);"><?php echo e(report_format_currency_map($data['refunds'])); ?></strong></div><span class="mod-stat__icon"><i data-lucide="rotate-ccw" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--warning"><div><span class="mod-stat__label">Outstanding (Current)</span><strong class="mod-stat__value" style="color:var(--adm-warning);"><?php echo e(report_format_currency_map($data['outstanding'])); ?></strong></div><span class="mod-stat__icon"><i data-lucide="alert-circle" aria-hidden="true"></i></span></div>
    </div>

    <div class="adm-alert adm-alert--info">
      <i data-lucide="info" aria-hidden="true"></i>
      <span>Pending payments (<?php echo e(report_format_currency_map($data['pending_payments'])); ?>) are excluded from Verified Collections. Corporate allocations, driver cash deposits and vendor settlements are not double-counted as customer revenue.</span>
    </div>

    <?php if ($data['methods']): ?>
      <section class="adm-card">
        <div class="adm-card__header"><h2 class="adm-card__title">Verified Collections by Payment Method</h2></div>
        <div class="adm-table-wrap">
          <table class="adm-table">
            <thead><tr><th>Method</th><th>Currency</th><th>Count</th><th>Amount</th></tr></thead>
            <tbody>
              <?php foreach ($data['methods'] as $m): ?>
                <tr>
                  <td><strong><?php echo e($m['method']); ?></strong></td>
                  <td><?php echo e($m['currency']); ?></td>
                  <td><?php echo (int) $m['cnt']; ?></td>
                  <td><strong><?php echo e(billing_amount((int) round((float) $m['amount']), $m['currency'])); ?></strong></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php endif; ?>

    <section class="adm-card">
      <div class="adm-card__header"><h2 class="adm-card__title">Payment Records</h2></div>
      <?php if (!$data['rows']): ?>
        <div class="mod-empty"><strong>No payment records found</strong><span>No payments match the selected date range and status.</span></div>
      <?php else: ?>
        <div class="mod-desktop-view adm-table-wrap">
          <table class="adm-table">
            <thead><tr><th>Booking</th><th>Customer</th><th>Method</th><th>Reference</th><th>Status</th><th>Date</th><th>Amount</th></tr></thead>
            <tbody>
              <?php foreach ($data['rows'] as $r): $st = $r['reversed_at'] ? 'reversed' : $r['status']; ?>
                <tr>
                  <td><?php echo e($r['booking_reference'] ?? '—'); ?></td>
                  <td><?php echo e($r['customer_name'] ?? '—'); ?></td>
                  <td><?php echo e($r['method']); ?></td>
                  <td><?php echo e($r['reference'] ?: '—'); ?></td>
                  <td><span class="adm-badge adm-badge--<?php echo $st === 'successful' ? 'success' : ($st === 'pending' ? 'warning' : 'neutral'); ?>"><?php echo e($st); ?></span></td>
                  <td><?php echo e($fmtUtc($r['credited_at'] ?: $r['paid_at'])); ?></td>
                  <td><strong><?php echo e($r['currency'] . ' ' . number_format((float) $r['amount'], 2, '.', ',')); ?></strong></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="mod-mobile-view">
          <?php foreach ($data['rows'] as $r): $st = $r['reversed_at'] ? 'reversed' : $r['status']; ?>
            <article class="mod-record-card">
              <div class="mod-record-card__top"><div><div class="mod-record-card__title"><?php echo e($r['booking_reference'] ?? '—'); ?></div><span class="mod-record-card__sub"><?php echo e($r['customer_name'] ?? '—'); ?> · <?php echo e($r['method']); ?></span></div><span class="adm-badge adm-badge--neutral"><?php echo e($st); ?></span></div>
              <div class="mod-record-card__grid"><div><span>Date</span><strong><?php echo e($fmtUtc($r['credited_at'] ?: $r['paid_at'])); ?></strong></div><div><span>Amount</span><strong><?php echo e($r['currency'] . ' ' . number_format((float) $r['amount'], 2, '.', ',')); ?></strong></div></div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

  <?php elseif ($type === 'customer'): $s = $data['summary']; ?>
    <div class="mod-stats">
      <div class="mod-stat mod-stat--icon"><div><span class="mod-stat__label">Total Customers</span><strong class="mod-stat__value"><?php echo (int) $s['total_customers']; ?></strong></div><span class="mod-stat__icon"><i data-lucide="users" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--success"><div><span class="mod-stat__label">Returning Riders (2+ trips)</span><strong class="mod-stat__value"><?php echo (int) $s['returning_customers']; ?></strong></div><span class="mod-stat__icon"><i data-lucide="repeat" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--accent"><div><span class="mod-stat__label">Repeat Rate</span><strong class="mod-stat__value"><?php echo e(number_format($s['repeat_rate'], 1)); ?>%</strong></div><span class="mod-stat__icon"><i data-lucide="percent" aria-hidden="true"></i></span></div>
    </div>

    <section class="adm-card">
      <?php if (!$data['rows']): ?>
        <div class="mod-empty"><strong>No customers found</strong><span>No customer records match the selected filters.</span></div>
      <?php else: ?>
        <div class="mod-desktop-view adm-table-wrap">
          <table class="adm-table">
            <thead><tr><th>Customer</th><th>Type</th><th>City</th><th>Bookings (Range)</th><th>Completed</th><th>Verified Collected</th><th>Last Trip</th></tr></thead>
            <tbody>
              <?php foreach ($data['rows'] as $r): ?>
                <tr>
                  <td><a href="<?php echo e(admin_page_url('customer-view.php?id=' . (int) $r['id'])); ?>"><strong><?php echo e($r['name']); ?></strong></a><br><span style="font-size:0.75rem;color:var(--adm-muted);"><?php echo e($r['mobile']); ?></span></td>
                  <td><?php echo e($r['customer_type']); ?></td>
                  <td><?php echo e($r['city_name'] ?: '—'); ?></td>
                  <td><?php echo (int) $r['total_bookings']; ?></td>
                  <td><?php echo (int) $r['completed_bookings']; ?></td>
                  <td><strong><?php echo e($r['currency'] . ' ' . number_format((float) $r['collected_amount'], 2, '.', ',')); ?></strong></td>
                  <td><?php echo e($fmtUtc($r['last_trip_at'])); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="mod-mobile-view">
          <?php foreach ($data['rows'] as $r): ?>
            <article class="mod-record-card">
              <div class="mod-record-card__top"><div><div class="mod-record-card__title"><?php echo e($r['name']); ?></div><span class="mod-record-card__sub"><?php echo e($r['customer_type']); ?> · <?php echo e($r['city_name'] ?: '—'); ?></span></div><span class="adm-badge adm-badge--neutral"><?php echo (int) $r['total_bookings']; ?> trips</span></div>
              <div class="mod-record-card__grid"><div><span>Collected</span><strong><?php echo e($r['currency'] . ' ' . number_format((float) $r['collected_amount'], 2, '.', ',')); ?></strong></div><div><span>Last Trip</span><strong><?php echo e($fmtUtc($r['last_trip_at'])); ?></strong></div></div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

  <?php elseif ($type === 'vehicle'): $s = $data['summary']; ?>
    <div class="mod-stats">
      <div class="mod-stat mod-stat--icon"><div><span class="mod-stat__label">Active Vehicles</span><strong class="mod-stat__value"><?php echo (int) $s['total']; ?></strong></div><span class="mod-stat__icon"><i data-lucide="car" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--success"><div><span class="mod-stat__label">Available</span><strong class="mod-stat__value"><?php echo (int) $s['available']; ?></strong></div><span class="mod-stat__icon"><i data-lucide="check-circle-2" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--info"><div><span class="mod-stat__label">On Trip</span><strong class="mod-stat__value"><?php echo (int) $s['on_trip']; ?></strong></div><span class="mod-stat__icon"><i data-lucide="navigation" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--warning"><div><span class="mod-stat__label">Maintenance</span><strong class="mod-stat__value"><?php echo (int) $s['maintenance']; ?></strong></div><span class="mod-stat__icon"><i data-lucide="wrench" aria-hidden="true"></i></span></div>
    </div>

    <section class="adm-card">
      <?php if (!$data['rows']): ?>
        <div class="mod-empty"><strong>No vehicles found</strong><span>No vehicles match the selected filters.</span></div>
      <?php else: ?>
        <div class="mod-desktop-view adm-table-wrap">
          <table class="adm-table">
            <thead><tr><th>Vehicle</th><th>Category</th><th>Availability</th><th>Assigned</th><th>Completed</th><th>Cancelled</th><th>Recorded Km</th><th>Completed Trip Value</th></tr></thead>
            <tbody>
              <?php foreach ($data['rows'] as $r): ?>
                <tr>
                  <td><strong><?php echo e($r['name']); ?></strong><br><span style="font-size:0.75rem;color:var(--adm-muted);"><?php echo e($r['registration']); ?></span></td>
                  <td><?php echo e($r['category_name'] ?: '—'); ?></td>
                  <td><span class="adm-badge adm-badge--neutral"><?php echo e($r['availability']); ?></span></td>
                  <td><?php echo (int) $r['assigned_trips']; ?></td>
                  <td><?php echo (int) $r['completed_trips']; ?></td>
                  <td><?php echo (int) $r['cancelled_trips']; ?></td>
                  <td><?php echo number_format((float) $r['total_km'], 1); ?> km</td>
                  <td><strong><?php echo e($currency . number_format((float) $r['trip_revenue'], 2, '.', ',')); ?></strong></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="mod-mobile-view">
          <?php foreach ($data['rows'] as $r): ?>
            <article class="mod-record-card">
              <div class="mod-record-card__top"><div><div class="mod-record-card__title"><?php echo e($r['name']); ?></div><span class="mod-record-card__sub"><?php echo e($r['registration']); ?> · <?php echo e($r['availability']); ?></span></div><span class="adm-badge adm-badge--neutral"><?php echo (int) $r['completed_trips']; ?> done</span></div>
              <div class="mod-record-card__grid"><div><span>Km</span><strong><?php echo number_format((float) $r['total_km'], 1); ?> km</strong></div><div><span>Value</span><strong><?php echo e($currency . number_format((float) $r['trip_revenue'], 2, '.', ',')); ?></strong></div></div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

  <?php elseif ($type === 'driver'): $s = $data['summary']; ?>
    <div class="mod-stats">
      <div class="mod-stat mod-stat--icon"><div><span class="mod-stat__label">Active Drivers</span><strong class="mod-stat__value"><?php echo (int) $s['total']; ?></strong></div><span class="mod-stat__icon"><i data-lucide="user-check" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--success"><div><span class="mod-stat__label">Available</span><strong class="mod-stat__value"><?php echo (int) $s['available']; ?></strong></div><span class="mod-stat__icon"><i data-lucide="check-circle-2" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--info"><div><span class="mod-stat__label">On Trip</span><strong class="mod-stat__value"><?php echo (int) $s['on_trip']; ?></strong></div><span class="mod-stat__icon"><i data-lucide="navigation" aria-hidden="true"></i></span></div>
    </div>

    <section class="adm-card">
      <?php if (!$data['rows']): ?>
        <div class="mod-empty"><strong>No drivers found</strong><span>No drivers match the selected filters.</span></div>
      <?php else: ?>
        <div class="mod-desktop-view adm-table-wrap">
          <table class="adm-table">
            <thead><tr><th>Driver</th><th>Phone</th><th>Availability</th><th>Assigned</th><th>Completed</th><th>Cancelled</th><th>Completion Rate</th></tr></thead>
            <tbody>
              <?php foreach ($data['rows'] as $r): $rate = $r['assigned_trips'] > 0 ? round(($r['completed_trips'] / $r['assigned_trips']) * 100, 1) : 0; ?>
                <tr>
                  <td><strong><?php echo e($r['name']); ?></strong></td>
                  <td><?php echo e($r['phone']); ?></td>
                  <td><span class="adm-badge adm-badge--neutral"><?php echo e($r['availability']); ?></span></td>
                  <td><?php echo (int) $r['assigned_trips']; ?></td>
                  <td><?php echo (int) $r['completed_trips']; ?></td>
                  <td><?php echo (int) $r['cancelled_trips']; ?></td>
                  <td><strong><?php echo e(number_format($rate, 1)); ?>%</strong></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="mod-mobile-view">
          <?php foreach ($data['rows'] as $r): $rate = $r['assigned_trips'] > 0 ? round(($r['completed_trips'] / $r['assigned_trips']) * 100, 1) : 0; ?>
            <article class="mod-record-card">
              <div class="mod-record-card__top"><div><div class="mod-record-card__title"><?php echo e($r['name']); ?></div><span class="mod-record-card__sub"><?php echo e($r['availability']); ?> · <?php echo e($r['phone']); ?></span></div><span class="adm-badge adm-badge--neutral"><?php echo e(number_format($rate, 1)); ?>%</span></div>
              <div class="mod-record-card__grid"><div><span>Completed</span><strong><?php echo (int) $r['completed_trips']; ?> / <?php echo (int) $r['assigned_trips']; ?></strong></div><div><span>Cancelled</span><strong><?php echo (int) $r['cancelled_trips']; ?></strong></div></div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

  <?php else: $s = $data['summary']; ?>
    <div class="mod-stats">
      <div class="mod-stat mod-stat--icon"><div><span class="mod-stat__label">Total Enquiries</span><strong class="mod-stat__value"><?php echo (int) $s['total']; ?></strong></div><span class="mod-stat__icon"><i data-lucide="inbox" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--warning"><div><span class="mod-stat__label">Quoted</span><strong class="mod-stat__value"><?php echo (int) $s['quoted']; ?></strong></div><span class="mod-stat__icon"><i data-lucide="file-text" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--success"><div><span class="mod-stat__label">Converted</span><strong class="mod-stat__value"><?php echo (int) $s['converted']; ?></strong></div><span class="mod-stat__icon"><i data-lucide="check-circle-2" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--accent"><div><span class="mod-stat__label">Conversion Rate</span><strong class="mod-stat__value"><?php echo e(number_format($s['conversion_rate'], 1)); ?>%</strong></div><span class="mod-stat__icon"><i data-lucide="trending-up" aria-hidden="true"></i></span></div>
    </div>

    <section class="adm-card">
      <div class="adm-card__header"><h2 class="adm-card__title">Enquiry Records (Follow-ups in range: <?php echo (int) $s['follow_ups']; ?>)</h2></div>
      <?php if (!$data['rows']): ?>
        <div class="mod-empty"><strong>No enquiries found</strong><span>No enquiries match the selected date range and filters.</span></div>
      <?php else: ?>
        <div class="mod-desktop-view adm-table-wrap">
          <table class="adm-table">
            <thead><tr><th>Reference</th><th>Name</th><th>Source</th><th>Service</th><th>Status</th><th>Est. Fare</th><th>Created</th></tr></thead>
            <tbody>
              <?php foreach ($data['rows'] as $r): ?>
                <tr>
                  <td><strong><?php echo e($r['reference']); ?></strong></td>
                  <td><?php echo e($r['name']); ?><br><span style="font-size:0.75rem;color:var(--adm-muted);"><?php echo e($r['mobile']); ?></span></td>
                  <td><?php echo e($r['source']); ?></td>
                  <td><?php echo e($r['service']); ?></td>
                  <td><span class="adm-badge adm-badge--neutral"><?php echo e($r['status']); ?></span></td>
                  <td><?php echo $r['estimated_fare'] !== null ? e($currency . number_format((float) $r['estimated_fare'], 2, '.', ',')) : '—'; ?></td>
                  <td><?php echo e($fmtUtc($r['created_at'])); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="mod-mobile-view">
          <?php foreach ($data['rows'] as $r): ?>
            <article class="mod-record-card">
              <div class="mod-record-card__top"><div><div class="mod-record-card__title"><?php echo e($r['reference']); ?></div><span class="mod-record-card__sub"><?php echo e($r['name']); ?> · <?php echo e($r['source']); ?></span></div><span class="adm-badge adm-badge--neutral"><?php echo e($r['status']); ?></span></div>
              <div class="mod-record-card__grid"><div><span>Service</span><strong><?php echo e($r['service']); ?></strong></div><div><span>Created</span><strong><?php echo e($fmtUtc($r['created_at'])); ?></strong></div></div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <?php if ($data['total'] > 0): ?>
    <div class="adm-card b2-no-print">
      <div class="mod-pagination" style="border-top:0;">
        <span>Showing page <?php echo (int) $data['page']; ?> of <?php echo (int) $data['pages']; ?> (<?php echo (int) $data['total']; ?> records)</span>
        <div class="mod-pagination__btns">
          <?php if ($data['page'] > 1): ?>
            <a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?php echo e($pageUrl($data['page'] - 1)); ?>">Previous</a>
          <?php endif; ?>
          <?php if ($data['page'] < $data['pages']): ?>
            <a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?php echo e($pageUrl($data['page'] + 1)); ?>">Next</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
