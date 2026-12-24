<?php
require_once __DIR__ . '/includes/admin-config.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/data/system-settings.php';
require_once __DIR__ . '/includes/billing-fields.php';

$active_menu    = 'settings';
$active_submenu = 'booking-settings';
$page_heading   = 'Booking Settings';
$breadcrumbs    = ['Settings', 'Booking Settings'];
$staff          = cab_require_admin('settings.booking-settings.view');
$actor          = (int) $staff['id'];
$db             = cab_pdo();
$canEdit        = cab_admin_can($db, $actor, 'settings.booking-settings.edit');

$extra_css = ['assets/css/modules.css', 'assets/css/billing.css'];
$extra_js  = ['assets/js/modules.js', 'assets/js/system-settings.js'];
$saved     = settings_load($db, 'booking-settings', settings_booking_defaults());
$error     = '';
$notice    = $_SESSION['booking_settings_notice'] ?? '';
unset($_SESSION['booking_settings_notice']);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!$canEdit || !cab_csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Access denied or expired form.');
    }
    try {
        settings_booking_save($db, $_POST, $actor);
        $_SESSION['booking_settings_notice'] = 'Booking settings saved.';
        header('Location: ' . admin_page_url('booking-settings.php'), true, 303);
        exit;
    } catch (DomainException $failure) {
        http_response_code(422);
        $error = $failure->getMessage();
    }
}

$serviceLabels = [
    'one-way'    => 'One Way',
    'round-trip' => 'Round Trip',
    'in-city'    => 'In-City',
    'hourly'     => 'Hourly Rental',
    'airport'    => 'Airport Transfer',
];
$customerLabels = [
    'name'                 => ['label' => 'Customer Name', 'locked' => true],
    'mobile'               => ['label' => 'Mobile Number', 'locked' => true],
    'pickup_address'       => ['label' => 'Pickup Address', 'locked' => true],
    'email'                => ['label' => 'Email Address', 'locked' => false],
    'drop_address'         => ['label' => 'Destination Address', 'locked' => false],
    'passengers'           => ['label' => 'Passenger Count', 'locked' => false],
    'luggage'              => ['label' => 'Luggage Information', 'locked' => false],
    'special_instructions' => ['label' => 'Special Instructions', 'locked' => false],
];
$timezone = cab_database_config()['company_timezone'] ?? 'Asia/Kolkata';

require __DIR__ . '/includes/app-header.php';
?>
<div class="mod-stack">
  <div class="mod-head">
    <div>
      <h1 class="mod-head__title">Booking Settings</h1>
      <p class="mod-head__sub">Manage service availability, booking notice windows, customer fields and modification rules (Timezone: <?php echo e($timezone); ?>).</p>
    </div>
  </div>

  <?php if ($error): ?><div class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <?php if ($notice): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($notice); ?></div><?php endif; ?>

  <div class="adm-alert adm-alert--info" role="status">
    <strong>Runtime status:</strong> Service availability, booking time windows, same-day rules, configurable customer fields and modification/rescheduling notice rules are actively enforced across public search, checkout and booking revisions. Mobile Number + Booking Reference and Secure Direct Tracking Link are active; Mobile OTP is disabled.
  </div>

  <form method="post" class="mod-stack" data-booking-settings>
    <fieldset class="mod-stack" <?php echo $canEdit ? '' : 'disabled'; ?>>
      <?php billing_hidden(); ?>

      <section class="adm-card"><div class="adm-card__body mod-stack">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem;">
          <h2 class="adm-card__title">Service Availability</h2>
          <a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e(admin_page_url('special-services.php')); ?>">Manage Special Services</a>
        </div>
        <div class="mod-form-grid mod-form-grid--3">
          <?php foreach ($serviceLabels as $key => $label): ?>
            <label class="adm-checkbox-label vc-toggle">
              <input type="checkbox" class="adm-checkbox" name="services[<?php echo e($key); ?>]" value="1" <?php echo !empty($saved['services'][$key]) ? 'checked' : ''; ?>>
              <span class="vc-toggle__track" aria-hidden="true"></span><span><?php echo e($label); ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div></section>

      <section class="adm-card"><div class="adm-card__body mod-stack">
        <h2 class="adm-card__title">Booking Time Rules <span class="adm-badge adm-badge--success">Enforced</span></h2>
        <div class="mod-form-grid mod-form-grid--3">
          <label class="adm-field"><span class="adm-label">Minimum Advance Booking Time (minutes) *</span>
            <input type="number" class="adm-input" name="time_rules[min_advance_minutes]" min="0" max="10080" value="<?php echo (int) $saved['time_rules']['min_advance_minutes']; ?>" placeholder="Enter minutes (e.g. 60)" required>
          </label>
          <label class="adm-field"><span class="adm-label">Maximum Future Booking Days *</span>
            <input type="number" class="adm-input" name="time_rules[max_future_days]" min="1" max="365" value="<?php echo (int) $saved['time_rules']['max_future_days']; ?>" placeholder="Enter days (e.g. 90)" required>
          </label>
          <label class="adm-checkbox-label vc-toggle">
            <input type="checkbox" class="adm-checkbox" name="time_rules[same_day_enabled]" value="1" data-same-day-toggle <?php echo !empty($saved['time_rules']['same_day_enabled']) ? 'checked' : ''; ?>>
            <span class="vc-toggle__track" aria-hidden="true"></span><span>Allow Same-Day Bookings</span>
          </label>
          <label class="adm-field" data-same-day-field><span class="adm-label">Same-Day Minimum Notice (minutes)<span data-required-mark aria-hidden="true"> *</span></span>
            <input type="number" class="adm-input" name="time_rules[same_day_notice_minutes]" min="0" max="1440" value="<?php echo (int) $saved['time_rules']['same_day_notice_minutes']; ?>" placeholder="Enter notice in minutes">
          </label>
        </div>
      </div></section>

      <section class="adm-card"><div class="adm-card__body mod-stack">
        <h2 class="adm-card__title">Customer Information Requirements</h2>
        <p style="font-size:0.8125rem;color:var(--adm-muted);">Name, mobile number and pickup address remain mandatory for security and dispatch operations.</p>
        <div class="mod-form-grid mod-form-grid--3">
          <?php foreach ($customerLabels as $field => $meta): ?>
            <label class="adm-field">
              <span class="adm-label"><?php echo e($meta['label']); ?><?php echo $meta['locked'] ? ' (Mandatory)' : ''; ?></span>
              <?php if ($meta['locked']): ?>
                <input type="text" class="adm-input" value="Required (Locked)" readonly>
              <?php else: ?>
                <select class="adm-input" name="customer_fields[<?php echo e($field); ?>]">
                  <option value="required" <?php echo ($saved['customer_fields'][$field] ?? 'optional') === 'required' ? 'selected' : ''; ?>>Required</option>
                  <option value="optional" <?php echo ($saved['customer_fields'][$field] ?? 'optional') === 'optional' ? 'selected' : ''; ?>>Optional</option>
                </select>
              <?php endif; ?>
            </label>
          <?php endforeach; ?>
        </div>
      </div></section>

      <section class="adm-card"><div class="adm-card__body mod-stack">
        <h2 class="adm-card__title">Booking Modification &amp; Rescheduling <span class="adm-badge adm-badge--success">Enforced</span></h2>
        <div class="mod-form-grid mod-form-grid--3">
          <label class="adm-checkbox-label vc-toggle">
            <input type="checkbox" class="adm-checkbox" name="modification[modification_enabled]" value="1" data-mod-toggle <?php echo !empty($saved['modification']['modification_enabled']) ? 'checked' : ''; ?>>
            <span class="vc-toggle__track" aria-hidden="true"></span><span>Allow Booking Modification</span>
          </label>
          <label class="adm-checkbox-label vc-toggle">
            <input type="checkbox" class="adm-checkbox" name="modification[reschedule_enabled]" value="1" data-reschedule-toggle <?php echo !empty($saved['modification']['reschedule_enabled']) ? 'checked' : ''; ?>>
            <span class="vc-toggle__track" aria-hidden="true"></span><span>Allow Rescheduling</span>
          </label>
          <label class="adm-field" data-mod-notice-field><span class="adm-label">Minimum Notice Period (minutes)<span data-required-mark aria-hidden="true"> *</span></span>
            <input type="number" class="adm-input" name="modification[min_notice_minutes]" min="0" max="10080" value="<?php echo (int) $saved['modification']['min_notice_minutes']; ?>" placeholder="Enter notice period in minutes">
          </label>
        </div>
      </div></section>

      <section class="adm-card"><div class="adm-card__body mod-stack">
        <h2 class="adm-card__title">Customer Booking Tracking <span class="adm-badge adm-badge--success">Active</span></h2>
        <p style="font-size:0.8125rem;color:var(--adm-muted);">Mobile Number + Booking Reference (basic status only) and Secure Direct Tracking Link (full details &amp; documents) are active. Legacy reference + private tracking code remains supported for existing bookings. Mobile OTP is disabled and deferred.</p>
        <div class="mod-form-grid mod-form-grid--3">
          <label class="adm-checkbox-label vc-toggle">
            <input type="checkbox" class="adm-checkbox" name="tracking[mobile_reference_enabled]" value="1" <?php echo !empty($saved['tracking']['mobile_reference_enabled']) ? 'checked' : ''; ?>>
            <span class="vc-toggle__track" aria-hidden="true"></span><span>Mobile Number + Booking Reference (Basic status, no OTP cost)</span>
          </label>
          <label class="adm-checkbox-label vc-toggle">
            <input type="checkbox" class="adm-checkbox" name="tracking[direct_link_enabled]" value="1" <?php echo !empty($saved['tracking']['direct_link_enabled']) ? 'checked' : ''; ?>>
            <span class="vc-toggle__track" aria-hidden="true"></span><span>Secure Direct Tracking Link (Full details &amp; documents)</span>
          </label>
          <label class="adm-checkbox-label vc-toggle">
            <input type="checkbox" class="adm-checkbox" name="tracking[mobile_otp_enabled]" value="1" disabled>
            <span class="vc-toggle__track" aria-hidden="true"></span><span>Mobile Number + OTP (Disabled — Deferred)</span>
          </label>
        </div>
      </div></section>

      <section class="adm-card"><div class="adm-card__body mod-stack">
        <h2 class="adm-card__title">Existing Business Rules (Reused)</h2>
        <div class="mod-form-actions">
          <a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e(admin_page_url('booking-policies.php?kind=advance')); ?>">Advance Policies</a>
          <a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e(admin_page_url('booking-policies.php?kind=cancellation')); ?>">Cancellation Policies</a>
          <a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e(admin_page_url('fares.php?type=one-way')); ?>">Pricing &amp; Packages</a>
          <a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e(admin_page_url('special-services.php')); ?>">Special Services</a>
          <a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e(admin_page_url('company-profile.php')); ?>">Company Profile</a>
        </div>
      </div></section>

      <?php if ($canEdit): ?>
        <div class="mod-form-actions">
          <button type="submit" class="adm-btn adm-btn--primary">Save Booking Settings</button>
          <button type="reset" class="adm-btn adm-btn--ghost">Reset</button>
        </div>
      <?php endif; ?>
    </fieldset>
  </form>
</div>
<?php require __DIR__ . '/includes/app-footer.php'; ?>
