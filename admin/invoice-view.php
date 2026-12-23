<?php
/**
 * Print-Friendly White-Label Invoice Preview (Supports GST & Non-GST modes)
 */
require_once __DIR__ . '/includes/batch2-data.php';

$inv_id = isset($_GET['id']) ? $_GET['id'] : 'INV-2026-1041';
$inv = $b2_invoices[0];
foreach ($b2_invoices as $item) { if ($item['id'] === $inv_id) { $inv = $item; break; } }

$active_menu    = 'payments';
$active_submenu = 'invoices';
$page_heading   = 'Invoice ' . $inv['id'];
$breadcrumbs    = ['Payments & Billing', 'Invoices', $inv['id']];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
$currency = isset($site['currency_symbol']) ? $site['currency_symbol'] : '₹';
?>

<div class="mod-stack">
  <div class="mod-head b2-no-print">
    <div><h1 class="mod-head__title">Invoice Preview</h1><p class="mod-head__sub">White-label sample layout supporting GST and non-GST cab businesses.</p></div>
    <div class="mod-head__actions">
      <a href="<?php echo e(admin_page_url('invoices.php')); ?>" class="adm-btn adm-btn--ghost adm-btn--sm">&larr; Back</a>
      <button type="button" class="adm-btn adm-btn--soft adm-btn--sm" onclick="window.print();"><i data-lucide="printer" aria-hidden="true"></i><span>Print</span></button>
      <button type="button" class="adm-btn adm-btn--primary adm-btn--sm" data-demo-action="Download PDF" data-demo-detail="Server-side PDF generation will be connected during backend development."><i data-lucide="download" aria-hidden="true"></i><span>PDF Preview</span></button>
    </div>
  </div>

  <article class="b2-invoice-sheet">
    <div class="b2-invoice-head">
      <div>
        <img src="<?php echo e(admin_shared_asset_url($admin_brand['logo_dark'])); ?>" alt="<?php echo e($admin_brand['company_name']); ?>" style="height:34px;margin-bottom:0.5rem;">
        <p style="font-size:0.8125rem;color:var(--adm-muted);"><?php echo e($site['address']); ?></p>
        <p style="font-size:0.8125rem;color:var(--adm-muted);"><?php echo e($admin_brand['support_phone_display']); ?> · <?php echo e($admin_brand['support_email']); ?></p>
        <?php if (!empty($inv['gst_mode'])): ?>
        <p style="font-size:0.8rem;font-weight:600;color:var(--adm-primary);margin-top:0.2rem;">GSTIN: 27XXXXX0000X1Z5 (Sample Placeholder)</p>
        <?php endif; ?>
      </div>
      <div style="text-align:left;">
        <span class="adm-badge adm-badge--neutral" style="margin-bottom:0.35rem;"><?php echo !empty($inv['gst_mode']) ? 'TAX INVOICE (DEMO)' : 'INVOICE (NON-GST DEMO)'; ?></span>
        <div style="font-family:var(--adm-font-display);font-size:1.15rem;font-weight:800;color:var(--adm-primary);"><?php echo e($inv['id']); ?></div>
        <p style="font-size:0.8125rem;color:var(--adm-muted);">Date: <?php echo e($inv['date']); ?></p>
        <p style="font-size:0.8125rem;color:var(--adm-muted);">Booking Ref: <?php echo e($inv['booking']); ?></p>
      </div>
    </div>

    <div class="mod-kv-grid" style="margin-bottom:1.25rem;">
      <div class="mod-kv"><span>Billed To</span><strong><?php echo e($inv['customer']); ?></strong></div>
      <div class="mod-kv"><span>Status</span><strong><?php echo e($inv['status']); ?> (Paid: <?php echo e($currency . number_format($inv['paid'], 0, '.', ',')); ?>)</strong></div>
    </div>

    <div class="adm-table-wrap" style="margin-bottom:1.25rem;">
      <table class="adm-table">
        <thead><tr><th>Description</th><th style="text-align:right;">Amount</th></tr></thead>
        <tbody>
          <tr><td>Cab Trip Fare — Booking <?php echo e($inv['booking']); ?> (Sample)</td><td style="text-align:right;"><?php echo e($currency . number_format($inv['taxable'], 0, '.', ',')); ?></td></tr>
          <?php if ($inv['discount'] > 0): ?><tr><td>Discount Applied</td><td style="text-align:right;color:var(--adm-success);">-<?php echo e($currency . number_format($inv['discount'], 0, '.', ',')); ?></td></tr><?php endif; ?>
          <?php if (!empty($inv['gst_mode'])): ?><tr><td>Illustrative Tax (Configurable)</td><td style="text-align:right;"><?php echo e($currency . number_format($inv['tax'], 0, '.', ',')); ?></td></tr><?php endif; ?>
          <tr><td><strong>Total Invoice Amount</strong></td><td style="text-align:right;"><strong><?php echo e($currency . number_format($inv['total'], 0, '.', ',')); ?></strong></td></tr>
        </tbody>
      </table>
    </div>

    <p style="font-size:0.78125rem;color:var(--adm-muted);">Note: This is an illustrative UI preview invoice. Production GST rates, tax breakdowns, and sequential invoice numbers will be configured in Tax &amp; Invoice Settings during backend development.</p>
  </article>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
