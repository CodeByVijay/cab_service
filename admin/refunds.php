<?php
require_once __DIR__ . '/includes/batch2-data.php';

$active_menu    = 'payments';
$active_submenu = 'refunds';
$page_heading   = 'Refunds';
$breadcrumbs    = ['Payments & Billing', 'Refunds'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
$currency = isset($site['currency_symbol']) ? $site['currency_symbol'] : '₹';
$tones = ['Requested' => 'info', 'Under Review' => 'warning', 'Approved' => 'success', 'Processing' => 'info', 'Refunded' => 'success', 'Rejected' => 'danger'];
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Refunds</h1><p class="mod-head__sub">Manage cancellation refunds, deductions and approval statuses (UI preview only).</p></div>
  </div>

  <section class="adm-card" data-list-root>
    <div class="mod-toolbar">
      <div class="mod-search"><i data-lucide="search" aria-hidden="true"></i><input type="search" id="ref-search" name="ref_search" data-list-search placeholder="Search refund ID, booking, customer..."></div>
      <div class="mod-filters">
        <select id="ref-status" name="ref_status" class="mod-select" data-list-filter="status">
          <option value="all">All Statuses</option>
          <option value="Under Review">Under Review</option>
          <option value="Approved">Approved</option>
          <option value="Refunded">Refunded</option>
          <option value="Rejected">Rejected</option>
        </select>
      </div>
    </div>

    <div class="mod-desktop-view adm-table-wrap">
      <table class="adm-table">
        <thead><tr><th>Refund Ref</th><th>Booking</th><th>Customer</th><th>Requested</th><th>Deduction</th><th>Approved</th><th>Status</th><th style="text-align:right;">Action</th></tr></thead>
        <tbody>
          <?php foreach ($b2_refunds as $rf): ?>
          <tr data-list-item data-uid="<?php echo e($rf['id']); ?>" data-status="<?php echo e($rf['status']); ?>">
            <td><strong style="color:var(--adm-primary);"><?php echo e($rf['id']); ?></strong><br><span style="font-size:0.72rem;color:var(--adm-muted);"><?php echo e($rf['date']); ?></span></td>
            <td><?php echo e($rf['booking']); ?></td>
            <td><strong><?php echo e($rf['customer']); ?></strong><br><span style="font-size:0.72rem;color:var(--adm-muted);"><?php echo e($rf['reason']); ?></span></td>
            <td><?php echo e($currency . number_format($rf['requested'], 0, '.', ',')); ?></td>
            <td><?php echo e($currency . number_format($rf['deduction'], 0, '.', ',')); ?></td>
            <td><strong><?php echo e($currency . number_format($rf['approved'], 0, '.', ',')); ?></strong></td>
            <td><span class="adm-badge adm-badge--<?php echo e($tones[$rf['status']] ?? 'neutral'); ?>"><?php echo e($rf['status']); ?></span></td>
            <td style="text-align:right;"><button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-demo-action="Refund Detail <?php echo e($rf['id']); ?>" data-demo-detail="No actual gateway refund is initiated during this UI-only phase.">Review</button></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="mod-mobile-view">
      <?php foreach ($b2_refunds as $rf): ?>
      <article class="mod-record-card" data-list-item data-uid="<?php echo e($rf['id']); ?>" data-status="<?php echo e($rf['status']); ?>">
        <div class="mod-record-card__top"><div><span class="mod-record-card__sub"><?php echo e($rf['id']); ?> · <?php echo e($rf['booking']); ?></span><div class="mod-record-card__title"><?php echo e($rf['customer']); ?></div></div><span class="adm-badge adm-badge--<?php echo e($tones[$rf['status']] ?? 'neutral'); ?>"><?php echo e($rf['status']); ?></span></div>
        <div class="mod-record-card__grid"><div><span>Requested</span><strong><?php echo e($currency . number_format($rf['requested'], 0, '.', ',')); ?></strong></div><div><span>Approved</span><strong><?php echo e($currency . number_format($rf['approved'], 0, '.', ',')); ?></strong></div></div>
      </article>
      <?php endforeach; ?>
    </div>
    <div class="mod-empty" data-list-empty hidden><strong>No refunds match</strong></div>
    <div class="mod-pagination"><span data-list-count><?php echo count($b2_refunds); ?> records</span></div>
  </section>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
