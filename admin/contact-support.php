<?php
require_once __DIR__ . '/includes/batch3-data.php';

$active_menu    = 'settings';
$active_submenu = 'contact-support';
$page_heading   = 'Contact & Support';
$breadcrumbs    = ['Settings', 'Contact & Support'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Contact &amp; Support</h1><p class="mod-head__sub">Centralized phone, WhatsApp, email and social channels used across customer website &amp; admin.</p></div>
  </div>

  <form class="adm-card" data-demo-form novalidate>
    <div class="adm-card__body mod-stack">
      <div class="mod-form-grid mod-form-grid--3">
        <div class="adm-field"><label class="adm-label">Primary Business Phone *</label><input type="tel" class="adm-input" value="<?php echo e($site['phone_display']); ?>" required></div>
        <div class="adm-field"><label class="adm-label">Secondary Phone</label><input type="tel" class="adm-input" placeholder="+91 98000 00001"></div>
        <div class="adm-field"><label class="adm-label">WhatsApp Number *</label><input type="tel" class="adm-input" value="<?php echo e($site['whatsapp_number']); ?>" required></div>
        <div class="adm-field"><label class="adm-label">Support Email *</label><input type="email" class="adm-input" value="<?php echo e($site['email']); ?>" required></div>
        <div class="adm-field"><label class="adm-label">Booking Enquiry Email</label><input type="email" class="adm-input" placeholder="bookings@example.com"></div>
        <div class="adm-field"><label class="adm-label">Support Hours</label><input type="text" class="adm-input" value="<?php echo e($site['support_hours']); ?>"></div>
        <div class="adm-field mod-span-2"><label class="adm-label">Google Maps Location Link</label><input type="url" class="adm-input" placeholder="https://maps.google.com/?q=..."></div>
        <div class="adm-field"><label class="adm-label">Instagram URL</label><input type="url" class="adm-input" placeholder="https://instagram.com/..."></div>
      </div>

      <div style="display:flex;flex-wrap:wrap;gap:0.75rem 1.5rem;padding-top:0.5rem;">
        <label class="adm-checkbox-label"><input type="checkbox" class="adm-checkbox" checked> Show phone in header</label>
        <label class="adm-checkbox-label"><input type="checkbox" class="adm-checkbox" checked> Show floating WhatsApp button</label>
        <label class="adm-checkbox-label"><input type="checkbox" class="adm-checkbox" checked> Show social links in footer</label>
      </div>

      <div class="mod-form-actions"><button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Validate Contact Settings</button></div>
    </div>
  </form>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
