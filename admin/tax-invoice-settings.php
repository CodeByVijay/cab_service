<?php
require_once __DIR__ . '/includes/batch3-data.php';

$active_menu    = 'settings';
$active_submenu = 'tax-invoice-settings';
$page_heading   = 'Tax & Invoice Settings';
$breadcrumbs    = ['Settings', 'Tax & Invoice Settings'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Tax &amp; Invoice Settings</h1><p class="mod-head__sub">Supports both GST-registered and non-GST cab businesses. No statutory tax rates are hardcoded.</p></div>
    <a href="<?php echo e(admin_page_url('invoice-view.php?id=INV-2026-1041')); ?>" class="adm-btn adm-btn--soft adm-btn--sm">Preview Invoice &rarr;</a>
  </div>

  <form class="adm-card" data-demo-form novalidate>
    <div class="adm-card__body mod-stack">
      <div class="mod-form-grid mod-form-grid--3">
        <div class="adm-field"><label class="adm-label">GST Registration Status</label><select class="adm-input"><option>GST Registered</option><option>Non-GST Business</option></select></div>
        <div class="adm-field"><label class="adm-label">GSTIN (Placeholder)</label><input type="text" class="adm-input" placeholder="27XXXXX0000X1Z5"></div>
        <div class="adm-field"><label class="adm-label">Tax Label &amp; Rate (Configurable)</label><input type="text" class="adm-input" value="GST (Configurable %)"></div>
        <div class="adm-field"><label class="adm-label">Invoice Prefix</label><input type="text" class="adm-input" value="INV-2026-"></div>
        <div class="adm-field"><label class="adm-label">Tax Calculation Mode</label><select class="adm-input"><option>Tax Exclusive</option><option>Tax Inclusive</option></select></div>
        <div class="adm-field"><label class="adm-label">SAC / HSN Code</label><input type="text" class="adm-input" placeholder="996412"></div>
        <div class="adm-field mod-span-2"><label class="adm-label">Invoice Footer / Terms</label><textarea class="mod-textarea">Thank you for riding with us. Verify tax rules with your accountant before issuing live invoices.</textarea></div>
      </div>
      <div class="mod-form-actions"><button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Validate Tax Preview</button></div>
    </div>
  </form>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
