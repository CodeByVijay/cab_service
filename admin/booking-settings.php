<?php
require_once __DIR__ . '/includes/batch3-data.php';

$active_menu    = 'settings';
$active_submenu = 'booking-settings';
$page_heading   = 'Booking Settings';
$breadcrumbs    = ['Settings', 'Booking Settings'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Booking Settings</h1><p class="mod-head__sub">Service availability, advance booking windows, waiting time and numbering rules.</p></div>
  </div>

  <form class="adm-card" data-demo-form novalidate>
    <div class="adm-card__body mod-stack">
      <div class="mod-form-grid mod-form-grid--3">
        <div class="adm-field"><label class="adm-label">Min Advance Booking (hrs)</label><input type="number" class="adm-input" value="2"></div>
        <div class="adm-field"><label class="adm-label">Max Advance Window (days)</label><input type="number" class="adm-input" value="90"></div>
        <div class="adm-field"><label class="adm-label">Pickup Grace Period (mins)</label><input type="number" class="adm-input" value="15"></div>
        <div class="adm-field"><label class="adm-label">Booking ID Prefix</label><input type="text" class="adm-input" value="VC-"></div>
        <div class="adm-field"><label class="adm-label">Default Acceptance Mode</label><select class="adm-input"><option>Manual Confirmation</option><option>Auto Confirm</option></select></div>
        <div class="adm-field"><label class="adm-label">Free Cancellation Limit (hrs)</label><input type="number" class="adm-input" value="12"></div>
      </div>

      <div style="display:flex;flex-wrap:wrap;gap:0.75rem 1.5rem;">
        <label class="adm-checkbox-label"><input type="checkbox" class="adm-checkbox" checked> One Way</label>
        <label class="adm-checkbox-label"><input type="checkbox" class="adm-checkbox" checked> Round Trip</label>
        <label class="adm-checkbox-label"><input type="checkbox" class="adm-checkbox" checked> In-City</label>
        <label class="adm-checkbox-label"><input type="checkbox" class="adm-checkbox" checked> Hourly Rental</label>
        <label class="adm-checkbox-label"><input type="checkbox" class="adm-checkbox" checked> Airport Transfer</label>
        <label class="adm-checkbox-label"><input type="checkbox" class="adm-checkbox" checked> Allow Guest Booking</label>
      </div>

      <div class="mod-form-actions"><button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Validate Booking Rules</button></div>
    </div>
  </form>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
