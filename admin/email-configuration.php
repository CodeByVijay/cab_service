<?php
require_once __DIR__ . '/includes/batch3-data.php';

$active_menu    = 'settings';
$active_submenu = 'email-configuration';
$page_heading   = 'Email Configuration';
$breadcrumbs    = ['Settings', 'Email Configuration'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Email Configuration</h1><p class="mod-head__sub">SMTP &amp; API provider setup (dummy placeholders only; no emails are sent in UI preview).</p></div>
    <button type="button" class="adm-btn adm-btn--soft adm-btn--sm" data-demo-action="Send Test Email" data-demo-detail="No SMTP connection or email delivery occurs in this UI-only phase.">Test Email Preview</button>
  </div>

  <form class="adm-card" data-demo-form novalidate>
    <div class="adm-card__body mod-stack">
      <div class="mod-form-grid mod-form-grid--3">
        <div class="adm-field"><label class="adm-label">Delivery Method</label><select class="adm-input"><option>SMTP Server</option><option>Email API Provider</option></select></div>
        <div class="adm-field"><label class="adm-label">SMTP Host</label><input type="text" class="adm-input" placeholder="smtp.example.com"></div>
        <div class="adm-field"><label class="adm-label">Port</label><input type="number" class="adm-input" value="587"></div>
        <div class="adm-field"><label class="adm-label">Encryption</label><select class="adm-input"><option>TLS</option><option>SSL</option><option>None</option></select></div>
        <div class="adm-field"><label class="adm-label">Username</label><input type="text" class="adm-input" placeholder="mailer@example.com" autocomplete="off"></div>
        <div class="adm-field"><label class="adm-label">Password (Masked)</label><input type="password" class="adm-input" placeholder="••••••••" autocomplete="off"></div>
        <div class="adm-field"><label class="adm-label">Sender Name</label><input type="text" class="adm-input" value="<?php echo e($site['business_name']); ?>"></div>
        <div class="adm-field"><label class="adm-label">Sender Email</label><input type="email" class="adm-input" value="<?php echo e($site['email']); ?>"></div>
        <div class="adm-field"><label class="adm-label">Reply-To Email</label><input type="email" class="adm-input" value="<?php echo e($site['email']); ?>"></div>
      </div>
      <div class="mod-form-actions"><button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Validate Email Settings</button></div>
    </div>
  </form>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
