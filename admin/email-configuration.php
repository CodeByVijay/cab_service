<?php
require_once __DIR__ . '/includes/admin-config.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/data/notifications.php';
require_once __DIR__ . '/../app/notification-delivery.php';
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
$saved       = notif_company_config($db, 'email', notif_email_defaults($site));
$hasPassword = !empty($saved['password']);
$keyReady    = cab_secret_key_configured();
$demoBlocked = notif_demo_blocked();
$error       = '';
$notice      = $_SESSION['email_config_notice'] ?? '';
$testNotice  = $_SESSION['email_config_test_notice'] ?? '';
$testError   = $_SESSION['email_config_test_error'] ?? '';
unset($_SESSION['email_config_notice'], $_SESSION['email_config_test_notice'], $_SESSION['email_config_test_error']);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!cab_csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Access denied or expired form.');
    }
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : 'save';

    if ($action === 'test_connection' || $action === 'test_email') {
        if (!$canTest) {
            http_response_code(403);
            exit('Access denied.');
        }
        if ($demoBlocked) {
            $_SESSION['email_config_test_error'] = 'External SMTP tests and test emails are blocked on dedicated demo installations.';
        } elseif ($action === 'test_connection') {
            $res = notif_smtp_test_connection($saved);
            if ($res['ok']) {
                $_SESSION['email_config_test_notice'] = $res['message'];
            } else {
                $_SESSION['email_config_test_error'] = $res['message'];
            }
            cab_record_activity($db, $actor, 'settings.email-configuration.test-connection', $res['ok'] ? 'success' : 'failed');
        } else {
            $recipient = notif_clean_email((string) ($_POST['test_recipient'] ?? ''));
            if ($recipient === '') {
                $_SESSION['email_config_test_error'] = 'Enter a valid test recipient email address.';
            } else {
                $company = (string) ($site['business_name'] ?? 'VeloCab');
                $subject = 'SMTP Test Email — ' . $company;
                $body = '<p>Hello,</p><p>This is a test email from <strong>' . e($company) . '</strong> confirming that your SMTP configuration accepted this message.</p><p>Sent at: ' . gmdate('Y-m-d H:i:s') . ' UTC</p>';
                $res = notif_send_email($saved, $recipient, 'Test Recipient', $subject, $body, true);
                if ($res['ok']) {
                    $_SESSION['email_config_test_notice'] = $res['summary'] . ' (Note: provider acceptance does not guarantee inbox delivery.)';
                } else {
                    $_SESSION['email_config_test_error'] = $res['error'] ?: 'Test email failed.';
                }
                cab_record_activity($db, $actor, 'settings.email-configuration.test-email', $res['ok'] ? 'success' : 'failed');
            }
        }
        header('Location: ' . admin_page_url('email-configuration.php'), true, 303);
        exit;
    }

    if (!$canEdit) {
        http_response_code(403);
        exit('Access denied.');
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
      <p class="mod-head__sub">Configure SMTP settings for email delivery via local PHPMailer. Saved passwords are encrypted at rest and never displayed.</p>
    </div>
  </div>

  <?php if (!$keyReady): ?>
    <div class="adm-alert adm-alert--warning" role="alert">Encryption key missing: set <code>app_secret_key</code> (32+ random characters) in <code>config/database.local.php</code> before saving a new SMTP password.</div>
  <?php endif; ?>
  <?php if ($demoBlocked): ?>
    <div class="adm-alert adm-alert--info" role="status">Dedicated demo installation: external SMTP connections and test emails are blocked server-side regardless of Demo Mode.</div>
  <?php endif; ?>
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
          <input type="number" class="adm-input" name="port" min="1" max="65535" value="<?php echo (int) $saved['port']; ?>" placeholder="Enter SMTP port (e.g. 587)">
        </label>
        <label class="adm-field"><span class="adm-label">Encryption</span>
          <select class="adm-input" name="encryption">
            <option value="tls" <?php echo $saved['encryption'] === 'tls' ? 'selected' : ''; ?>>TLS (587)</option>
            <option value="ssl" <?php echo $saved['encryption'] === 'ssl' ? 'selected' : ''; ?>>SSL (465)</option>
            <option value="none" <?php echo $saved['encryption'] === 'none' ? 'selected' : ''; ?>>None (25)</option>
          </select>
        </label>
        <label class="adm-field"><span class="adm-label">Connection Timeout (seconds)</span>
          <input type="number" class="adm-input" name="timeout" min="5" max="60" value="<?php echo (int) $saved['timeout']; ?>" placeholder="Enter timeout in seconds">
        </label>
        <label class="adm-checkbox-label vc-toggle">
          <input type="checkbox" class="adm-checkbox" name="auth_enabled" value="1" <?php echo !empty($saved['auth_enabled']) ? 'checked' : ''; ?>>
          <span class="vc-toggle__track" aria-hidden="true"></span><span>SMTP Authentication</span>
        </label>
      </div>

      <div class="mod-form-grid mod-form-grid--3" data-smtp-auth-field>
        <label class="adm-field"><span class="adm-label">SMTP Username</span>
          <input type="text" class="adm-input" name="username" value="<?php echo e($saved['username']); ?>" placeholder="Enter SMTP username" autocomplete="off">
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
          <input type="text" class="adm-input" name="sender_name" value="<?php echo e($saved['sender_name']); ?>" placeholder="Enter sender display name">
        </label>
        <label class="adm-field"><span class="adm-label">Sender Email<span data-required-mark aria-hidden="true" hidden> *</span></span>
          <input type="email" class="adm-input" name="sender_email" value="<?php echo e($saved['sender_email']); ?>" placeholder="Enter sender email address">
        </label>
        <label class="adm-field"><span class="adm-label">Reply-To Name</span>
          <input type="text" class="adm-input" name="reply_to_name" value="<?php echo e($saved['reply_to_name']); ?>" placeholder="Enter reply-to name">
        </label>
        <label class="adm-field"><span class="adm-label">Reply-To Email</span>
          <input type="email" class="adm-input" name="reply_to_email" value="<?php echo e($saved['reply_to_email']); ?>" placeholder="Enter reply-to email address">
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
    <?php if ($testNotice): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($testNotice); ?></div><?php endif; ?>
    <?php if ($testError): ?><div class="adm-alert adm-alert--warning" role="alert"><?php echo e($testError); ?></div><?php endif; ?>
    <p style="font-size:0.84375rem;color:var(--adm-muted);">Tests use the currently saved configuration. Save changes first before running a test.</p>
    <form method="post" class="mod-stack">
      <?php billing_hidden(); ?>
      <div class="mod-form-grid mod-form-grid--3">
        <label class="adm-field"><span class="adm-label">Test Recipient Email</span>
          <input type="email" class="adm-input" name="test_recipient" placeholder="recipient@example.com" <?php echo ($canTest && !$demoBlocked) ? '' : 'disabled'; ?>>
        </label>
      </div>
      <div class="mod-form-actions">
        <button type="submit" name="action" value="test_connection" class="adm-btn adm-btn--soft" <?php echo ($canTest && !$demoBlocked) ? '' : 'disabled'; ?>>Test SMTP Connection</button>
        <button type="submit" name="action" value="test_email" class="adm-btn adm-btn--primary" <?php echo ($canTest && !$demoBlocked) ? '' : 'disabled'; ?>>Send Test Email</button>
      </div>
    </form>
  </div></section>
</div>
<?php require __DIR__ . '/includes/app-footer.php'; ?>
