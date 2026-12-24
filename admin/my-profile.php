<?php
require_once __DIR__ . '/includes/admin-config.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/data/staff-accounts.php';
require_once __DIR__ . '/includes/billing-fields.php';

$active_menu    = 'account';
$active_submenu = 'my-profile';
$page_heading   = 'My Profile';
$breadcrumbs    = ['My Account', 'My Profile'];
$staff          = cab_require_admin('account.my-profile.view');
$userId         = (int) $staff['id'];
$db             = cab_pdo();
$canEdit        = cab_admin_can($db, $userId, 'account.my-profile.edit');

$extra_css = ['assets/css/modules.css'];
$extra_js  = ['assets/js/modules.js'];

$profile = staff_find($db, $userId);
if (!$profile) {
    http_response_code(404);
    exit('Account not found.');
}
$error  = '';
$notice = $_SESSION['profile_notice'] ?? '';
unset($_SESSION['profile_notice']);
$input  = $profile;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!$canEdit || !cab_csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Access denied or expired form.');
    }
    $input = array_filter($_POST, 'is_string') + $profile;
    try {
        staff_profile_update(
            $db,
            $userId,
            (string) ($_POST['display_name'] ?? ''),
            (string) ($_POST['email'] ?? ''),
            (string) ($_POST['mobile'] ?? '')
        );
        $_SESSION['profile_notice'] = 'Profile updated.';
        header('Location: ' . admin_page_url('my-profile.php'), true, 303);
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
      <h1 class="mod-head__title">My Profile</h1>
      <p class="mod-head__sub">Manage your account name, email and mobile number.</p>
    </div>
    <a href="<?php echo e(admin_page_url('change-password.php')); ?>" class="adm-btn adm-btn--soft adm-btn--sm">Change Password &rarr;</a>
  </div>

  <?php if ($error): ?><div class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <?php if ($notice): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($notice); ?></div><?php endif; ?>

  <form method="post" class="adm-card">
    <fieldset class="adm-card__body mod-stack" <?php echo $canEdit ? '' : 'disabled'; ?>>
      <?php billing_hidden(); ?>
      <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
        <span class="adm-avatar" style="width:3.5rem;height:3.5rem;font-size:1.25rem;"><?php echo e($admin_initial); ?></span>
        <div>
          <strong style="display:block;font-family:var(--adm-font-display);font-size:1.1rem;"><?php echo e($profile['display_name']); ?></strong>
          <span style="font-size:0.8125rem;color:var(--adm-muted);"><?php echo e($profile['role_name']); ?> · Active</span>
        </div>
      </div>

      <div class="mod-form-grid mod-form-grid--3">
        <label class="adm-field">
          <span class="adm-label">Full Name <span class="mod-req">*</span></span>
          <input type="text" class="adm-input" name="display_name" maxlength="120" value="<?php echo e($input['display_name'] ?? ''); ?>" placeholder="Enter your full name" required>
        </label>
        <label class="adm-field">
          <span class="adm-label">Username (Read-only)</span>
          <input type="text" class="adm-input" value="<?php echo e($profile['username']); ?>" readonly>
        </label>
        <label class="adm-field">
          <span class="adm-label">Email <span class="mod-req">*</span></span>
          <input type="email" class="adm-input" name="email" maxlength="254" value="<?php echo e($input['email'] ?? ''); ?>" placeholder="Enter email address" required>
        </label>
        <label class="adm-field">
          <span class="adm-label">Mobile</span>
          <input type="tel" class="adm-input" name="mobile" maxlength="20" value="<?php echo e($input['mobile'] ?? ''); ?>" placeholder="Enter mobile number">
        </label>
        <label class="adm-field">
          <span class="adm-label">Role (Protected)</span>
          <input type="text" class="adm-input" value="<?php echo e($profile['role_name']); ?>" readonly>
        </label>
        <label class="adm-field">
          <span class="adm-label">Last Login</span>
          <input type="text" class="adm-input" value="<?php echo $profile['last_login_at'] ? e(substr($profile['last_login_at'], 0, 16) . ' UTC') : 'Never'; ?>" readonly>
        </label>
      </div>

      <?php if ($canEdit): ?>
        <div class="mod-form-actions">
          <button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Save Profile</button>
        </div>
      <?php endif; ?>
    </fieldset>
  </form>
</div>
<?php require __DIR__ . '/includes/app-footer.php'; ?>
