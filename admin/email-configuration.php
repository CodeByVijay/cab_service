<?php
require_once __DIR__ . '/includes/admin-config.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/data/notifications.php';
require_once __DIR__ . '/includes/billing-fields.php';

$active_menu    = 'settings';
$active_submenu = 'email-configuration';
$page_heading   = 'Email Configuration';
$breadcrumbs    = ['Settings', 'Email Configuration'];
$staff          = cab_require_admin('settings.email-configuration.view');
$actor          = (int) $staff['id'];
$db             = cab_pdo();
$canEdit        = cab_admin_can($db, $actor, 'settings.email-configuration.edit');
$canTest        = cab_admin_can($db, $actor, 'settings.email-configuration.test');

$extra_css = ['assets/css/modules.css', 'assets/css/billing.css'];
$extra_js  = ['assets/js/modules.js', 'assets/js/notifications.js'];
$saved     = notif_company_config($db, 'email', notif_email_defaults($site));
$hasPassword = !empty($saved['password']);
$error     = '';
$notice    = $_SESSION['email_config_notice'] ?? '';
unset($_SESSION['email_config_notice']);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!$canEdit || !cab_csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Access denied or expired form.');
    }
    try {
        notif_email_save($db, $_POST, $saved, $actor);
        $_SESSION['email_config_notice'] = 'Email configuration saved. No test email was sent.';
        header('Location: ' . admin_page_url('email-configuration.php'), true, 303);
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
      <h1 class="mod-head__title">Email Configuration</h1>
      <p class="mod-head__sub">Configure SMTP settings for future E4 email delivery. Saved passwords are never displayed.</p>
    </div>
  </div>

  <?php if ($error): ?><div class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <?php if ($notice): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($notice); ?></div><?php endif; ?>

  <form method="post" class="adm-card" data-email-config>
    <fieldset class="adm-card__body mod-stack" <?php echo $canEdit ? '' : 'disabled'; ?>>
      <?php billing_hidden(); ?>
      <label class="adm-checkbox-label vc-toggle">
        <input type="checkbox" class="adm-checkbox" name="enabled" value="1" <?php echo !empty($saved['enabled']) ? 'checked' : ''; ?>>
        <span class="vc-toggle__track" aria-hidden="true"></span><span>Enable Email Sending</span>
      </label>

      <div class="mod-form-grid mod-form-grid--3">
        <label class="adm-field"><span class="adm-label">SMTP Host<span data-required-mark aria-hidden="true" hidden> *</span></span>
          <input type="text" class="adm-input" name="host" value="<?php echo e($saved['host']); ?>" placeholder="smtp.example.com">
        </label>
        <label class="adm-field"><span class="adm-label">SMTP Port</span>
          <input type="number" class="adm-input" name="port" min="1" max="65535" value="<?php echo (int) $saved['port']; ?>">
        </label>
        <label class="adm-field"><span class="adm-label">Encryption</span>
          <select class="adm-input" name="encryption">
            <option value="tls" <?php echo $saved['encryption'] === 'tls' ? 'selected' : ''; ?>>TLS (587)</option>
            <option value="ssl" <?php echo $saved['encryption'] === 'ssl' ? 'selected' : ''; ?>>SSL (465)</option>
            <option value="none" <?php echo $saved['encryption'] === 'none' ? 'selected' : ''; ?>>None (25)</option>
          </select>
        </label>
        <label class="adm-field"><span class="adm-label">Connection Timeout (seconds)</span>
          <input type="number" class="adm-input" name="timeout" min="5" max="60" value="<?php echo (int) $saved['timeout']; ?>">
        </label>
        <label class="adm-checkbox-label vc-toggle">
          <input type="checkbox" class="adm-checkbox" name="auth_enabled" value="1" <?php echo !empty($saved['auth_enabled']) ? 'checked' : ''; ?>>
          <span class="vc-toggle__track" aria-hidden="true"></span><span>SMTP Authentication</span>
        </label>
      </div>

      <div class="mod-form-grid mod-form-grid--3" data-smtp-auth-field>
        <label class="adm-field"><span class="adm-label">SMTP Username</span>
          <input type="text" class="adm-input" name="username" value="<?php echo e($saved['username']); ?>" autocomplete="off">
        </label>
        <label class="adm-field"><span class="adm-label">SMTP Password (<?php echo $hasPassword ? 'Saved — Masked' : 'Not set'; ?>)</span>
          <input type="password" class="adm-input" name="password" value="" placeholder="<?php echo $hasPassword ? 'Leave blank to keep saved password' : 'Enter SMTP password'; ?>" autocomplete="new-password">
        </label>
        <?php if ($hasPassword): ?>
        <label class="adm-checkbox-label vc-toggle">
          <input type="checkbox" class="adm-checkbox" name="remove_password" value="1">
          <span class="vc-toggle__track" aria-hidden="true"></span><span>Remove saved password</span>
        </label>
        <?php endif; ?>
      </div>

      <div class="mod-form-grid mod-form-grid--3">
        <label class="adm-field"><span class="adm-label">Sender Name</span>
          <input type="text" class="adm-input" name="sender_name" value="<?php echo e($saved['sender_name']); ?>">
        </label>
        <label class="adm-field"><span class="adm-label">Sender Email<span data-required-mark aria-hidden="true" hidden> *</span></span>
          <input type="email" class="adm-input" name="sender_email" value="<?php echo e($saved['sender_email']); ?>">
        </label>
        <label class="adm-field"><span class="adm-label">Reply-To Name</span>
          <input type="text" class="adm-input" name="reply_to_name" value="<?php echo e($saved['reply_to_name']); ?>">
        </label>
        <label class="adm-field"><span class="adm-label">Reply-To Email</span>
          <input type="email" class="adm-input" name="reply_to_email" value="<?php echo e($saved['reply_to_email']); ?>">
        </label>
        <label class="adm-field mod-span-2"><span class="adm-label">Internal Notification Recipients (comma-separated emails)</span>
          <input type="text" class="adm-input" name="internal_recipients" value="<?php echo e($saved['internal_recipients']); ?>" placeholder="ops@example.com, accounts@example.com">
        </label>
      </div>

      <?php if ($canEdit): ?>
        <div class="mod-form-actions">
          <button type="submit" class="adm-btn adm-btn--primary">Save Email Configuration</button>
          <button type="reset" class="adm-btn adm-btn--ghost">Reset</button>
        </div>
      <?php endif; ?>
    </fieldset>
  </form>

  <section class="adm-card"><div class="adm-card__body mod-stack">
    <h2 class="adm-card__title">Test Configuration</h2>
    <div class="adm-alert adm-alert--info" role="status">Integration pending: SMTP connection tests and test email delivery are disabled until Codex implements the E4 email adapter.</div>
    <div class="mod-form-grid mod-form-grid--3">
      <label class="adm-field"><span class="adm-label">Test Recipient Email</span>
        <input type="email" class="adm-input" placeholder="recipient@example.com" disabled>
      </label>
    </div>
    <div class="mod-form-actions">
      <button type="button" class="adm-btn adm-btn--soft" disabled <?php echo $canTest ? '' : 'title="Permission required"'; ?>>Test SMTP Connection</button>
      <button type="button" class="adm-btn adm-btn--primary" disabled <?php echo $canTest ? '' : 'title="Permission required"'; ?>>Send Test Email</button>
    </div>
  </div></section>
</div>
<?php require __DIR__ . '/includes/app-footer.php'; ?>
