<?php
/**
 * VeloCab Admin Dashboard — Business Overview
 */

require_once __DIR__ . '/includes/admin-config.php';
require_once __DIR__ . '/../app/setup.php';
cab_redirect_to_setup_if_needed();

$active_menu    = 'dashboard';
$active_submenu = 'overview';
$page_heading   = 'Business Overview';
$breadcrumbs    = ['Dashboard', 'Business Overview'];
$extra_css      = ['assets/css/dashboard.css'];
$extra_js       = ['assets/js/dashboard.js','assets/js/dashboard-metrics.js'];

require __DIR__ . '/includes/app-header.php';

require_once __DIR__ . '/../app/data/masters.php';
require_once __DIR__ . '/../app/bookings.php';
require_once __DIR__ . '/../app/data/booking-dashboard.php';
require_once __DIR__ . '/../app/data/billing-lists.php';
require_once __DIR__ . '/includes/billing-fields.php';

$db = cab_pdo();
$resources = dashboard_resources($db);
$showFinance = cab_admin_can($db,(int)$admin_account['id'],'payments.payment-transactions.view') && company_settings_available($db);
$financeLabel = static function (array $amounts): string {
    $labels = [];
    foreach ($amounts as $code=>$amount) {$labels[] = billing_amount((int)$amount,$code);}
    return $labels ? implode(' · ',$labels) : '0';
};
$dashboard_date_ranges = [
    'today' => ['label' => 'Today'],
    '7d'    => ['label' => 'Last 7 Days'],
    '30d'   => ['label' => 'Last 30 Days'],
];
foreach (['today'=>1,'7d'=>7,'30d'=>30] as $rangeKey=>$days) {
    $dashboard_date_ranges[$rangeKey] = ['label'=>$dashboard_date_ranges[$rangeKey]['label'],
        'bookings_dir'=>'neutral','avail_vehicles'=>$resources['vehicles_free'],'total_vehicles'=>$resources['vehicles_total'],
        'avail_drivers'=>$resources['drivers_free'],'total_drivers'=>$resources['drivers_total'],
        'revenue'=>0,'pending_pay'=>0,'collected_pay'=>0,'revenue_trend'=>'','revenue_dir'=>'neutral','revenue_series'=>[]]
        + dashboard_bookings($db,$days) + crm_summary($db,$days);
    if ($showFinance) {
        $finance = billing_dashboard($db,$days);
        $collected = [];
        $methods = [];
        foreach ($finance['methods'] as $method) {
            $code = $method['currency'];
            $collected[$code] = ($collected[$code] ?? 0) + (int)$method['amount'];
            $methods[] = (billing_methods()[$method['method']] ?? $method['method']).' · '.billing_amount((int)$method['amount'],$code);
        }
        $net = $collected;
        foreach ($finance['refunds'] as $refund) {
            $net[$refund['currency']] = ($net[$refund['currency']] ?? 0) - (int)$refund['amount'];
        }
        $trend = [];
        foreach ($finance['series'] as $code=>$dates) {
            foreach ($dates as $date=>$amount) {$trend[$date][] = billing_amount($amount,$code);}
        }
        ksort($trend);
        $dashboard_date_ranges[$rangeKey]['finance'] = [
            'net'=>$financeLabel($net),'collected'=>$financeLabel($collected),
            'refunds'=>$financeLabel(array_column($finance['refunds'],'amount','currency')),
            'invoices'=>$financeLabel(array_column($finance['invoices'],'amount','currency')),
            'pending'=>$financeLabel(array_column($finance['pending'],'amount','currency')),
            'methods'=>implode(' · ',$methods),'trend'=>$trend,
            'verification'=>(string)$finance['verification'],
            'agreed'=>$financeLabel(array_column($finance['balances'],'agreed','currency')),
            'advance-due'=>$financeLabel(array_column($finance['balances'],'advance_due','currency')),
            'advance-received'=>$financeLabel(array_column($finance['balances'],'advance_received','currency')),
            'advance-remaining'=>$financeLabel(array_column($finance['balances'],'advance_remaining','currency')),
            'final-due'=>$financeLabel(array_column($finance['balances'],'final_due','currency')),
            'retained'=>$financeLabel(array_column($finance['balances'],'retained','currency'))
        ];
    }

}
$dashboard_crm_summary=$dashboard_date_ranges['today'];
$dashboard_crm_summary['recent_activity']=crm_recent_activity($db);
$default_range = $dashboard_date_ranges['today'];
$dashboard_fleet_summary=[
    'vehicles_total'=>$resources['vehicles_total'],'drivers_total'=>$resources['drivers_total'],
    'vehicles_available'=>$resources['vehicles_free'],'vehicles_on_trip'=>$resources['vehicles_on_trip'],
    'vehicles_maintenance'=>$resources['vehicles_maintenance'],'drivers_available'=>$resources['drivers_free'],
    'drivers_assigned'=>$resources['drivers_assigned'],
];
$dashboard_bookings=[];
foreach (['requests','upcoming','ongoing','completed'] as $bucket) {
    $dashboard_bookings[$bucket]=cab_admin_can($db,(int)$admin_account['id'],'bookings.all-bookings.view') ? dashboard_recent_bookings($db,$bucket) : [];
    foreach ($dashboard_bookings[$bucket] as &$recent) {
        $recent['payment'] = $showFinance ? billing_booking_status($db,$recent['number']) : '—';
        $recent['payment_tone'] = $recent['payment']==='Settled' ? 'success' : 'neutral';
    }
    unset($recent);
}
$today_label   = (new DateTimeImmutable('now',cab_business_timezone()))->format('l, d M Y');
$currency      = isset($site['currency_symbol']) ? $site['currency_symbol'] : '₹';

$booking_tabs = [
    ['id' => 'requests',  'label' => 'New Requests', 'count' => count($dashboard_bookings['requests'])],
    ['id' => 'upcoming',  'label' => 'Upcoming',     'count' => count($dashboard_bookings['upcoming'])],
    ['id' => 'ongoing',   'label' => 'Ongoing',      'count' => count($dashboard_bookings['ongoing'])],
    ['id' => 'completed', 'label' => 'Completed',    'count' => count($dashboard_bookings['completed'])],
];
?>

<div class="dash-stack">

  <!-- ======================================================================
       A. Welcome & Business Overview Header
       ====================================================================== -->
  <section class="dash-welcome" aria-label="Dashboard overview header">
    <div>
      <span class="dash-welcome__eyebrow">
        <i data-lucide="sparkles" style="width:13px;height:13px;" aria-hidden="true"></i>
        Business Overview
      </span>
      <h1 class="dash-welcome__title">Good afternoon, <?php echo e($admin_account['display_name']); ?></h1>
      <div class="dash-welcome__meta">
        <span><?php echo e($today_label); ?></span>
        <?php if (!empty($is_demo_installation)): ?>
        <span class="adm-badge adm-badge--warning">
          <i data-lucide="info" aria-hidden="true"></i>
          Demo Operations
        </span>
        <?php else: ?>
        <span class="adm-badge adm-badge--dark">
          <i data-lucide="info" aria-hidden="true"></i>
          Live Operations
        </span>
        <?php endif; ?>
      </div>
      <?php if (!empty($is_demo_installation)): ?>
      <p style="margin:0.5rem 0 0;font-size:0.8125rem;color:rgba(255,255,255,0.82);display:flex;align-items:center;gap:0.35rem;">
        <i data-lucide="shield-alert" style="width:14px;height:14px;flex-shrink:0;" aria-hidden="true"></i>
        <span>Demo environment — sample data. External notifications are disabled.</span>
      </p>
      <?php endif; ?>
    </div>

    <div class="dash-welcome__actions">
      <div class="dash-range-select" role="group" aria-label="Select date range">
        <button type="button" class="dash-range-btn is-active" data-range="today">Today</button>
        <button type="button" class="dash-range-btn" data-range="7d">7 Days</button>
        <button type="button" class="dash-range-btn" data-range="30d">30 Days</button>
      </div>
      <a
        href="<?php echo e(admin_page_url('booking-create.php')); ?>"
        class="adm-btn adm-btn--accent adm-btn--sm"
      >
        <i data-lucide="plus" aria-hidden="true"></i>
        <span>New Booking</span>
      </a>
    </div>
  </section>

  <!-- ======================================================================
       B. Business KPIs (4 Primary Hero KPIs + 6 Secondary Operational Stats)
       ====================================================================== -->
  <section aria-label="Primary performance metrics">
    <div class="dash-kpi-primary">
      <article class="dash-kpi-card">
        <div class="dash-kpi-card__top">
          <span class="dash-kpi-card__label" id="kpi-bookings-label">Today's Bookings</span>
          <span class="dash-kpi-icon dash-kpi-icon--primary">
            <i data-lucide="calendar-check-2" aria-hidden="true"></i>
          </span>
        </div>
        <div class="dash-kpi-card__value" id="kpi-bookings-value"><?php echo (int) $default_range['bookings']; ?></div>
        <div class="dash-kpi-card__foot">
          <span class="dash-trend" id="kpi-bookings-trend">
            <i data-lucide="trending-up" style="width:13px;height:13px;" aria-hidden="true"></i>
            <?php echo e($default_range['bookings_trend']); ?>
          </span>
          <span>vs previous period</span>
        </div>
      </article>

      <article class="dash-kpi-card">
        <div class="dash-kpi-card__top">
          <span class="dash-kpi-card__label">Net Collections</span>
          <span class="dash-kpi-icon dash-kpi-icon--accent">
            <i data-lucide="indian-rupee" aria-hidden="true"></i>
          </span>
        </div>
        <div class="dash-kpi-card__value" id="finance-net"><?php echo e($default_range['finance']['net'] ?? '—'); ?></div>
        <div class="dash-kpi-card__foot">
          <span class="dash-trend">
            <i data-lucide="trending-up" style="width:13px;height:13px;" aria-hidden="true"></i>
            <?php echo $showFinance ? 'After processed refunds' : 'Billing access required'; ?>
          </span>
          <span>Selected dates</span>
        </div>
      </article>

      <article class="dash-kpi-card">
        <div class="dash-kpi-card__top">
          <span class="dash-kpi-card__label">Pending Requests</span>
          <span class="dash-kpi-icon dash-kpi-icon--warning">
            <i data-lucide="clock-3" aria-hidden="true"></i>
          </span>
        </div>
        <div class="dash-kpi-card__value" id="kpi-pending-value"><?php echo (int) $default_range['pending_req']; ?></div>
        <div class="dash-kpi-card__foot">
          <span class="dash-trend dash-trend--warn">Action needed</span>
          <span>awaiting allocation</span>
        </div>
      </article>

      <article class="dash-kpi-card">
        <div class="dash-kpi-card__top">
          <span class="dash-kpi-card__label">Available Vehicles</span>
          <span class="dash-kpi-icon dash-kpi-icon--success">
            <i data-lucide="car-front" aria-hidden="true"></i>
          </span>
        </div>
        <div class="dash-kpi-card__value" id="kpi-vehicles-value"><?php echo (int) $default_range['avail_vehicles']; ?> / <?php echo (int) $default_range['total_vehicles']; ?></div>
        <div class="dash-kpi-card__foot">
          <span><?php echo (int) $default_range['avail_drivers']; ?> of <?php echo (int) $default_range['total_drivers']; ?> drivers free</span>
        </div>
      </article>
    </div>
  </section>

  <!-- Secondary Operational Summary Strip (remaining 6 required KPIs) -->
  <section class="dash-kpi-secondary" aria-label="Secondary operational summary">
    <div class="dash-mini-stat">
      <div>
        <span class="dash-mini-stat__label">Confirmed Bookings</span>
        <strong class="dash-mini-stat__value" id="mini-confirmed"><?php echo (int) $default_range['confirmed']; ?></strong>
      </div>
      <i data-lucide="badge-check" style="width:18px;height:18px;color:var(--adm-success);" aria-hidden="true"></i>
    </div>
    <div class="dash-mini-stat">
      <div>
        <span class="dash-mini-stat__label">Upcoming Trips</span>
        <strong class="dash-mini-stat__value" id="mini-upcoming"><?php echo (int) $default_range['upcoming']; ?></strong>
      </div>
      <i data-lucide="calendar-clock" style="width:18px;height:18px;color:var(--adm-primary);" aria-hidden="true"></i>
    </div>
    <div class="dash-mini-stat">
      <div>
        <span class="dash-mini-stat__label">Ongoing Trips</span>
        <strong class="dash-mini-stat__value" id="mini-ongoing"><?php echo (int) $default_range['ongoing']; ?></strong>
      </div>
      <i data-lucide="navigation" style="width:18px;height:18px;color:var(--adm-info);" aria-hidden="true"></i>
    </div>
    <div class="dash-mini-stat">
      <div>
        <span class="dash-mini-stat__label">Completed Trips</span>
        <strong class="dash-mini-stat__value" id="live-completed"><?php echo (int)$default_range['completed']; ?></strong>
      </div>
      <i data-lucide="circle-check" style="width:18px;height:18px;color:var(--adm-success);" aria-hidden="true"></i>
    </div>
    <div class="dash-mini-stat">
      <div>
        <span class="dash-mini-stat__label">Cancelled Bookings</span>
        <strong class="dash-mini-stat__value" id="live-cancelled"><?php echo (int)$default_range['cancelled']; ?></strong>
      </div>
      <i data-lucide="circle-x" style="width:18px;height:18px;color:var(--adm-warning);" aria-hidden="true"></i>
    </div>
    <div class="dash-mini-stat">
      <div>
        <span class="dash-mini-stat__label">New Enquiries</span>
        <strong class="dash-mini-stat__value" id="mini-enquiries"><?php echo (int) $default_range['new_enquiries']; ?></strong>
      </div>
      <i data-lucide="message-square-text" style="width:18px;height:18px;color:var(--adm-accent);" aria-hidden="true"></i>
    </div>
  </section>

  <!-- ======================================================================
       D. Quick Actions Strip
       ====================================================================== -->
  <section aria-label="Quick actions">
    <div class="dash-quick-grid">
      <?php foreach ($dashboard_quick_actions as $qa): ?>
      <a
        href="<?php echo e(admin_page_url($qa['url'])); ?>"
        class="dash-quick-btn<?php echo $qa['tone'] === 'accent' ? ' dash-quick-btn--accent' : ''; ?>"
      >
        <i data-lucide="<?php echo e($qa['icon']); ?>" aria-hidden="true"></i>
        <span><?php echo e($qa['label']); ?></span>
      </a>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- ======================================================================
       C. Booking & Revenue Analytics (Interactive Local SVG Charts)
       ====================================================================== -->
  <section class="dash-charts-grid" aria-label="Booking and revenue analytics">
    <!-- Booking Trend -->
    <article class="adm-card">
      <div class="adm-card__header">
        <div>
          <h2 class="adm-card__title">Booking Trend</h2>
          <p class="adm-card__subtitle" id="chart-bookings-sub"><?php echo e($default_range['subtitle']); ?></p>
        </div>
        <span class="adm-badge adm-badge--neutral" id="chart-bookings-badge">Today</span>
      </div>
      <div class="adm-card__body">
        <div class="dash-chart-box" id="chart-bookings-container"></div>
      </div>
    </article>

    <article class="adm-card">
      <div class="adm-card__header"><div><h2 class="adm-card__title">Billing &amp; Collections</h2>
        <p class="adm-card__subtitle">Company-local dates · Outstanding reflects current balances</p></div></div>
      <div class="adm-card__body">
        <?php if ($showFinance): ?>
        <?php foreach (['agreed'=>'Agreed booking value','advance-due'=>'Required advances','advance-received'=>'Verified advances',
            'advance-remaining'=>'Outstanding advances','verification'=>'Pending verification','collected'=>'Gross verified collections',
            'refunds'=>'Processed refunds','net'=>'Net collections','invoices'=>'Invoiced total','pending'=>'Outstanding',
            'final-due'=>'Outstanding final balances','retained'=>'Retained cancellation charges','methods'=>'Payment methods'] as $key=>$label): ?>
          <div class="dash-metric-row__head"><span><?php echo e($label); ?></span><strong id="finance-<?php echo e($key); ?>"><?php echo e($default_range['finance'][$key] ?: '—'); ?></strong></div>
        <?php endforeach; ?>
        <details><summary>Daily net collections</summary><ul id="finance-trend">
          <?php foreach ($default_range['finance']['trend'] as $date=>$amounts): ?><li><?php echo e($date.' · '.implode(' · ',$amounts)); ?></li><?php endforeach; ?>
        </ul></details>
        <?php else: ?><p>Billing access required.</p><?php endif; ?>
      </div>
    </article>

    <!-- Booking Status Distribution -->
    <article class="adm-card">
      <div class="adm-card__header">
        <div>
          <h2 class="adm-card__title">Booking Status Distribution</h2>
          <p class="adm-card__subtitle">Breakdown across active operational states</p>
        </div>
      </div>
      <div class="adm-card__body">
        <div class="dash-donut-layout" id="chart-status-container"></div>
      </div>
    </article>

    <!-- Service-Wise Booking Distribution -->
    <article class="adm-card">
      <div class="adm-card__header">
        <div>
          <h2 class="adm-card__title">Service-Wise Bookings</h2>
          <p class="adm-card__subtitle">One Way, Round Trip, In-City, Hourly &amp; Airport</p>
        </div>
      </div>
      <div class="adm-card__body">
        <div class="dash-service-list" id="chart-service-container"></div>
      </div>
    </article>
  </section>

  <!-- ======================================================================
       E. Booking Operations (Tabs + Desktop Table + Mobile Record Cards)
       ====================================================================== -->
  <section class="adm-card" aria-label="Booking operations">
    <div class="adm-card__header">
      <div>
        <h2 class="adm-card__title">Booking Operations</h2>
        <p class="adm-card__subtitle">Requests, upcoming dispatches, live trips and recent completions</p>
      </div>
      <div class="adm-tabs" role="tablist" aria-label="Booking operational views">
        <?php foreach ($booking_tabs as $t_idx => $tab): ?>
        <button
          type="button"
          class="adm-tab<?php echo $t_idx === 0 ? ' is-active' : ''; ?>"
          role="tab"
          aria-selected="<?php echo $t_idx === 0 ? 'true' : 'false'; ?>"
          data-booking-tab="<?php echo e($tab['id']); ?>"
        >
          <span><?php echo e($tab['label']); ?></span>
          <span class="adm-tab__count"><?php echo (int) $tab['count']; ?></span>
        </button>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="adm-card__body" style="padding:1rem 1.125rem;">
      <?php foreach ($dashboard_bookings as $tab_key => $rows): ?>
      <div class="dash-booking-pane" data-booking-pane="<?php echo e($tab_key); ?>"<?php echo $tab_key !== 'requests' ? ' hidden' : ''; ?>>
        <?php if (!$rows): ?><p class="mod-empty">No booking records to display in this view.</p><?php endif; ?>
        <!-- Desktop Table -->
        <div class="dash-bookings-desktop adm-table-wrap">
          <table class="adm-table">
            <thead>
              <tr>
                <th>Booking</th>
                <th>Customer &amp; Service</th>
                <th>Route</th>
                <th>Schedule</th>
                <th>Vehicle / Driver</th>
                <th>Fare</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $row): ?>
              <tr>
                <td>
                  <strong style="color:var(--adm-primary);font-family:var(--adm-font-display);"><?php echo e($row['number']); ?></strong>
                </td>
                <td>
                  <strong style="display:block;color:var(--adm-text);"><?php echo e($row['customer']); ?></strong>
                  <span style="font-size:0.75rem;color:var(--adm-muted);"><?php echo e($row['service']); ?></span>
                </td>
                <td>
                  <span style="display:block;color:var(--adm-text-secondary);"><?php echo e($row['pickup']); ?></span>
                  <span style="font-size:0.75rem;color:var(--adm-muted);">&rarr; <?php echo e($row['drop']); ?></span>
                </td>
                <td style="white-space:nowrap;"><?php echo e($row['schedule']); ?></td>
                <td>
                  <span style="display:block;color:var(--adm-text-secondary);"><?php echo e($row['vehicle']); ?></span>
                  <span style="font-size:0.75rem;color:var(--adm-muted);"><?php echo e($row['driver']); ?></span>
                </td>
                <td style="white-space:nowrap;">
                  <strong class="dash-fare"><?php echo e($currency . number_format($row['fare'], 0, '.', ',')); ?></strong>
                  <span class="adm-badge adm-badge--<?php echo e($row['payment_tone']); ?>" style="display:inline-flex;margin-left:0.35rem;"><?php echo e($row['payment']); ?></span>
                </td>
                <td>
                  <span class="adm-badge adm-badge--<?php echo e($row['status_tone']); ?>"><?php echo e($row['status']); ?></span>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Mobile Record Cards -->
        <div class="dash-bookings-mobile">
          <?php foreach ($rows as $row): ?>
          <article class="dash-booking-card">
            <div class="dash-booking-card__top">
              <div>
                <span class="dash-booking-card__id"><?php echo e($row['number']); ?> · <?php echo e($row['service']); ?></span>
                <div class="dash-booking-card__name"><?php echo e($row['customer']); ?></div>
              </div>
              <span class="adm-badge adm-badge--<?php echo e($row['status_tone']); ?>"><?php echo e($row['status']); ?></span>
            </div>

            <div class="dash-booking-card__route">
              <strong><?php echo e($row['pickup']); ?></strong>
              <span aria-hidden="true">&rarr;</span>
              <span><?php echo e($row['drop']); ?></span>
            </div>

            <div class="dash-booking-card__meta">
              <div><span>Schedule</span><strong><?php echo e($row['schedule']); ?></strong></div>
              <div><span>Driver</span><strong><?php echo e($row['driver']); ?></strong></div>
            </div>

            <div class="dash-booking-card__foot">
              <span class="dash-fare"><?php echo e($currency . number_format($row['fare'], 0, '.', ',')); ?></span>
              <span class="adm-badge adm-badge--<?php echo e($row['payment_tone']); ?>"><?php echo e($row['payment']); ?></span>
            </div>
          </article>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- ======================================================================
       F, G, H. Fleet & Driver Overview | CRM | Payments & Alerts
       ====================================================================== -->
  <section class="dash-ops-grid" aria-label="Fleet, CRM, payments and alerts">
    <!-- F. Fleet & Driver Overview -->
    <article class="adm-card">
      <div class="adm-card__header">
        <div>
          <h2 class="adm-card__title">Fleet &amp; Driver Overview</h2>
          <p class="adm-card__subtitle">Live availability &amp; compliance status</p>
        </div>
      </div>
      <div class="adm-card__body">
        <div class="dash-split-mini">
          <div class="dash-split-mini__box">
            <span>Total Vehicles</span>
            <strong><?php echo (int) $dashboard_fleet_summary['vehicles_total']; ?></strong>
          </div>
          <div class="dash-split-mini__box">
            <span>Total Drivers</span>
            <strong><?php echo (int) $dashboard_fleet_summary['drivers_total']; ?></strong>
          </div>
        </div>

        <div class="dash-metric-row">
          <div class="dash-metric-row__head"><span>Vehicles Available</span><strong><?php echo (int) $dashboard_fleet_summary['vehicles_available']; ?> / <?php echo (int) $dashboard_fleet_summary['vehicles_total']; ?></strong></div>
          <div class="adm-progress"><div class="adm-progress__bar adm-progress__bar--success" style="width:<?php echo (int) round(($dashboard_fleet_summary['vehicles_available'] / max(1,$dashboard_fleet_summary['vehicles_total'])) * 100); ?>%;"></div></div>
        </div>

        <div class="dash-metric-row">
          <div class="dash-metric-row__head"><span>Vehicles On Trip</span><strong><?php echo (int) $dashboard_fleet_summary['vehicles_on_trip']; ?></strong></div>
          <div class="adm-progress"><div class="adm-progress__bar adm-progress__bar--info" style="width:<?php echo (int) round(($dashboard_fleet_summary['vehicles_on_trip'] / max(1,$dashboard_fleet_summary['vehicles_total'])) * 100); ?>%;"></div></div>
        </div>

        <div class="dash-metric-row">
          <div class="dash-metric-row__head"><span>Under Maintenance</span><strong><?php echo (int) $dashboard_fleet_summary['vehicles_maintenance']; ?></strong></div>
          <div class="adm-progress"><div class="adm-progress__bar adm-progress__bar--warning" style="width:<?php echo (int) round(($dashboard_fleet_summary['vehicles_maintenance'] / max(1,$dashboard_fleet_summary['vehicles_total'])) * 100); ?>%;"></div></div>
        </div>

        <div class="dash-metric-row">
          <div class="dash-metric-row__head"><span>Drivers Available / Assigned</span><strong><?php echo (int) $dashboard_fleet_summary['drivers_available']; ?> free · <?php echo (int) $dashboard_fleet_summary['drivers_assigned']; ?> on duty</strong></div>
          <div class="adm-progress"><div class="adm-progress__bar adm-progress__bar--accent" style="width:<?php echo (int) round(($dashboard_fleet_summary['drivers_available'] / max(1,$dashboard_fleet_summary['drivers_total'])) * 100); ?>%;"></div></div>
        </div>

      </div>
    </article>

    <!-- G. Customers & CRM Overview -->
    <article class="adm-card">
      <div class="adm-card__header">
        <div>
          <h2 class="adm-card__title">Customers &amp; CRM</h2>
          <p class="adm-card__subtitle">Live enquiries, follow-ups &amp; conversion snapshot</p>
        </div>
        <span class="adm-badge adm-badge--success"><span id="crm-conversion-badge"><?php echo (int) $dashboard_crm_summary['conversion_rate']; ?>%</span> conv.</span>
      </div>
      <div class="adm-card__body">
        <div class="dash-split-mini">
          <div class="dash-split-mini__box">
            <span>New Enquiries</span>
            <strong id="crm-new-enquiries"><?php echo (int) $dashboard_crm_summary['new_enquiries']; ?></strong>
          </div>
          <div class="dash-split-mini__box">
            <span>Today's Follow-ups</span>
            <strong><?php echo (int) $dashboard_crm_summary['today_followups']; ?> / <?php echo (int) $dashboard_crm_summary['pending_followups']; ?></strong>
          </div>
        </div>

        <div class="dash-metric-row" style="margin-bottom:0.65rem;">
          <div class="dash-metric-row__head"><span>Enquiry Conversion</span><strong id="crm-conversion-value"><?php echo (int) $dashboard_crm_summary['conversion_rate']; ?>%</strong></div>
          <div class="adm-progress"><div class="adm-progress__bar adm-progress__bar--accent" id="crm-conversion-bar" style="width:<?php echo (int) $dashboard_crm_summary['conversion_rate']; ?>%;"></div></div>
        </div>

        <div class="dash-split-mini">
          <div class="dash-split-mini__box"><span>Customers</span><strong><?php echo (int)$dashboard_crm_summary['customers']; ?></strong></div>
          <div class="dash-split-mini__box"><span>Converted / pending enquiries</span><strong id="crm-converted-pending"><?php echo (int)$dashboard_crm_summary['converted']; ?> / <?php echo (int)$dashboard_crm_summary['pending_enquiries']; ?></strong></div>
          <div class="dash-split-mini__box"><span>Overdue follow-ups</span><strong><?php echo (int)$dashboard_crm_summary['overdue_followups']; ?></strong></div>
        </div>
        <div class="dash-activity-list">
          <?php if (!$dashboard_crm_summary['recent_activity']): ?><p>No recent enquiries.</p><?php endif; ?>
          <?php foreach ($dashboard_crm_summary['recent_activity'] as $act): ?>
          <div class="dash-activity-item">
            <div>
              <div class="dash-activity-item__title"><?php echo e($act['reference']); ?> · <span style="color:var(--adm-accent);font-weight:600;"><?php echo e(ucfirst($act['source'])); ?></span></div>
              <div class="dash-activity-item__sub"><?php echo e(ucfirst($act['status'])); ?></div>
            </div>
            <span class="dash-activity-item__time"><?php echo e(crm_local($act['created_at'])); ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </article>

    <!-- H. Payments & Business Alerts -->
    <article class="adm-card">
      <div class="adm-card__header">
        <div>
          <h2 class="adm-card__title">Payments &amp; Alerts</h2>
          <p class="adm-card__subtitle">Collections, dues &amp; priority reminders</p>
        </div>
      </div>
      <div class="adm-card__body">
        <p>Collections, refunds, and invoices are pending billing integration.</p>
      </div>
    </article>
  </section>

</div>

<!-- Live range data for the dashboard charts. -->
<script>
  window.VELOCAB_CURRENCY = <?php echo json_encode($currency); ?>;
  window.VELOCAB_DASHBOARD_DATA = <?php echo json_encode($dashboard_date_ranges, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
</script>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
