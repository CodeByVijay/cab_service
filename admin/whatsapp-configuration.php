<?php
require_once __DIR__ . '/includes/admin-config.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/data/notifications.php';
require_once __DIR__ . '/../app/notification-delivery.php';
require_once __DIR__ . '/includes/billing-fields.php';

$active_menu    = 'settings';
$active_submenu = 'whatsapp-configuration';
$page_heading   = 'WhatsApp Configuration';
$breadcrumbs    = ['Settings', 'WhatsApp Configuration'];
$staff          = cab_require_admin('settings.whatsapp-configuration.view');
$actor          = (int) $staff['id'];
$db             = cab_pdo();
$canEdit        = cab_admin_can($db, $actor, 'settings.whatsapp-configuration.edit');
$canTest        = cab_admin_can($db, $actor, 'settings.whatsapp-configuration.test');

$extra_css = ['assets/css/modules.css', 'assets/css/billing.css'];
$extra_js  = ['assets/js/modules.js', 'assets/js/notifications.js'];
$saved       = notif_company_config($db, 'whatsapp', notif_whatsapp_defaults($site));
$hasCred     = !empty($saved['credential']);
$hasVerify   = !empty($saved['verify_token']);
$keyReady    = cab_secret_key_configured();
$demoBlocked = notif_demo_blocked();
$waTemplates = notif_templates_list($db, ['channel' => 'whatsapp', 'status' => 'active']);
$error       = '';
$notice      = $_SESSION['wa_config_notice'] ?? '';
$testNotice  = $_SESSION['wa_config_test_notice'] ?? '';
$testError   = $_SESSION['wa_config_test_error'] ?? '';
unset($_SESSION['wa_config_notice'], $_SESSION['wa_config_test_notice'], $_SESSION['wa_config_test_error']);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!cab_csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Access denied or expired form.');
    }
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : 'save';

    if ($action === 'test_connection' || $action === 'test_message') {
        if (!$canTest) {
            http_response_code(403);
            exit('Access denied.');
        }
        if ($demoBlocked) {
            $_SESSION['wa_config_test_error'] = 'External WhatsApp tests and test messages are blocked on dedicated demo installations.';
        } elseif ($action === 'test_connection') {
            $res = notif_whatsapp_test_connection($saved);
            if ($res['ok']) {
                $_SESSION['wa_config_test_notice'] = $res['message'];
            } else {
                $_SESSION['wa_config_test_error'] = $res['message'];
            }
            cab_record_activity($db, $actor, 'settings.whatsapp-configuration.test-connection', $res['ok'] ? 'success' : 'failed');
        } else {
            $mobile = is_string($_POST['test_mobile'] ?? null) ? trim($_POST['test_mobile']) : '';
            $tplId = (int) ($_POST['test_template_id'] ?? 0);
            $waOptions = [];
            $body = 'Test message from ' . ($site['business_name'] ?? 'VeloCab') . ' at ' . gmdate('Y-m-d H:i:s') . ' UTC.';
            if ($tplId > 0) {
                $tpl = notif_template_find($db, $tplId);
                if ($tpl && $tpl['channel'] === 'whatsapp') {
                    $waOptions['template_name'] = (string) $tpl['provider_template_name'];
                    $waOptions['template_lang'] = (string) ($tpl['provider_template_lang'] ?: $tpl['language']);
                    $body = notif_render_template((string) $tpl['body'], notif_sample_values($site), false);
                }
            }
            $res = notif_send_whatsapp($saved, $mobile, $body, $waOptions);
            if ($res['ok']) {
                $_SESSION['wa_config_test_notice'] = $res['summary'] . ' (Note: provider acceptance does not guarantee recipient delivery.)';
            } else {
                $_SESSION['wa_config_test_error'] = $res['error'] ?: 'Test WhatsApp message failed.';
            }
            cab_record_activity($db, $actor, 'settings.whatsapp-configuration.test-message', $res['ok'] ? 'success' : 'failed');
        }
        header('Location: ' . admin_page_url('whatsapp-configuration.php'), true, 303);
        exit;
    }

    if (!$canEdit) {
        http_response_code(403);
        exit('Access denied.');
    }
    try {
        notif_whatsapp_save($db, $_POST, $saved, $actor);
        $_SESSION['wa_config_notice'] = 'WhatsApp configuration saved. No API call or message was sent.';
        header('Location: ' . admin_page_url('whatsapp-configuration.php'), true, 303);
        exit;
    } catch (DomainException $failure) {
        http_response_code(422);
        $error = $failure->getMessage();
    }
}

require __DIR__ . '/includes/app-header.php';
?>
<div class="mod-stack">
  <div class="mod-head">
    <div>
      <h1 class="mod-head__title">WhatsApp Configuration</h1>
      <p class="mod-head__sub">Provider configuration foundation for Meta WhatsApp Cloud API and compatible providers. Saved credentials are never displayed.</p>
    </div>
    <a href="<?php echo e(admin_page_url('message-templates.php')); ?>" class="adm-btn adm-btn--soft adm-btn--sm">Message Templates</a>
  </div>

  <?php if (!$keyReady): ?>
    <div class="adm-alert adm-alert--warning" role="alert">Encryption key missing: set <code>app_secret_key</code> (32+ random characters) in <code>config/database.local.php</code> before saving new WhatsApp credentials.</div>
  <?php endif; ?>
  <?php if ($demoBlocked): ?>
    <div class="adm-alert adm-alert--info" role="status">Dedicated demo installation: external WhatsApp API calls and test messages are blocked server-side regardless of Demo Mode.</div>
  <?php endif; ?>
  <?php if ($error): ?><div class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <?php if ($notice): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($notice); ?></div><?php endif; ?>

  <form method="post" class="adm-card" data-whatsapp-config>
    <fieldset class="adm-card__body mod-stack" <?php echo $canEdit ? '' : 'disabled'; ?>>
      <?php billing_hidden(); ?>
      <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.5rem;">
        <label class="adm-checkbox-label vc-toggle">
          <input type="checkbox" class="adm-checkbox" name="enabled" value="1" <?php echo !empty($saved['enabled']) ? 'checked' : ''; ?>>
          <span class="vc-toggle__track" aria-hidden="true"></span><span>Enable WhatsApp Sending</span>
        </label>
        <span class="adm-badge adm-badge--<?php echo !empty($saved['enabled']) ? 'success' : 'neutral'; ?>"><?php echo !empty($saved['enabled']) ? 'Enabled' : 'Disabled'; ?></span>
      </div>

      <div class="mod-form-grid mod-form-grid--3">
        <label class="adm-field"><span class="adm-label">Provider</span>
          <select class="adm-input" name="provider">
            <option value="meta_cloud" <?php echo $saved['provider'] === 'meta_cloud' ? 'selected' : ''; ?>>Meta WhatsApp Cloud API</option>
            <option value="compatible_api" <?php echo $saved['provider'] === 'compatible_api' ? 'selected' : ''; ?>>Compatible Provider API</option>
          </select>
        </label>
        <label class="adm-field"><span class="adm-label">Provider Display Name</span>
          <input type="text" class="adm-input" name="provider_name" value="<?php echo e($saved['provider_name']); ?>" placeholder="Enter provider display name">
        </label>
        <label class="adm-field"><span class="adm-label">API Base URL (HTTPS)<span data-required-mark aria-hidden="true" hidden> *</span></span>
          <input type="url" class="adm-input" name="api_base_url" value="<?php echo e($saved['api_base_url']); ?>" placeholder="https://graph.facebook.com">
        </label>
        <label class="adm-field"><span class="adm-label">Endpoint Path</span>
          <input type="text" class="adm-input" name="endpoint_path" value="<?php echo e($saved['endpoint_path']); ?>" placeholder="/v21.0">
        </label>
        <label class="adm-field"><span class="adm-label">Authentication Type</span>
          <select class="adm-input" name="auth_type">
            <option value="bearer_token" <?php echo $saved['auth_type'] === 'bearer_token' ? 'selected' : ''; ?>>Bearer Token</option>
            <option value="api_key" <?php echo $saved['auth_type'] === 'api_key' ? 'selected' : ''; ?>>API Key</option>
            <option value="none" <?php echo $saved['auth_type'] === 'none' ? 'selected' : ''; ?>>None</option>
          </select>
        </label>
        <label class="adm-field"><span class="adm-label">Connection Timeout (seconds)</span>
          <input type="number" class="adm-input" name="timeout" min="5" max="60" value="<?php echo (int) $saved['timeout']; ?>" placeholder="Enter timeout in seconds">
        </label>
      </div>

      <div class="mod-form-grid mod-form-grid--3" data-wa-cred-field>
        <label class="adm-field"><span class="adm-label">API Credential / Token (<?php echo $hasCred ? 'Saved — Masked' : 'Not set'; ?>)</span>
          <input type="password" class="adm-input" name="credential" value="" placeholder="<?php echo $hasCred ? 'Leave blank to keep saved credential' : 'Enter token or API key'; ?>" autocomplete="new-password">
        </label>
        <?php if ($hasCred): ?>
        <label class="adm-checkbox-label vc-toggle">
          <input type="checkbox" class="adm-checkbox" name="remove_credential" value="1">
          <span class="vc-toggle__track" aria-hidden="true"></span><span>Remove saved credential</span>
        </label>
        <?php endif; ?>
      </div>

      <div class="mod-form-grid mod-form-grid--3">
        <label class="adm-field"><span class="adm-label">Webhook Verify Token (<?php echo $hasVerify ? 'Saved — Masked' : 'Not set'; ?>)</span>
          <input type="password" class="adm-input" name="verify_token" value="" placeholder="<?php echo $hasVerify ? 'Leave blank to keep saved token' : 'Optional verify token'; ?>" autocomplete="new-password">
        </label>
        <?php if ($hasVerify): ?>
        <label class="adm-checkbox-label vc-toggle">
          <input type="checkbox" class="adm-checkbox" name="remove_verify_token" value="1">
          <span class="vc-toggle__track" aria-hidden="true"></span><span>Remove verify token</span>
        </label>
        <?php endif; ?>
      </div>

      <div class="mod-form-grid mod-form-grid--3">
        <label class="adm-field"><span class="adm-label">Sender Number</span>
          <input type="tel" class="adm-input" name="sender_number" value="<?php echo e($saved['sender_number']); ?>" placeholder="Enter WhatsApp sender number">
        </label>
        <label class="adm-field"><span class="adm-label">Default Country Calling Code</span>
          <input type="text" class="adm-input" name="default_calling_code" value="<?php echo e($saved['default_calling_code']); ?>" placeholder="+91">
        </label>
        <label class="adm-field" data-wa-provider="meta_cloud"><span class="adm-label">Phone Number ID<span data-required-mark aria-hidden="true" hidden> *</span></span>
          <input type="text" class="adm-input" name="phone_number_id" value="<?php echo e($saved['phone_number_id']); ?>" placeholder="Enter Meta phone number ID" autocomplete="off">
        </label>
        <label class="adm-field" data-wa-provider="meta_cloud"><span class="adm-label">Business Account ID</span>
          <input type="text" class="adm-input" name="business_account_id" value="<?php echo e($saved['business_account_id']); ?>" placeholder="Enter Meta business account ID" autocomplete="off">
        </label>
        <label class="adm-field"><span class="adm-label">Default Template Name</span>
          <input type="text" class="adm-input" name="default_template_name" value="<?php echo e($saved['default_template_name']); ?>" placeholder="Enter default template name">
        </label>
        <label class="adm-field"><span class="adm-label">Default Template Language</span>
          <input type="text" class="adm-input" name="default_template_lang" value="<?php echo e($saved['default_template_lang']); ?>" placeholder="en / hi">
        </label>
      </div>

      <div class="mod-form-grid" data-wa-provider="compatible_api">
        <label class="adm-field"><span class="adm-label">Custom Request Headers (JSON)</span>
          <textarea class="mod-textarea" name="request_headers_json" rows="3" placeholder='{"X-Custom-Header":"{{credential}}"}'><?php echo e($saved['request_headers_json'] ?? ''); ?></textarea>
        </label>
        <label class="adm-field"><span class="adm-label">Payload Template (JSON)<span data-required-mark aria-hidden="true" hidden> *</span></span>
          <textarea class="mod-textarea" name="payload_template_json" rows="3" placeholder='{"to":"{{to}}","message":"{{message}}","template":"{{template_name}}","lang":"{{template_lang}}","params":"{{params_json}}"}'><?php echo e($saved['payload_template_json'] ?? ''); ?></textarea>
        </label>
        <label class="adm-field"><span class="adm-label">Success Response JSON Key (optional)</span>
          <input type="text" class="adm-input" name="success_response_key" value="<?php echo e($saved['success_response_key'] ?? ''); ?>" placeholder="status or data.ok">
        </label>
        <label class="adm-field"><span class="adm-label">Expected Success Value (optional)</span>
          <input type="text" class="adm-input" name="success_response_value" value="<?php echo e($saved['success_response_value'] ?? ''); ?>" placeholder="true or accepted">
        </label>
      </div>

      <?php if ($canEdit): ?>
        <div class="mod-form-actions">
          <button type="submit" class="adm-btn adm-btn--primary">Save WhatsApp Configuration</button>
          <button type="reset" class="adm-btn adm-btn--ghost">Reset</button>
        </div>
      <?php endif; ?>
    </fieldset>
  </form>

  <section class="adm-card"><div class="adm-card__body mod-stack">
    <h2 class="adm-card__title">Test Configuration</h2>
    <?php if ($testNotice): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($testNotice); ?></div><?php endif; ?>
    <?php if ($testError): ?><div class="adm-alert adm-alert--warning" role="alert"><?php echo e($testError); ?></div><?php endif; ?>
    <p style="font-size:0.84375rem;color:var(--adm-muted);">Tests use the currently saved HTTPS configuration. Only public HTTPS endpoints on port 443 are permitted.</p>
    <form method="post" class="mod-stack">
      <?php billing_hidden(); ?>
      <div class="mod-form-grid mod-form-grid--3">
        <label class="adm-field"><span class="adm-label">Test Recipient Mobile (with country code)</span>
          <input type="tel" class="adm-input" name="test_mobile" placeholder="+91 9876543210" <?php echo ($canTest && !$demoBlocked) ? '' : 'disabled'; ?>>
        </label>
        <label class="adm-field"><span class="adm-label">Test Template (optional)</span>
          <select class="adm-input" name="test_template_id" <?php echo ($canTest && !$demoBlocked) ? '' : 'disabled'; ?>>
            <option value="">Plain text test message</option>
            <?php foreach ($waTemplates as $tpl): ?><option value="<?php echo (int) $tpl['id']; ?>"><?php echo e($tpl['name']); ?></option><?php endforeach; ?>
          </select>
        </label>
      </div>
      <div class="mod-form-actions">
        <button type="submit" name="action" value="test_connection" class="adm-btn adm-btn--soft" <?php echo ($canTest && !$demoBlocked) ? '' : 'disabled'; ?>>Test API Connection</button>
        <button type="submit" name="action" value="test_message" class="adm-btn adm-btn--primary" <?php echo ($canTest && !$demoBlocked) ? '' : 'disabled'; ?>>Send Test WhatsApp Message</button>
      </div>
    </form>
  </div></section>
</div>
<?php require __DIR__ . '/includes/app-footer.php'; ?>
