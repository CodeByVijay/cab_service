<?php
require_once __DIR__ . '/includes/batch3-data.php';

$active_menu    = 'settings';
$active_submenu = 'payment-settings';
$page_heading   = 'Payment Settings';
$breadcrumbs    = ['Settings', 'Payment Settings'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Payment Settings</h1><p class="mod-head__sub">Configure accepted methods &amp; future gateway adapters. Dummy placeholders only — never enter live secrets here.</p></div>
  </div>

  <div class="adm-alert adm-alert--warning"><i data-lucide="shield-alert" aria-hidden="true"></i><span>UI Preview Only: Credentials entered below are never saved, transmitted or stored in browser storage.</span></div>

  <form class="mod-stack" data-demo-form novalidate>
    <section class="adm-card">
      <div class="adm-card__header"><h2 class="adm-card__title">Accepted Payment Methods</h2></div>
      <div class="adm-card__body" style="display:flex;flex-wrap:wrap;gap:0.75rem 1.5rem;">
        <label class="adm-checkbox-label"><input type="checkbox" class="adm-checkbox" checked> Cash</label>
        <label class="adm-checkbox-label"><input type="checkbox" class="adm-checkbox" checked> UPI</label>
        <label class="adm-checkbox-label"><input type="checkbox" class="adm-checkbox" checked> Bank Transfer</label>
        <label class="adm-checkbox-label"><input type="checkbox" class="adm-checkbox" checked> Online Payment Gateway</label>
        <label class="adm-checkbox-label"><input type="checkbox" class="adm-checkbox"> Pay Later</label>
      </div>
    </section>

    <div class="mod-media-grid">
      <?php foreach (['Razorpay', 'Cashfree', 'PayU'] as $gw): ?>
      <section class="adm-card">
        <div class="adm-card__header">
          <div><h2 class="adm-card__title"><?php echo e($gw); ?></h2><p class="adm-card__subtitle">Future adapter placeholder</p></div>
          <span class="adm-badge adm-badge--neutral">Not Configured</span>
        </div>
        <div class="adm-card__body mod-stack" style="gap:0.65rem;">
          <div class="adm-field"><label class="adm-label">Environment</label><select class="adm-input"><option>Test / Sandbox</option><option>Live (Backend Required)</option></select></div>
          <div class="adm-field"><label class="adm-label">API Key (Masked)</label><input type="password" class="adm-input" placeholder="dummy_key_placeholder" autocomplete="off"></div>
          <div class="adm-field"><label class="adm-label">API Secret (Masked)</label><input type="password" class="adm-input" placeholder="dummy_secret_placeholder" autocomplete="off"></div>
          <button type="button" class="adm-btn adm-btn--soft adm-btn--sm" data-demo-action="Test <?php echo e($gw); ?>" data-demo-detail="No external payment gateway request is made in UI preview mode.">Test Preview</button>
        </div>
      </section>
      <?php endforeach; ?>
    </div>
  </form>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
