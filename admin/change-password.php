<?php
require_once __DIR__ . '/includes/admin-config.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/data/staff-accounts.php';
require_once __DIR__ . '/includes/billing-fields.php';

$active_menu    = 'account';
$active_submenu = 'change-password';
$page_heading   = 'Change Password';
$breadcrumbs    = ['My Account', 'Change Password'];
$staff          = cab_require_admin('account.change-password.view');
$userId         = (int) $staff['id'];
$db             = cab_pdo();
$canChange      = cab_admin_can($db, $userId, 'account.change-password.change');
$mustChange     = staff_must_change_password($db, $userId);

$extra_css = ['assets/css/modules.css'];
$extra_js  = ['assets/js/modules.js', 'assets/js/staff-account.js'];
$error     = '';
$notice    = $_SESSION['password_notice'] ?? '';
unset($_SESSION['password_notice']);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!$canChange || !cab_csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Access denied or expired form.');
    }
    $current = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
    $newPw   = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
    $confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
    try {
        if ($current === '') {
            throw new DomainException('Enter your current password.');
        }
        if ($newPw !== $confirm) {
            throw new DomainException('New password and confirmation do not match.');
        }
        $newVersion = staff_change_own_password($db, $userId, $current, $newPw);
        // Keep current session valid while all other sessions are invalidated.
        if (session_regenerate_id(true)) {
            $_SESSION['admin']['version'] = $newVersion;
            $_SESSION['admin']['seen']    = time();
        } else {
            $_SESSION['admin']['version'] = $newVersion;
        }
        $_SESSION['password_notice'] = 'Your password has been updated. Other active sessions have been signed out.';
        header('Location: ' . admin_page_url('change-password.php'), true, 303);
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
      <h1 class="mod-head__title">Change Password</h1>
      <p class="mod-head__sub">Use at least 8 characters (up to 72 bytes). Updating your password signs out other active sessions.</p>
    </div>
    <a href="<?php echo e(admin_page_url('my-profile.php')); ?>" class="adm-btn adm-btn--ghost adm-btn--sm">&larr; Back to Profile</a>
  </div>

  <?php if ($mustChange || isset($_GET['required'])): ?>
    <div class="adm-alert adm-alert--warning" role="alert">Please update your temporary password before continuing to other modules.</div>
  <?php endif; ?>
  <?php if ($error): ?><div class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <?php if ($notice): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($notice); ?></div><?php endif; ?>

  <form method="post" class="adm-card" style="max-width:560px;">
    <fieldset class="adm-card__body mod-stack" <?php echo $canChange ? '' : 'disabled'; ?>>
      <?php billing_hidden(); ?>
      <div class="adm-field">
        <label for="cpw-current" class="adm-label">Current Password <span class="mod-req">*</span></label>
        <div style="display:flex;gap:0.4rem;">
          <input type="password" id="cpw-current" name="current_password" class="adm-input" autocomplete="current-password" placeholder="Enter current password" required>
          <button type="button" class="adm-icon-btn" data-toggle-password="#cpw-current" aria-label="Show password" aria-pressed="false"><i data-lucide="eye" aria-hidden="true"></i></button>
        </div>
      </div>
      <div class="adm-field">
        <label for="cpw-new" class="adm-label">New Password (min 8 chars) <span class="mod-req">*</span></label>
        <div style="display:flex;gap:0.4rem;">
          <input type="password" id="cpw-new" name="new_password" class="adm-input" autocomplete="new-password" placeholder="Enter new password" required>
          <button type="button" class="adm-icon-btn" data-toggle-password="#cpw-new" aria-label="Show password" aria-pressed="false"><i data-lucide="eye" aria-hidden="true"></i></button>
        </div>
        <div class="adm-progress" style="margin-top:0.35rem;"><div class="adm-progress__bar" id="cpw-bar" style="width:0%;"></div></div>
        <span id="cpw-hint" class="adm-field__hint">Enter at least 8 characters (max 72 bytes).</span>
      </div>
      <div class="adm-field">
        <label for="cpw-confirm" class="adm-label">Confirm New Password <span class="mod-req">*</span></label>
        <div style="display:flex;gap:0.4rem;">
          <input type="password" id="cpw-confirm" name="confirm_password" class="adm-input" autocomplete="new-password" placeholder="Re-enter new password" required>
          <button type="button" class="adm-icon-btn" data-toggle-password="#cpw-confirm" aria-label="Show password" aria-pressed="false"><i data-lucide="eye" aria-hidden="true"></i></button>
        </div>
        <span id="cpw-match" class="adm-field__hint"></span>
      </div>
      <?php if ($canChange): ?>
        <div class="mod-form-actions">
          <button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Update Password</button>
        </div>
      <?php endif; ?>
    </fieldset>
  </form>
</div>
<?php require __DIR__ . '/includes/app-footer.php'; ?>
