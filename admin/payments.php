<?php
require_once __DIR__ . '/includes/batch2-data.php';

$active_menu    = 'payments';
$active_submenu = 'payment-transactions';
$page_heading   = 'Payment Transactions';
$breadcrumbs    = ['Payments & Billing', 'Payment Transactions'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
$currency = isset($site['currency_symbol']) ? $site['currency_symbol'] : '₹';

$tones = ['Paid' => 'success', 'Partial' => 'info', 'Pending' => 'warning', 'Refunded' => 'neutral'];
?>

<div class="mod-stack">
  <div class="mod-head">
    <div>
      <h1 class="mod-head__title">Payment Transactions</h1>
      <p class="mod-head__sub">Track cash, UPI, card and bank payments (no live payment credentials or gateway processing).</p>
    </div>
    <button type="button" class="adm-btn adm-btn--primary adm-btn--sm" data-demo-action="Record Payment" data-demo-detail="Partial and full payment recording will connect to the backend database in the next phase.">
      <i data-lucide="plus" aria-hidden="true"></i>
      <span>Record Payment</span>
    </button>
  </div>

  <div class="mod-stats">
    <div class="mod-stat"><span class="mod-stat__label">Total Collected</span><strong class="mod-stat__value" style="color:var(--adm-success);">₹12,300</strong></div>
    <div class="mod-stat"><span class="mod-stat__label">Online Payments</span><strong class="mod-stat__value">₹11,350</strong></div>
    <div class="mod-stat"><span class="mod-stat__label">Cash Payments</span><strong class="mod-stat__value">₹950</strong></div>
    <div class="mod-stat"><span class="mod-stat__label">Refunded</span><strong class="mod-stat__value" style="color:var(--adm-muted);">₹3,600</strong></div>
  </div>

  <section class="adm-card" data-list-root>
    <div class="mod-toolbar">
      <div class="mod-search"><i data-lucide="search" aria-hidden="true"></i><input type="search" id="pay-search" name="pay_search" data-list-search placeholder="Search TXN, booking ID, customer..."></div>
      <div class="mod-filters">
        <select id="pay-method" name="pay_method" class="mod-select" data-list-filter="method">
          <option value="all">All Methods</option>
          <option value="UPI">UPI</option>
          <option value="Cash">Cash</option>
          <option value="Card">Card</option>
          <option value="Bank Transfer">Bank Transfer</option>
          <option value="Payment Gateway">Payment Gateway</option>
        </select>
        <select id="pay-status" name="pay_status" class="mod-select" data-list-filter="status">
          <option value="all">All Statuses</option>
          <option value="Paid">Paid</option>
          <option value="Partial">Partial</option>
          <option value="Refunded">Refunded</option>
        </select>
      </div>
    </div>

    <div class="mod-desktop-view adm-table-wrap">
      <table class="adm-table">
        <thead><tr><th>Transaction</th><th>Booking</th><th>Customer</th><th>Paid / Total</th><th>Method</th><th>Date &amp; Time</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($b2_payments as $p): ?>
          <tr data-list-item data-uid="<?php echo e($p['id']); ?>" data-method="<?php echo e($p['method']); ?>" data-status="<?php echo e($p['status']); ?>">
            <td><strong style="color:var(--adm-primary);"><?php echo e($p['id']); ?></strong><br><span style="font-size:0.72rem;color:var(--adm-muted);"><?php echo e($p['ref']); ?></span></td>
            <td><button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" style="padding:0;min-height:auto;font-weight:600;color:var(--adm-primary);" data-demo-action="Booking <?php echo e($p['booking']); ?>" data-demo-detail="Illustrative demo payment record only. Payments &amp; Billing will link to live bookings in Backend B6."><?php echo e($p['booking']); ?></button></td>
            <td><?php echo e($p['customer']); ?><br><span style="font-size:0.72rem;color:var(--adm-muted);">By: <?php echo e($p['by']); ?></span></td>
            <td><strong><?php echo e($currency . number_format($p['paid'], 0, '.', ',')); ?></strong> / <?php echo e($currency . number_format($p['total'], 0, '.', ',')); ?></td>
            <td><?php echo e($p['method']); ?></td>
            <td style="white-space:nowrap;"><?php echo e($p['datetime']); ?></td>
            <td><span class="adm-badge adm-badge--<?php echo e($tones[$p['status']] ?? 'neutral'); ?>"><?php echo e($p['status']); ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="mod-mobile-view">
      <?php foreach ($b2_payments as $p): ?>
      <article class="mod-record-card" data-list-item data-uid="<?php echo e($p['id']); ?>" data-method="<?php echo e($p['method']); ?>" data-status="<?php echo e($p['status']); ?>">
        <div class="mod-record-card__top"><div><span class="mod-record-card__sub"><?php echo e($p['id']); ?> · <?php echo e($p['booking']); ?></span><div class="mod-record-card__title"><?php echo e($p['customer']); ?></div></div><span class="adm-badge adm-badge--<?php echo e($tones[$p['status']] ?? 'neutral'); ?>"><?php echo e($p['status']); ?></span></div>
        <div class="mod-record-card__grid"><div><span>Paid</span><strong><?php echo e($currency . number_format($p['paid'], 0, '.', ',')); ?></strong></div><div><span>Method</span><strong><?php echo e($p['method']); ?></strong></div></div>
      </article>
      <?php endforeach; ?>
    </div>
    <div class="mod-empty" data-list-empty hidden><strong>No transactions match</strong></div>
    <div class="mod-pagination"><span data-list-count><?php echo count($b2_payments); ?> records</span></div>
  </section>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
