<?php
require_once __DIR__ . '/includes/admin-config.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/data/notifications.php';
require_once __DIR__ . '/includes/billing-fields.php';

$active_menu    = 'notifications';
$active_submenu = 'notification-settings';
$page_heading   = 'Notification Settings';
$breadcrumbs    = ['Notifications', 'Notification Settings'];
$staff          = cab_require_admin('notifications.notification-settings.view');
$actor          = (int) $staff['id'];
$db             = cab_pdo();
$canEdit        = cab_admin_can($db, $actor, 'notifications.notification-settings.edit');

$extra_css = ['assets/css/modules.css', 'assets/css/billing.css'];
$extra_js  = ['assets/js/modules.js', 'assets/js/notifications.js'];
$notice    = $_SESSION['notif_settings_notice'] ?? '';
unset($_SESSION['notif_settings_notice']);
$error     = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!$canEdit || !cab_csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Access denied or expired form.');
    }
    try {
        notif_events_save($db, $_POST['global'] ?? [], is_array($_POST['events'] ?? null) ? $_POST['events'] : [], $actor);
        $_SESSION['notif_settings_notice'] = 'Notification settings saved.';
        header('Location: ' . admin_page_url('notification-settings.php'), true, 303);
        exit;
    } catch (Throwable $failure) {
        http_response_code(422);
        $error = 'Unable to save notification settings. Verify that database/notification_management.sql has been applied.';
    }
}

$global    = notif_company_config($db, 'notifications', notif_settings_defaults());
$events    = notif_events_list($db);
$templates = notif_templates_list($db, ['status' => 'active']);
$channels  = notif_channels();
$recipients = notif_recipients();

$tplByEvent = [];
foreach ($templates as $tpl) {
    $tplByEvent[$tpl['event_key']][$tpl['channel']][] = $tpl;
}

require __DIR__ . '/includes/app-header.php';
?>
<div class="mod-stack">
  <div class="mod-head">
    <div>
      <h1 class="mod-head__title">Notification Settings</h1>
      <p class="mod-head__sub">Configure global channels and event-wise delivery rules. External delivery stays disabled by default until SMTP or WhatsApp credentials are configured and enabled.</p>
    </div>
    <a href="<?php echo e(admin_page_url('message-templates.php')); ?>" class="adm-btn adm-btn--soft adm-btn--sm">Message Templates</a>
  </div>

  <?php if ($error): ?><div class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <?php if ($notice): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($notice); ?></div><?php endif; ?>
  <?php if (!$events): ?><div class="adm-alert adm-alert--warning">No events loaded. Apply <code>database/notification_management.sql</code> to initialize notification events.</div><?php endif; ?>

  <form method="post" class="mod-stack" data-notif-settings>
    <fieldset class="adm-card" <?php echo $canEdit ? '' : 'disabled'; ?>>
      <div class="adm-card__body mod-stack">
        <?php billing_hidden(); ?>
        <h2 class="adm-card__title">Global &amp; Channel Controls</h2>
        <div class="mod-form-grid mod-form-grid--3">
          <label class="adm-checkbox-label vc-toggle">
            <input type="checkbox" class="adm-checkbox" name="global[global_enabled]" value="1" <?php echo !empty($global['global_enabled']) ? 'checked' : ''; ?>>
            <span class="vc-toggle__track" aria-hidden="true"></span><span>Enable External Delivery (Global)</span>
          </label>
          <label class="adm-checkbox-label vc-toggle">
            <input type="checkbox" class="adm-checkbox" name="global[in_app_enabled]" value="1" data-channel-toggle <?php echo !empty($global['in_app_enabled']) ? 'checked' : ''; ?>>
            <span class="vc-toggle__track" aria-hidden="true"></span><span>In-App Notifications</span>
          </label>
          <label class="adm-checkbox-label vc-toggle">
            <input type="checkbox" class="adm-checkbox" name="global[email_enabled]" value="1" data-channel-toggle <?php echo !empty($global['email_enabled']) ? 'checked' : ''; ?>>
            <span class="vc-toggle__track" aria-hidden="true"></span><span>Email Channel</span>
          </label>
          <label class="adm-checkbox-label vc-toggle">
            <input type="checkbox" class="adm-checkbox" name="global[whatsapp_enabled]" value="1" data-channel-toggle <?php echo !empty($global['whatsapp_enabled']) ? 'checked' : ''; ?>>
            <span class="vc-toggle__track" aria-hidden="true"></span><span>WhatsApp Channel</span>
          </label>
          <label class="adm-checkbox-label vc-toggle">
            <input type="checkbox" class="adm-checkbox" name="global[sms_enabled]" value="1" data-channel-toggle <?php echo !empty($global['sms_enabled']) ? 'checked' : ''; ?>>
            <span class="vc-toggle__track" aria-hidden="true"></span><span>SMS Channel</span>
          </label>
        </div>
      </div>
    </fieldset>

    <?php if ($events): ?>
      <fieldset class="mod-stack" <?php echo $canEdit ? '' : 'disabled'; ?>>
        <?php foreach ($events as $ev):
          $evId = (int) $ev['id'];
          $evRecipients = json_decode($ev['recipients_json'], true) ?: [];
          $evChannels   = json_decode($ev['channels_json'], true) ?: [];
          $evTemplates  = json_decode($ev['template_ids_json'], true) ?: [];
        ?>
        <details class="adm-card" data-event-row>
          <summary class="adm-card__body" style="cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:0.5rem;flex-wrap:wrap;list-style:none;">
            <span><strong><?php echo e($ev['label']); ?></strong> <span class="adm-badge adm-badge--neutral"><?php echo e($ev['event_group']); ?></span></span>
            <span class="adm-badge adm-badge--<?php echo !empty($ev['is_enabled']) ? 'success' : 'neutral'; ?>"><?php echo !empty($ev['is_enabled']) ? 'Enabled' : 'Disabled'; ?></span>
          </summary>
          <div class="adm-card__body mod-stack" style="border-top:1px solid var(--adm-border-subtle);">
            <label class="adm-checkbox-label vc-toggle">
              <input type="checkbox" class="adm-checkbox" name="events[<?php echo $evId; ?>][is_enabled]" value="1" <?php echo !empty($ev['is_enabled']) ? 'checked' : ''; ?>>
              <span class="vc-toggle__track" aria-hidden="true"></span><span>Enable event rule</span>
            </label>
            <div class="mod-form-grid mod-form-grid--3">
              <div>
                <span class="adm-label">Recipients</span>
                <div style="display:flex;flex-wrap:wrap;gap:0.65rem;margin-top:0.35rem;">
                  <?php foreach ($recipients as $rk => $rl): ?>
                    <label style="display:inline-flex;align-items:center;gap:0.35rem;min-height:36px;">
                      <input type="checkbox" class="adm-checkbox" name="events[<?php echo $evId; ?>][recipients][]" value="<?php echo e($rk); ?>" <?php echo in_array($rk, $evRecipients, true) ? 'checked' : ''; ?>>
                      <span><?php echo e($rl); ?></span>
                    </label>
                  <?php endforeach; ?>
                </div>
              </div>
              <div>
                <span class="adm-label">Channels</span>
                <div style="display:flex;flex-wrap:wrap;gap:0.65rem;margin-top:0.35rem;">
                  <?php foreach ($channels as $ck => $cl): ?>
                    <label style="display:inline-flex;align-items:center;gap:0.35rem;min-height:36px;">
                      <input type="checkbox" class="adm-checkbox" name="events[<?php echo $evId; ?>][channels][]" value="<?php echo e($ck); ?>" <?php echo in_array($ck, $evChannels, true) ? 'checked' : ''; ?>>
                      <span><?php echo e($cl); ?></span>
                    </label>
                  <?php endforeach; ?>
                </div>
              </div>
              <div class="mod-form-grid">
                <label class="adm-field"><span class="adm-label">Delivery Timing</span>
                  <select class="adm-input" name="events[<?php echo $evId; ?>][delivery_timing]" data-event-timing>
                    <option value="immediate" <?php echo $ev['delivery_timing'] === 'immediate' ? 'selected' : ''; ?>>Immediate</option>
                    <option value="scheduled" <?php echo $ev['delivery_timing'] === 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                  </select>
                </label>
                <label class="adm-field" data-delay-wrap><span class="adm-label">Offset / Delay (min)</span>
                  <input type="number" class="adm-input" name="events[<?php echo $evId; ?>][delay_minutes]" min="0" max="10080" value="<?php echo (int) $ev['delay_minutes']; ?>" placeholder="Enter delay in minutes" data-event-delay>
                </label>
              </div>
            </div>
            <div class="mod-form-grid mod-form-grid--3">
              <?php foreach ($channels as $ck => $cl):
                $opts = $tplByEvent[$ev['event_key']][$ck] ?? [];
              ?>
                <label class="adm-field"><span class="adm-label"><?php echo e($cl); ?> Template</span>
                  <select class="adm-input" name="events[<?php echo $evId; ?>][templates][<?php echo e($ck); ?>]">
                    <option value="">Default / None</option>
                    <?php foreach ($opts as $tpl): ?>
                      <option value="<?php echo (int) $tpl['id']; ?>" <?php echo (int) ($evTemplates[$ck] ?? 0) === (int) $tpl['id'] ? 'selected' : ''; ?>><?php echo e($tpl['name']); ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        </details>
        <?php endforeach; ?>
      </fieldset>
    <?php endif; ?>

    <?php if ($canEdit && $events): ?>
      <div class="mod-form-actions">
        <button type="submit" class="adm-btn adm-btn--primary">Save Notification Settings</button>
        <button type="reset" class="adm-btn adm-btn--ghost">Reset</button>
      </div>
    <?php endif; ?>
  </form>
</div>
<?php require __DIR__ . '/includes/app-footer.php'; ?>
