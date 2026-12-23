<?php
/**
 * Business Reports Suite (Modern Varied Visualizations + Full DataTables)
 * booking | revenue | customer | vehicle | driver | enquiry
 */
require_once __DIR__ . '/includes/batch2-data.php';

$report_types = [
    'booking'  => ['submenu' => 'booking-report',            'title' => 'Booking Report',              'sub' => 'Volume, service mix, booking sources and route trends (illustrative demo data).'],
    'revenue'  => ['submenu' => 'revenue-report',            'title' => 'Revenue Report',              'sub' => 'Gross value, discounts, collections and payment method mix (illustrative).'],
    'customer' => ['submenu' => 'customer-report',           'title' => 'Customer Report',             'sub' => 'New vs returning customers, repeat rate and spending breakdown.'],
    'vehicle'  => ['submenu' => 'vehicle-performance',       'title' => 'Vehicle Performance',         'sub' => 'Trips, distance, utilization & maintenance days (no GPS telemetry).'],
    'driver'   => ['submenu' => 'driver-performance',        'title' => 'Driver Performance',          'sub' => 'Completed trips, completion rates and sample rating placeholders.'],
    'enquiry'  => ['submenu' => 'enquiry-conversion-report', 'title' => 'Enquiry & Conversion Report', 'sub' => 'Tapered conversion funnel, source performance and follow-up overview.'],
];

$type = isset($_GET['type']) && isset($report_types[$_GET['type']]) ? $_GET['type'] : 'booking';
$meta = $report_types[$type];

$active_menu    = 'reports';
$active_submenu = $meta['submenu'];
$page_heading   = $meta['title'];
$breadcrumbs    = ['Reports', $meta['title']];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
$currency = isset($site['currency_symbol']) ? $site['currency_symbol'] : '₹';

/**
 * Helper to render a crisp inline SVG donut chart with zero external libs.
 */
function render_donut_svg(array $items, string $center_val, string $center_lbl): string
{
    $r = 64;
    $c = 2 * M_PI * $r;
    $offset = 0;
    $arcs = '';
    $legend = '';
    foreach ($items as $it) {
        $frac = $it[1] / 100;
        $dash = $frac * $c;
        $arcs .= '<circle cx="86" cy="86" r="' . $r . '" fill="none" stroke="' . e($it[2]) . '" stroke-width="20" stroke-dasharray="' . number_format($dash, 2, '.', '') . ' ' . number_format($c, 2, '.', '') . '" stroke-dashoffset="' . number_format(-$offset, 2, '.', '') . '"/>';
        $offset += $dash;
        $legend .= '<div class="vz-legend-row"><span class="vz-legend-row__left"><span class="vz-swatch" style="background:' . e($it[2]) . ';"></span><span>' . e($it[0]) . '</span></span><strong>' . (int) $it[1] . '%</strong></div>';
    }
    return '<div class="vz-donut-layout">'
        . '<div class="vz-donut-box"><svg viewBox="0 0 172 172" width="172" height="172" style="transform:rotate(-90deg);" role="img" aria-label="' . e($center_lbl) . '">'
        . '<circle cx="86" cy="86" r="' . $r . '" fill="none" stroke="#ECF1F0" stroke-width="20"/>' . $arcs . '</svg>'
        . '<div class="vz-donut-center"><strong>' . e($center_val) . '</strong><span>' . e($center_lbl) . '</span></div></div>'
        . '<div class="vz-legend-grid">' . $legend . '</div></div>';
}
?>

<div class="mod-stack">
  <div class="mod-head b2-no-print">
    <div>
      <h1 class="mod-head__title"><?php echo e($meta['title']); ?></h1>
      <p class="mod-head__sub"><?php echo e($meta['sub']); ?></p>
    </div>
    <div class="mod-head__actions">
      <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" onclick="window.print();"><i data-lucide="printer" aria-hidden="true"></i><span>Print</span></button>
      <button type="button" class="adm-btn adm-btn--soft adm-btn--sm" data-demo-action="Export CSV / Excel" data-demo-detail="Production exports will generate server-side from live database queries.">CSV / Excel</button>
      <button type="button" class="adm-btn adm-btn--primary adm-btn--sm" data-demo-action="Export PDF" data-demo-detail="Server-side PDF generation is not connected in this UI-only preview.">PDF Preview</button>
    </div>
  </div>

  <!-- Report Selector Tabs -->
  <div class="adm-tabs b2-no-print" role="navigation" aria-label="Report selector">
    <?php foreach ($report_types as $rk => $rmeta): ?>
    <a href="<?php echo e(admin_page_url('reports.php?type=' . $rk)); ?>" class="adm-tab<?php echo $type === $rk ? ' is-active' : ''; ?>"><?php echo e($rmeta['title']); ?></a>
    <?php endforeach; ?>
  </div>

  <!-- Consistent Date Range Filter Toolbar -->
  <div class="adm-card b2-no-print">
    <div class="mod-toolbar" style="border-bottom:0;">
      <div class="mod-filters">
        <span style="display:inline-flex;align-items:center;gap:0.45rem;">
          <label for="rep-from" style="font-size:0.8rem;font-weight:600;color:var(--adm-muted);">From</label>
          <input type="date" id="rep-from" name="rep_from" class="mod-select" value="2026-12-01">
        </span>
        <span style="display:inline-flex;align-items:center;gap:0.45rem;">
          <label for="rep-to" style="font-size:0.8rem;font-weight:600;color:var(--adm-muted);">To</label>
          <input type="date" id="rep-to" name="rep_to" class="mod-select" value="2026-12-23">
        </span>
      </div>
      <div class="mod-filters">
        <button type="button" class="adm-btn adm-btn--soft adm-btn--sm" data-demo-action="Apply Report Range" data-demo-detail="Showing illustrative December 2026 sample metrics.">Apply</button>
        <a href="<?php echo e(admin_page_url('reports.php?type=' . $type)); ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Reset</a>
      </div>
    </div>
  </div>

  <?php if ($type === 'booking'): ?>
    <div class="mod-stats">
      <div class="mod-stat mod-stat--icon"><div><span class="mod-stat__label">Total Bookings</span><strong class="mod-stat__value"><?php echo count($mod_bookings); ?></strong></div><span class="mod-stat__icon"><i data-lucide="calendar-check-2" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--info"><div><span class="mod-stat__label">Pending / Active</span><strong class="mod-stat__value" style="color:var(--adm-info);">8</strong></div><span class="mod-stat__icon"><i data-lucide="clock-3" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--success"><div><span class="mod-stat__label">Completed</span><strong class="mod-stat__value" style="color:var(--adm-success);">2</strong></div><span class="mod-stat__icon"><i data-lucide="check-circle-2" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--danger"><div><span class="mod-stat__label">Cancelled</span><strong class="mod-stat__value" style="color:var(--adm-danger);">1</strong></div><span class="mod-stat__icon"><i data-lucide="x-circle" aria-hidden="true"></i></span></div>
    </div>

    <div class="mod-form-grid">
      <!-- Vertical Column Bar Chart: Service-Wise Distribution -->
      <section class="adm-card">
        <div class="adm-card__header"><div><h2 class="adm-card__title">Service-Wise Distribution</h2><p class="adm-card__subtitle">Share by booking mode (column chart)</p></div></div>
        <div class="adm-card__body">
          <?php $svc_bars = [['One Way',32,'#0B2B2E'],['Airport',25,'#C85A17'],['Round Trip',18,'#144448'],['Hourly',15,'#0F766E'],['In-City',10,'#0E7490']]; ?>
          <div class="vz-vbar-wrap">
            <?php foreach ($svc_bars as $sb): ?>
            <div class="vz-vbar-col" title="<?php echo e($sb[0] . ': ' . $sb[1] . '%'); ?>">
              <span class="vz-vbar-val"><?php echo (int) $sb[1]; ?>%</span>
              <div class="vz-vbar-fill" style="height:<?php echo (int) round(($sb[1] / 35) * 100); ?>%;background:<?php echo e($sb[2]); ?>;"></div>
            </div>
            <?php endforeach; ?>
          </div>
          <div class="vz-vbar-labels">
            <?php foreach ($svc_bars as $sb): ?><span><?php echo e($sb[0]); ?></span><?php endforeach; ?>
          </div>
        </div>
      </section>

      <!-- Donut Chart: Booking Sources -->
      <section class="adm-card">
        <div class="adm-card__header"><div><h2 class="adm-card__title">Booking Sources</h2><p class="adm-card__subtitle">Channel share (donut chart)</p></div></div>
        <div class="adm-card__body">
          <?php echo render_donut_svg([['Website',54,'#0B2B2E'],['WhatsApp',28,'#0F766E'],['Phone',18,'#C85A17']], count($mod_bookings), 'Sample Trips'); ?>
        </div>
      </section>
    </div>

    <!-- Segmented Distribution Bar: Status Breakdown -->
    <section class="adm-card">
      <div class="adm-card__header"><div><h2 class="adm-card__title">Booking Status Breakdown</h2><p class="adm-card__subtitle">Proportional overview across active states</p></div></div>
      <div class="adm-card__body">
        <div class="vz-seg-bar" role="img" aria-label="Booking status segmented breakdown">
          <div class="vz-seg-piece" style="width:27%;background:#D97706;" title="Pending: 3"></div>
          <div class="vz-seg-piece" style="width:27%;background:#0E7490;" title="Confirmed / Upcoming: 3"></div>
          <div class="vz-seg-piece" style="width:18%;background:#144448;" title="Ongoing: 2"></div>
          <div class="vz-seg-piece" style="width:18%;background:#0F766E;" title="Completed: 2"></div>
          <div class="vz-seg-piece" style="width:10%;background:#BE123C;" title="Cancelled: 1"></div>
        </div>
        <div class="vz-seg-legend">
          <span class="vz-legend-row__left"><span class="vz-swatch" style="background:#D97706;"></span>Pending (3)</span>
          <span class="vz-legend-row__left"><span class="vz-swatch" style="background:#0E7490;"></span>Confirmed / Upcoming (3)</span>
          <span class="vz-legend-row__left"><span class="vz-swatch" style="background:#144448;"></span>Ongoing (2)</span>
          <span class="vz-legend-row__left"><span class="vz-swatch" style="background:#0F766E;"></span>Completed (2)</span>
          <span class="vz-legend-row__left"><span class="vz-swatch" style="background:#BE123C;"></span>Cancelled (1)</span>
        </div>
      </div>
    </section>

  <?php elseif ($type === 'revenue'): ?>
    <div class="mod-stats">
      <div class="mod-stat mod-stat--icon"><div><span class="mod-stat__label">Gross Booking Value</span><strong class="mod-stat__value">₹28,830</strong></div><span class="mod-stat__icon"><i data-lucide="indian-rupee" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--accent"><div><span class="mod-stat__label">Discounts</span><strong class="mod-stat__value" style="color:var(--adm-accent);">-₹300</strong></div><span class="mod-stat__icon"><i data-lucide="tag" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--success"><div><span class="mod-stat__label">Collected</span><strong class="mod-stat__value" style="color:var(--adm-success);">₹12,300</strong></div><span class="mod-stat__icon"><i data-lucide="wallet" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--warning"><div><span class="mod-stat__label">Outstanding</span><strong class="mod-stat__value" style="color:var(--adm-warning);">₹12,480</strong></div><span class="mod-stat__icon"><i data-lucide="alert-circle" aria-hidden="true"></i></span></div>
    </div>

    <div class="mod-form-grid">
      <section class="adm-card">
        <div class="adm-card__header"><div><h2 class="adm-card__title">Payment Method Distribution</h2><p class="adm-card__subtitle">Share by channel (donut chart)</p></div></div>
        <div class="adm-card__body">
          <?php echo render_donut_svg([['UPI',48,'#0B2B2E'],['Card / Gateway',34,'#C85A17'],['Bank Transfer',11,'#144448'],['Cash',7,'#0F766E']], '₹12.3k', 'Collected'); ?>
        </div>
      </section>

      <section class="adm-card">
        <div class="adm-card__header"><div><h2 class="adm-card__title">Collection vs Balance</h2><p class="adm-card__subtitle">Segmented financial snapshot</p></div></div>
        <div class="adm-card__body mod-stack">
          <div class="vz-seg-bar">
            <div class="vz-seg-piece" style="width:43%;background:#0F766E;" title="Collected: ₹12,300"></div>
            <div class="vz-seg-piece" style="width:44%;background:#D97706;" title="Outstanding: ₹12,480"></div>
            <div class="vz-seg-piece" style="width:13%;background:#BE123C;" title="Refunded: ₹3,600"></div>
          </div>
          <div class="vz-legend-grid" style="max-width:none;">
            <div class="vz-legend-row"><span class="vz-legend-row__left"><span class="vz-swatch" style="background:#0F766E;"></span>Collected</span><strong>₹12,300 (43%)</strong></div>
            <div class="vz-legend-row"><span class="vz-legend-row__left"><span class="vz-swatch" style="background:#D97706;"></span>Outstanding</span><strong>₹12,480 (44%)</strong></div>
            <div class="vz-legend-row"><span class="vz-legend-row__left"><span class="vz-swatch" style="background:#BE123C;"></span>Refunded</span><strong>₹3,600 (13%)</strong></div>
          </div>
        </div>
      </section>
    </div>

  <?php elseif ($type === 'customer'): ?>
    <div class="mod-stats">
      <div class="mod-stat mod-stat--icon"><div><span class="mod-stat__label">Total Customers</span><strong class="mod-stat__value"><?php echo count($mod_customers); ?></strong></div><span class="mod-stat__icon"><i data-lucide="users" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--success"><div><span class="mod-stat__label">Returning Riders</span><strong class="mod-stat__value">6</strong></div><span class="mod-stat__icon"><i data-lucide="repeat" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--accent"><div><span class="mod-stat__label">Repeat Rate</span><strong class="mod-stat__value">75%</strong></div><span class="mod-stat__icon"><i data-lucide="percent" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--info"><div><span class="mod-stat__label">Avg. Spend</span><strong class="mod-stat__value">₹21,406</strong></div><span class="mod-stat__icon"><i data-lucide="indian-rupee" aria-hidden="true"></i></span></div>
    </div>

    <section class="adm-card" data-list-root>
      <div class="mod-toolbar">
        <div class="mod-search"><i data-lucide="search" aria-hidden="true"></i><input type="search" id="rcust-search" name="rcust_search" data-list-search placeholder="Search customer or city..."></div>
        <div class="mod-filters">
          <select id="rcust-city" name="rcust_city" class="mod-select" data-list-filter="city"><option value="all">All Cities</option><option value="Mumbai">Mumbai</option><option value="Pune">Pune</option><option value="Thane">Thane</option></select>
        </div>
      </div>
      <div class="mod-desktop-view adm-table-wrap">
        <table class="adm-table">
          <thead><tr><th class="mod-sortable" data-sort-col>Customer</th><th class="mod-sortable" data-sort-col>City</th><th class="mod-sortable" data-sort-col>Bookings</th><th class="mod-sortable" data-sort-col>Illustrative Spend</th><th>Last Trip</th></tr></thead>
          <tbody>
            <?php foreach ($mod_customers as $c): ?>
            <tr data-list-item data-uid="<?php echo e($c['id']); ?>" data-city="<?php echo e($c['city']); ?>">
              <td><strong><?php echo e($c['name']); ?></strong></td>
              <td><?php echo e($c['city']); ?></td>
              <td><?php echo (int) $c['bookings']; ?></td>
              <td><strong><?php echo e($currency . number_format($c['spend'], 0, '.', ',')); ?></strong></td>
              <td><?php echo e($c['last_trip']); ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="mod-mobile-view">
        <?php foreach ($mod_customers as $c): ?>
        <article class="mod-record-card" data-list-item data-uid="<?php echo e($c['id']); ?>" data-city="<?php echo e($c['city']); ?>">
          <div class="mod-record-card__top"><div><div class="mod-record-card__title"><?php echo e($c['name']); ?></div><span class="mod-record-card__sub"><?php echo e($c['city']); ?></span></div><span class="adm-badge adm-badge--neutral"><?php echo (int) $c['bookings']; ?> trips</span></div>
          <div class="mod-record-card__grid"><div><span>Spend</span><strong><?php echo e($currency . number_format($c['spend'], 0, '.', ',')); ?></strong></div><div><span>Last Trip</span><strong><?php echo e($c['last_trip']); ?></strong></div></div>
        </article>
        <?php endforeach; ?>
      </div>
      <div class="mod-empty" data-list-empty hidden><strong>No customers match</strong></div>
      <div class="mod-pagination"><span data-list-count></span><div class="mod-pagination__btns"></div></div>
    </section>

  <?php elseif ($type === 'vehicle'): ?>
    <section class="adm-card" data-list-root>
      <div class="mod-toolbar">
        <div class="mod-search"><i data-lucide="search" aria-hidden="true"></i><input type="search" id="rveh-search" name="rveh_search" data-list-search placeholder="Search vehicle or registration..."></div>
      </div>
      <div class="mod-desktop-view adm-table-wrap">
        <table class="adm-table">
          <thead><tr><th class="mod-sortable" data-sort-col>Vehicle</th><th class="mod-sortable" data-sort-col>Assigned</th><th class="mod-sortable" data-sort-col>Completed</th><th class="mod-sortable" data-sort-col>Est. Km</th><th class="mod-sortable" data-sort-col>Revenue</th><th>Utilization</th><th>Maint. Days</th></tr></thead>
          <tbody>
            <?php foreach ($b2_vehicle_perf as $vp): ?>
            <tr data-list-item data-uid="<?php echo e($vp['reg']); ?>">
              <td><strong><?php echo e($vp['name']); ?></strong><br><span style="font-size:0.75rem;color:var(--adm-muted);"><?php echo e($vp['reg']); ?></span></td>
              <td><?php echo (int) $vp['assigned']; ?></td>
              <td><?php echo (int) $vp['completed']; ?></td>
              <td><?php echo number_format($vp['km']); ?> km</td>
              <td><strong><?php echo e($currency . number_format($vp['revenue'], 0, '.', ',')); ?></strong></td>
              <td style="min-width:130px;">
                <div style="display:flex;align-items:center;gap:0.5rem;">
                  <div class="adm-progress" style="flex:1 1 auto;"><div class="adm-progress__bar <?php echo $vp['util'] >= 70 ? 'adm-progress__bar--success' : 'adm-progress__bar--warning'; ?>" style="width:<?php echo (int) $vp['util']; ?>%;"></div></div>
                  <strong style="font-size:0.78rem;"><?php echo (int) $vp['util']; ?>%</strong>
                </div>
              </td>
              <td><?php echo (int) $vp['maint']; ?> d</td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="mod-mobile-view">
        <?php foreach ($b2_vehicle_perf as $vp): ?>
        <article class="mod-record-card" data-list-item data-uid="<?php echo e($vp['reg']); ?>">
          <div class="mod-record-card__top"><div><div class="mod-record-card__title"><?php echo e($vp['name']); ?></div><span class="mod-record-card__sub"><?php echo e($vp['reg']); ?></span></div><span class="adm-badge adm-badge--<?php echo $vp['util'] >= 70 ? 'success' : 'warning'; ?>"><?php echo (int) $vp['util']; ?>% util</span></div>
          <div class="mod-record-card__grid"><div><span>Completed</span><strong><?php echo (int) $vp['completed']; ?> / <?php echo (int) $vp['assigned']; ?></strong></div><div><span>Revenue</span><strong><?php echo e($currency . number_format($vp['revenue'], 0, '.', ',')); ?></strong></div></div>
        </article>
        <?php endforeach; ?>
      </div>
      <div class="mod-empty" data-list-empty hidden><strong>No vehicles match</strong></div>
      <div class="mod-pagination"><span data-list-count></span><div class="mod-pagination__btns"></div></div>
    </section>

  <?php elseif ($type === 'driver'): ?>
    <section class="adm-card" data-list-root>
      <div class="mod-toolbar">
        <div class="mod-search"><i data-lucide="search" aria-hidden="true"></i><input type="search" id="rdrv-search" name="rdrv_search" data-list-search placeholder="Search driver name..."></div>
        <div class="mod-filters">
          <select id="rdrv-status" name="rdrv_status" class="mod-select" data-list-filter="status"><option value="all">All Statuses</option><option value="Available">Available</option><option value="Assigned">Assigned</option><option value="On Trip">On Trip</option></select>
        </div>
      </div>
      <div class="mod-desktop-view adm-table-wrap">
        <table class="adm-table">
          <thead><tr><th class="mod-sortable" data-sort-col>Driver</th><th class="mod-sortable" data-sort-col>Assigned</th><th class="mod-sortable" data-sort-col>Completed</th><th>Cancelled</th><th>Completion Rate</th><th>Status</th><th>Sample Rating</th></tr></thead>
          <tbody>
            <?php foreach ($b2_driver_perf as $dp): ?>
            <tr data-list-item data-uid="<?php echo e($dp['name']); ?>" data-status="<?php echo e($dp['status']); ?>">
              <td><strong><?php echo e($dp['name']); ?></strong></td>
              <td><?php echo (int) $dp['assigned']; ?></td>
              <td><?php echo (int) $dp['completed']; ?></td>
              <td><?php echo (int) $dp['cancelled']; ?></td>
              <td style="min-width:130px;">
                <div style="display:flex;align-items:center;gap:0.5rem;">
                  <div class="adm-progress" style="flex:1 1 auto;"><div class="adm-progress__bar adm-progress__bar--success" style="width:<?php echo (int) $dp['rate']; ?>%;"></div></div>
                  <strong style="font-size:0.78rem;"><?php echo (int) $dp['rate']; ?>%</strong>
                </div>
              </td>
              <td><span class="adm-badge adm-badge--neutral"><?php echo e($dp['status']); ?></span></td>
              <td><?php echo e($dp['rating']); ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="mod-mobile-view">
        <?php foreach ($b2_driver_perf as $dp): ?>
        <article class="mod-record-card" data-list-item data-uid="<?php echo e($dp['name']); ?>" data-status="<?php echo e($dp['status']); ?>">
          <div class="mod-record-card__top"><div><div class="mod-record-card__title"><?php echo e($dp['name']); ?></div><span class="mod-record-card__sub"><?php echo e($dp['status']); ?> · <?php echo e($dp['rating']); ?></span></div><span class="adm-badge adm-badge--success"><?php echo (int) $dp['rate']; ?>%</span></div>
          <div class="mod-record-card__grid"><div><span>Completed</span><strong><?php echo (int) $dp['completed']; ?> / <?php echo (int) $dp['assigned']; ?></strong></div><div><span>Cancelled</span><strong><?php echo (int) $dp['cancelled']; ?></strong></div></div>
        </article>
        <?php endforeach; ?>
      </div>
      <div class="mod-empty" data-list-empty hidden><strong>No drivers match</strong></div>
      <div class="mod-pagination"><span data-list-count></span><div class="mod-pagination__btns"></div></div>
    </section>

  <?php else: /* enquiry */ ?>
    <?php
      $enq_status_counts = ['New' => 0, 'Contacted' => 0, 'Quoted' => 0, 'Converted' => 0, 'Lost' => 0];
      foreach ($mod_enquiries as $enq_row) {
          $st = isset($enq_row['status']) ? $enq_row['status'] : 'New';
          if (!isset($enq_status_counts[$st])) {
              $enq_status_counts[$st] = 0;
          }
          $enq_status_counts[$st]++;
      }
      $enq_total = count($mod_enquiries);
      $enq_safe_total = $enq_total > 0 ? $enq_total : 1;

      // Cumulative stage counts derived from current statuses in $mod_enquiries.
      // Lost enquiries are reported separately because sample data has no exit-stage history.
      $enq_cum_received  = $enq_total;
      $enq_cum_contacted = $enq_status_counts['Contacted'] + $enq_status_counts['Quoted'] + $enq_status_counts['Converted'];
      $enq_cum_quoted    = $enq_status_counts['Quoted'] + $enq_status_counts['Converted'];
      $enq_cum_converted = $enq_status_counts['Converted'];

      $enq_pct_received  = (int) round(($enq_cum_received / $enq_safe_total) * 100);
      $enq_pct_contacted = (int) round(($enq_cum_contacted / $enq_safe_total) * 100);
      $enq_pct_quoted    = (int) round(($enq_cum_quoted / $enq_safe_total) * 100);
      $enq_pct_converted = (int) round(($enq_cum_converted / $enq_safe_total) * 100);

      $enq_funnel_stages = [
          [
              'key'     => 'received',
              'label'   => 'Received',
              'count'   => $enq_cum_received,
              'pct'     => $enq_pct_received,
              'current' => $enq_status_counts['New'],
              'current_label' => 'Currently New',
              'top_w'   => 100,
              'bot_w'   => max($enq_pct_contacted, 12),
              'color'   => '#0B2B2E',
              'step_note' => 'All received sample enquiries',
          ],
          [
              'key'     => 'contacted',
              'label'   => 'Contacted',
              'count'   => $enq_cum_contacted,
              'pct'     => $enq_pct_contacted,
              'current' => $enq_status_counts['Contacted'],
              'current_label' => 'Currently Contacted',
              'top_w'   => max($enq_pct_contacted, 12),
              'bot_w'   => max($enq_pct_quoted, 12),
              'color'   => '#144448',
              'step_note' => 'Contacted + Quoted + Converted',
          ],
          [
              'key'     => 'quoted',
              'label'   => 'Quoted',
              'count'   => $enq_cum_quoted,
              'pct'     => $enq_pct_quoted,
              'current' => $enq_status_counts['Quoted'],
              'current_label' => 'Currently Quoted',
              'top_w'   => max($enq_pct_quoted, 12),
              'bot_w'   => max($enq_pct_converted, 12),
              'color'   => '#C85A17',
              'step_note' => 'Quoted + Converted (reached quote)',
          ],
          [
              'key'     => 'converted',
              'label'   => 'Converted',
              'count'   => $enq_cum_converted,
              'pct'     => $enq_pct_converted,
              'current' => $enq_status_counts['Converted'],
              'current_label' => 'Currently Converted',
              'top_w'   => max($enq_pct_converted, 12),
              'bot_w'   => max($enq_pct_converted - 4, 10),
              'color'   => '#0F766E',
              'step_note' => 'Converted to booking',
          ],
      ];
    ?>
    <div class="mod-stats">
      <div class="mod-stat mod-stat--icon"><div><span class="mod-stat__label">Total Enquiries</span><strong class="mod-stat__value"><?php echo (int) $enq_total; ?></strong></div><span class="mod-stat__icon"><i data-lucide="inbox" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--warning"><div><span class="mod-stat__label">Currently Quoted</span><strong class="mod-stat__value"><?php echo (int) $enq_status_counts['Quoted']; ?></strong></div><span class="mod-stat__icon"><i data-lucide="file-text" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--success"><div><span class="mod-stat__label">Converted</span><strong class="mod-stat__value"><?php echo (int) $enq_status_counts['Converted']; ?></strong></div><span class="mod-stat__icon"><i data-lucide="check-circle-2" aria-hidden="true"></i></span></div>
      <div class="mod-stat mod-stat--icon mod-stat--accent"><div><span class="mod-stat__label">Conversion Rate</span><strong class="mod-stat__value"><?php echo (int) $enq_pct_converted; ?>%</strong></div><span class="mod-stat__icon"><i data-lucide="trending-up" aria-hidden="true"></i></span></div>
    </div>

    <section class="adm-card">
      <div class="adm-card__header">
        <div>
          <h2 class="adm-card__title">Enquiry Conversion Funnel</h2>
          <p class="adm-card__subtitle">Cumulative stage progression derived from sample enquiry statuses (not live metrics)</p>
        </div>
        <span class="adm-badge adm-badge--info">Sample Data</span>
      </div>
      <div class="adm-card__body">
        <div class="vz-funnel-layout">
          <div class="vz-funnel-visual" role="img" aria-label="Enquiry conversion funnel: Received <?php echo (int) $enq_cum_received; ?> (<?php echo (int) $enq_pct_received; ?>%), Contacted <?php echo (int) $enq_cum_contacted; ?> (<?php echo (int) $enq_pct_contacted; ?>%), Quoted <?php echo (int) $enq_cum_quoted; ?> (<?php echo (int) $enq_pct_quoted; ?>%), Converted <?php echo (int) $enq_cum_converted; ?> (<?php echo (int) $enq_pct_converted; ?>%). Lost: <?php echo (int) $enq_status_counts['Lost']; ?>.">
            <svg class="vz-funnel-svg" viewBox="0 0 360 228" width="100%" focusable="false">
              <?php
                $band_h = 46;
                $band_gap = 10;
                $svg_w = 360;
                $max_w = 336;
                $cx = $svg_w / 2;
                foreach ($enq_funnel_stages as $idx => $st):
                    $y1 = 6 + ($idx * ($band_h + $band_gap));
                    $y2 = $y1 + $band_h;
                    $tw = ($st['top_w'] / 100) * $max_w;
                    $bw = ($st['bot_w'] / 100) * $max_w;
                    $x1l = $cx - ($tw / 2);
                    $x1r = $cx + ($tw / 2);
                    $x2l = $cx - ($bw / 2);
                    $x2r = $cx + ($bw / 2);
                    $pts = number_format($x1l, 1, '.', '') . ',' . $y1 . ' '
                         . number_format($x1r, 1, '.', '') . ',' . $y1 . ' '
                         . number_format($x2r, 1, '.', '') . ',' . $y2 . ' '
                         . number_format($x2l, 1, '.', '') . ',' . $y2;
                    $tooltip_txt = $st['label'] . ': ' . $st['count'] . ' reached (' . $st['pct'] . '%) — ' . $st['current_label'] . ': ' . $st['current'];
                    $label_y = $y1 + ($band_h / 2) + 5;
                    $delay_ms = $idx * 70;
              ?>
              <g class="vz-funnel-band" tabindex="0" role="listitem"
                 aria-label="<?php echo e($tooltip_txt); ?>"
                 data-funnel-tip="<?php echo e($tooltip_txt); ?>"
                 style="animation-delay:<?php echo (int) $delay_ms; ?>ms;">
                <polygon points="<?php echo $pts; ?>" fill="<?php echo e($st['color']); ?>" />
                <text x="<?php echo $cx; ?>" y="<?php echo $label_y; ?>" text-anchor="middle" class="vz-funnel-band__text">
                  <?php echo (int) $st['pct']; ?>%
                </text>
              </g>
              <?php endforeach; ?>
            </svg>
            <div class="vz-funnel-tooltip" id="vz-funnel-tooltip" role="status" aria-live="polite" hidden></div>
          </div>

          <div class="vz-funnel-legend" aria-label="Funnel stage breakdown">
            <?php foreach ($enq_funnel_stages as $idx => $st): ?>
            <div class="vz-funnel-row" tabindex="0" data-funnel-tip="<?php echo e($st['label'] . ': ' . $st['count'] . ' reached (' . $st['pct'] . '%) — ' . $st['current_label'] . ': ' . $st['current']); ?>">
              <div class="vz-funnel-row__left">
                <span class="vz-swatch" style="background:<?php echo e($st['color']); ?>;"></span>
                <div>
                  <strong class="vz-funnel-row__name"><?php echo e($st['label']); ?></strong>
                  <span class="vz-funnel-row__meta"><?php echo e($st['step_note']); ?> · <?php echo e($st['current_label']); ?>: <?php echo (int) $st['current']; ?></span>
                </div>
              </div>
              <div class="vz-funnel-row__right">
                <strong><?php echo (int) $st['count']; ?></strong>
                <span><?php echo (int) $st['pct']; ?>%</span>
              </div>
            </div>
            <?php endforeach; ?>
            <div class="vz-funnel-note">
              <span class="adm-badge adm-badge--danger">Lost: <?php echo (int) $enq_status_counts['Lost']; ?> (<?php echo (int) round(($enq_status_counts['Lost'] / $enq_safe_total) * 100); ?>%)</span>
              <span>Excluded from Contacted/Quoted cumulative totals because sample records do not store the exit stage.</span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <script>
      (function () {
        var tip = document.getElementById('vz-funnel-tooltip');
        if (!tip) { return; }
        var items = document.querySelectorAll('[data-funnel-tip]');
        function showTip(el) {
          tip.textContent = el.getAttribute('data-funnel-tip') || '';
          tip.hidden = false;
        }
        function hideTip() {
          tip.hidden = true;
        }
        for (var i = 0; i < items.length; i++) {
          items[i].addEventListener('mouseenter', function () { showTip(this); });
          items[i].addEventListener('focus', function () { showTip(this); });
          items[i].addEventListener('click', function () { showTip(this); });
          items[i].addEventListener('mouseleave', hideTip);
          items[i].addEventListener('blur', hideTip);
        }
      })();
    </script>
  <?php endif; ?>

  <div class="adm-alert adm-alert--info b2-no-print">
    <i data-lucide="info" aria-hidden="true"></i>
    <span>All metrics, charts and ratings shown above are illustrative sample figures for UI demonstration only.</span>
  </div>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
