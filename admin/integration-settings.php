<?php
require_once __DIR__ . '/includes/batch3-data.php';

$active_menu    = 'settings';
$active_submenu = 'integration-settings';
$page_heading   = 'Integration Settings';
$breadcrumbs    = ['Settings', 'Integration Settings'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Integration Settings</h1><p class="mod-head__sub">Maps, distance, SMS, analytics &amp; CAPTCHA adapter placeholders (payment, email &amp; WhatsApp live in their own pages).</p></div>
  </div>

  <div class="mod-media-grid">
    <?php foreach ($b3_integrations as $int): ?>
    <article class="adm-card">
      <div class="adm-card__header">
        <div><h2 class="adm-card__title"><?php echo e($int['name']); ?></h2><p class="adm-card__subtitle"><?php echo e($int['category']); ?> · <?php echo e($int['provider']); ?></p></div>
        <span class="adm-badge adm-badge--neutral"><?php echo e($int['status']); ?></span>
      </div>
      <div class="adm-card__body mod-stack" style="gap:0.55rem;">
        <div class="adm-field"><label class="adm-label">Environment</label><select class="adm-input"><option><?php echo e($int['env']); ?></option><option>Production</option></select></div>
        <div class="adm-field"><label class="adm-label">API Key / Token (Masked)</label><input type="password" class="adm-input" placeholder="dummy_token_placeholder" autocomplete="off"></div>
        <button type="button" class="adm-btn adm-btn--soft adm-btn--sm" data-demo-action="Test <?php echo e($int['name']); ?>" data-demo-detail="No external API call is made during this UI-only phase.">Test Connection</button>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
