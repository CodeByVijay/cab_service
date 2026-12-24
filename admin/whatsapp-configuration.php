<?php
require_once __DIR__ . '/includes/admin-config.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/data/notifications.php';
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
$saved     = notif_company_config($db, 'whatsapp', notif_whatsapp_defaults($site));
$hasCred   = !empty($saved['credential']);
$hasVerify = !empty($saved['verify_token']);
$waTemplates = notif_templates_list($db, ['channel' => 'whatsapp', 'status' => 'active']);
$error     = '';
$notice    = $_SESSION['wa_config_notice'] ?? '';
unset($_SESSION['wa_config_notice']);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!$canEdit || !cab_csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Access denied or expired form.');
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
        <span class="adm-badge adm-badge--<?php echo !empty($saved['enabled']) ? 'warning' : 'neutral'; ?>"><?php echo !empty($saved['enabled']) ? 'Configured (Adapter Pending)' : 'Disabled'; ?></span>
      </div>

      <div class="mod-form-grid mod-form-grid--3">
        <label class="adm-field"><span class="adm-label">Provider</span>
          <select class="adm-input" name="provider">
            <option value="meta_cloud" <?php echo $saved['provider'] === 'meta_cloud' ? 'selected' : ''; ?>>Meta WhatsApp Cloud API</option>
            <option value="compatible_api" <?php echo $saved['provider'] === 'compatible_api' ? 'selected' : ''; ?>>Compatible Provider API</option>
          </select>
        </label>
        <label class="adm-field"><span class="adm-label">Provider Display Name</span>
          <input type="text" class="adm-input" name="provider_name" value="<?php echo e($saved['provider_name']); ?>">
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
          <input type="number" class="adm-input" name="timeout" min="5" max="60" value="<?php echo (int) $saved['timeout']; ?>">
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
          <input type="tel" class="adm-input" name="sender_number" value="<?php echo e($saved['sender_number']); ?>">
        </label>
        <label class="adm-field"><span class="adm-label">Default Country Calling Code</span>
          <input type="text" class="adm-input" name="default_calling_code" value="<?php echo e($saved['default_calling_code']); ?>" placeholder="+91">
        </label>
        <label class="adm-field" data-wa-provider="meta_cloud"><span class="adm-label">Phone Number ID<span data-required-mark aria-hidden="true" hidden> *</span></span>
          <input type="text" class="adm-input" name="phone_number_id" value="<?php echo e($saved['phone_number_id']); ?>" autocomplete="off">
        </label>
        <label class="adm-field" data-wa-provider="meta_cloud"><span class="adm-label">Business Account ID</span>
          <input type="text" class="adm-input" name="business_account_id" value="<?php echo e($saved['business_account_id']); ?>" autocomplete="off">
        </label>
        <label class="adm-field"><span class="adm-label">Default Template Name</span>
          <input type="text" class="adm-input" name="default_template_name" value="<?php echo e($saved['default_template_name']); ?>">
        </label>
        <label class="adm-field"><span class="adm-label">Default Template Language</span>
          <input type="text" class="adm-input" name="default_template_lang" value="<?php echo e($saved['default_template_lang']); ?>" placeholder="en / hi">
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
    <div class="adm-alert adm-alert--info" role="status">Integration pending: WhatsApp API connection tests and test message delivery are disabled until Codex implements provider adapters in E4.</div>
    <div class="mod-form-grid mod-form-grid--3">
      <label class="adm-field"><span class="adm-label">Test Recipient Mobile (with country code)</span>
        <input type="tel" class="adm-input" placeholder="+91 9876543210" disabled>
      </label>
      <label class="adm-field"><span class="adm-label">Test Template</span>
        <select class="adm-input" disabled>
          <option value="">Select template</option>
          <?php foreach ($waTemplates as $tpl): ?><option value="<?php echo (int) $tpl['id']; ?>"><?php echo e($tpl['name']); ?></option><?php endforeach; ?>
        </select>
      </label>
    </div>
    <div class="mod-form-actions">
      <button type="button" class="adm-btn adm-btn--soft" disabled <?php echo $canTest ? '' : 'title="Permission required"'; ?>>Test API Connection</button>
      <button type="button" class="adm-btn adm-btn--primary" disabled <?php echo $canTest ? '' : 'title="Permission required"'; ?>>Send Test WhatsApp Message</button>
    </div>
  </div></section>
</div>
<?php require __DIR__ . '/includes/app-footer.php'; ?>
