<?php
require_once __DIR__ . '/includes/batch2-data.php';

$active_menu    = 'payments';
$active_submenu = 'pending-payments';
$page_heading   = 'Pending Payments';
$breadcrumbs    = ['Payments & Billing', 'Pending Payments'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
$currency = isset($site['currency_symbol']) ? $site['currency_symbol'] : '₹';

$total_due = 0; $overdue = 0; $partial = 0;
foreach ($b2_pending_payments as $pp) {
    $total_due += $pp['balance'];
    if ($pp['status'] === 'Overdue') { $overdue++; }
    if ($pp['status'] === 'Partial') { $partial++; }
}
$tones = ['Unpaid' => 'warning', 'Partial' => 'info', 'Overdue' => 'danger'];
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Pending Payments</h1><p class="mod-head__sub">Outstanding balances, partial dues and payment reminder previews.</p></div>
  </div>

  <div class="mod-stats">
    <div class="mod-stat"><span class="mod-stat__label">Total Outstanding</span><strong class="mod-stat__value" style="color:var(--adm-warning);"><?php echo e($currency . number_format($total_due, 0, '.', ',')); ?></strong></div>
    <div class="mod-stat"><span class="mod-stat__label">Pending Bookings</span><strong class="mod-stat__value"><?php echo count($b2_pending_payments); ?></strong></div>
    <div class="mod-stat"><span class="mod-stat__label">Partially Paid</span><strong class="mod-stat__value" style="color:var(--adm-info);"><?php echo (int) $partial; ?></strong></div>
    <div class="mod-stat"><span class="mod-stat__label">Overdue</span><strong class="mod-stat__value" style="color:var(--adm-danger);"><?php echo (int) $overdue; ?></strong></div>
  </div>

  <section class="adm-card" data-list-root>
    <div class="mod-toolbar">
      <div class="mod-search"><i data-lucide="search" aria-hidden="true"></i><input type="search" id="pend-search" name="pend_search" data-list-search placeholder="Search booking or customer..."></div>
      <div class="mod-filters">
        <select id="pend-status" name="pend_status" class="mod-select" data-list-filter="status"><option value="all">All Statuses</option><option value="Overdue">Overdue</option><option value="Partial">Partial</option><option value="Unpaid">Unpaid</option></select>
      </div>
    </div>

    <div class="mod-desktop-view adm-table-wrap">
      <table class="adm-table">
        <thead><tr><th>Booking</th><th>Customer</th><th>Total</th><th>Received</th><th>Balance</th><th>Due Date</th><th>Status</th><th style="text-align:right;">Action</th></tr></thead>
        <tbody>
          <?php foreach ($b2_pending_payments as $pp): ?>
          <tr data-list-item data-uid="<?php echo e($pp['booking']); ?>" data-status="<?php echo e($pp['status']); ?>">
            <td><button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" style="padding:0;min-height:auto;font-weight:700;color:var(--adm-primary);" data-demo-action="Booking <?php echo e($pp['booking']); ?>" data-demo-detail="Illustrative demo pending payment only. Payments &amp; Billing will link to live bookings in Backend B6."><?php echo e($pp['booking']); ?></button></td>
            <td><strong><?php echo e($pp['customer']); ?></strong><br><span style="font-size:0.75rem;color:var(--adm-muted);"><?php echo e($pp['phone']); ?></span></td>
            <td><?php echo e($currency . number_format($pp['total'], 0, '.', ',')); ?></td>
            <td><?php echo e($currency . number_format($pp['received'], 0, '.', ',')); ?></td>
            <td><strong style="color:var(--adm-danger);"><?php echo e($currency . number_format($pp['balance'], 0, '.', ',')); ?></strong></td>
            <td><?php echo e($pp['due']); ?></td>
            <td><span class="adm-badge adm-badge--<?php echo e($tones[$pp['status']] ?? 'neutral'); ?>"><?php echo e($pp['status']); ?></span></td>
            <td style="text-align:right;"><button type="button" class="adm-btn adm-btn--soft adm-btn--sm" data-demo-action="Send Reminder" data-demo-detail="No SMS or WhatsApp reminder is sent in this UI-only preview.">Remind</button></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="mod-mobile-view">
      <?php foreach ($b2_pending_payments as $pp): ?>
      <article class="mod-record-card" data-list-item data-uid="<?php echo e($pp['booking']); ?>" data-status="<?php echo e($pp['status']); ?>">
        <div class="mod-record-card__top"><div><span class="mod-record-card__sub"><?php echo e($pp['booking']); ?> · Due <?php echo e($pp['due']); ?></span><div class="mod-record-card__title"><?php echo e($pp['customer']); ?></div></div><span class="adm-badge adm-badge--<?php echo e($tones[$pp['status']] ?? 'neutral'); ?>"><?php echo e($pp['status']); ?></span></div>
        <div class="mod-record-card__grid"><div><span>Received</span><strong><?php echo e($currency . number_format($pp['received'], 0, '.', ',')); ?></strong></div><div><span>Balance</span><strong style="color:var(--adm-danger);"><?php echo e($currency . number_format($pp['balance'], 0, '.', ',')); ?></strong></div></div>
        <div class="mod-record-card__actions"><button type="button" class="adm-btn adm-btn--soft adm-btn--sm" style="flex:1 1 auto;" data-demo-action="Send Reminder" data-demo-detail="UI preview only.">Send Reminder</button></div>
      </article>
      <?php endforeach; ?>
    </div>
    <div class="mod-empty" data-list-empty hidden><strong>No pending dues match</strong></div>
    <div class="mod-pagination"><span data-list-count><?php echo count($b2_pending_payments); ?> records</span></div>
  </section>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
