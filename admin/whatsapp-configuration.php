<?php
require_once __DIR__ . '/includes/batch3-data.php';

$active_menu    = 'settings';
$active_submenu = 'whatsapp-configuration';
$page_heading   = 'WhatsApp Configuration';
$breadcrumbs    = ['Settings', 'WhatsApp Configuration'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">WhatsApp Configuration</h1><p class="mod-head__sub">Click-to-Chat &amp; WhatsApp Business Platform placeholders. Template content lives in Message Templates.</p></div>
    <a href="<?php echo e(admin_page_url('message-templates.php')); ?>" class="adm-btn adm-btn--soft adm-btn--sm">Message Templates &rarr;</a>
  </div>

  <form class="adm-card" data-demo-form novalidate>
    <div class="adm-card__body mod-stack">
      <div class="mod-form-grid mod-form-grid--3">
        <div class="adm-field"><label class="adm-label">Mode</label><select class="adm-input"><option>Click-to-Chat (Active)</option><option>WhatsApp Business API</option></select></div>
        <div class="adm-field"><label class="adm-label">Business WhatsApp Number</label><input type="tel" class="adm-input" value="<?php echo e($site['whatsapp_number']); ?>"></div>
        <div class="adm-field"><label class="adm-label">Default Language</label><select class="adm-input"><option>English (en)</option><option>Hindi (hi)</option></select></div>
        <div class="adm-field"><label class="adm-label">Phone Number ID (API)</label><input type="text" class="adm-input" placeholder="dummy_phone_id" autocomplete="off"></div>
        <div class="adm-field"><label class="adm-label">Access Token (Masked)</label><input type="password" class="adm-input" placeholder="••••••••" autocomplete="off"></div>
        <div class="adm-field"><label class="adm-label">Webhook Verify Token</label><input type="password" class="adm-input" placeholder="••••••••" autocomplete="off"></div>
        <div class="adm-field mod-span-2"><label class="adm-label">Default Click-to-Chat Enquiry Message</label><textarea class="mod-textarea"><?php echo e($site['whatsapp_text']); ?></textarea></div>
      </div>
      <div class="mod-form-actions"><button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Validate WhatsApp Preview</button></div>
    </div>
  </form>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
