<?php
require_once __DIR__ . '/includes/batch2-data.php';

$active_menu    = 'payments';
$active_submenu = 'invoices';
$page_heading   = 'Invoices';
$breadcrumbs    = ['Payments & Billing', 'Invoices'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
$currency = isset($site['currency_symbol']) ? $site['currency_symbol'] : '₹';
$tones = ['Paid' => 'success', 'Partial' => 'info', 'Unpaid' => 'warning'];
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Invoices</h1><p class="mod-head__sub">White-label GST &amp; non-GST invoice templates (illustrative figures only).</p></div>
    <button type="button" class="adm-btn adm-btn--primary adm-btn--sm" data-demo-action="Create Invoice" data-demo-detail="Invoice generation and sequential numbering will connect during backend development."><i data-lucide="file-plus-2" aria-hidden="true"></i><span>Create Invoice</span></button>
  </div>

  <section class="adm-card" data-list-root>
    <div class="mod-toolbar">
      <div class="mod-search"><i data-lucide="search" aria-hidden="true"></i><input type="search" id="inv-search" name="inv_search" data-list-search placeholder="Search invoice number, booking, customer..."></div>
      <div class="mod-filters">
        <select id="inv-status" name="inv_status" class="mod-select" data-list-filter="status"><option value="all">All Statuses</option><option value="Paid">Paid</option><option value="Partial">Partial</option><option value="Unpaid">Unpaid</option></select>
      </div>
    </div>

    <div class="mod-desktop-view adm-table-wrap">
      <table class="adm-table">
        <thead><tr><th>Invoice No.</th><th>Booking</th><th>Customer</th><th>Tax Mode</th><th>Total</th><th>Paid</th><th>Status</th><th style="text-align:right;">Action</th></tr></thead>
        <tbody>
          <?php foreach ($b2_invoices as $inv): ?>
          <tr data-list-item data-uid="<?php echo e($inv['id']); ?>" data-status="<?php echo e($inv['status']); ?>">
            <td><a href="<?php echo e(admin_page_url('invoice-view.php?id=' . urlencode($inv['id']))); ?>" style="font-weight:700;color:var(--adm-primary);"><?php echo e($inv['id']); ?></a><br><span style="font-size:0.72rem;color:var(--adm-muted);"><?php echo e($inv['date']); ?></span></td>
            <td><?php echo e($inv['booking']); ?></td>
            <td><strong><?php echo e($inv['customer']); ?></strong></td>
            <td><span class="adm-badge adm-badge--neutral"><?php echo !empty($inv['gst_mode']) ? 'GST Sample' : 'Non-GST'; ?></span></td>
            <td><strong><?php echo e($currency . number_format($inv['total'], 0, '.', ',')); ?></strong></td>
            <td><?php echo e($currency . number_format($inv['paid'], 0, '.', ',')); ?></td>
            <td><span class="adm-badge adm-badge--<?php echo e($tones[$inv['status']] ?? 'neutral'); ?>"><?php echo e($inv['status']); ?></span></td>
            <td style="text-align:right;"><a href="<?php echo e(admin_page_url('invoice-view.php?id=' . urlencode($inv['id']))); ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Preview</a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="mod-mobile-view">
      <?php foreach ($b2_invoices as $inv): ?>
      <article class="mod-record-card" data-list-item data-uid="<?php echo e($inv['id']); ?>" data-status="<?php echo e($inv['status']); ?>">
        <div class="mod-record-card__top"><div><span class="mod-record-card__sub"><?php echo e($inv['id']); ?> · <?php echo e($inv['date']); ?></span><div class="mod-record-card__title"><?php echo e($inv['customer']); ?></div></div><span class="adm-badge adm-badge--<?php echo e($tones[$inv['status']] ?? 'neutral'); ?>"><?php echo e($inv['status']); ?></span></div>
        <div class="mod-record-card__grid"><div><span>Total</span><strong><?php echo e($currency . number_format($inv['total'], 0, '.', ',')); ?></strong></div><div><span>Tax Mode</span><strong><?php echo !empty($inv['gst_mode']) ? 'GST Sample' : 'Non-GST'; ?></strong></div></div>
        <div class="mod-record-card__actions"><a href="<?php echo e(admin_page_url('invoice-view.php?id=' . urlencode($inv['id']))); ?>" class="adm-btn adm-btn--primary adm-btn--sm" style="flex:1 1 auto;">Open Invoice Preview</a></div>
      </article>
      <?php endforeach; ?>
    </div>
    <div class="mod-empty" data-list-empty hidden><strong>No invoices match</strong></div>
    <div class="mod-pagination"><span data-list-count><?php echo count($b2_invoices); ?> records</span></div>
  </section>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
