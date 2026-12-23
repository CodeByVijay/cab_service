<?php
$active_menu    = 'account';
$active_submenu = 'my-profile';
$page_heading   = 'My Profile';
$breadcrumbs    = ['My Account', 'My Profile'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">My Profile</h1><p class="mod-head__sub">Your authenticated administrator account details (UI preview for updates).</p></div>
    <a href="<?php echo e(admin_page_url('change-password.php')); ?>" class="adm-btn adm-btn--soft adm-btn--sm">Change Password &rarr;</a>
  </div>

  <form class="adm-card" data-demo-form novalidate>
    <div class="adm-card__body mod-stack">
      <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
        <span class="adm-avatar" style="width:3.5rem;height:3.5rem;font-size:1.25rem;"><?php echo e($admin_initial); ?></span>
        <div>
          <strong style="display:block;font-family:var(--adm-font-display);font-size:1.1rem;"><?php echo e($admin_account['display_name']); ?></strong>
          <span style="font-size:0.8125rem;color:var(--adm-muted);"><?php echo e($admin_account['role_name'] ?? 'Administrator'); ?> · Active</span>
        </div>
      </div>

      <div class="mod-form-grid mod-form-grid--3">
        <div class="adm-field"><label class="adm-label">Full Name *</label><input type="text" class="adm-input" value="<?php echo e($admin_account['display_name']); ?>" required></div>
        <div class="adm-field"><label class="adm-label">Username (Read-only)</label><input type="text" class="adm-input" value="<?php echo e($admin_account['username'] ?? 'admin'); ?>" readonly></div>
        <div class="adm-field"><label class="adm-label">Email *</label><input type="email" class="adm-input" value="<?php echo e($admin_account['email'] ?? ''); ?>" required></div>
        <div class="adm-field"><label class="adm-label">Preferred Language</label><select class="adm-input"><option selected>English</option><option>Hindi</option></select></div>
        <div class="adm-field"><label class="adm-label">Timezone</label><select class="adm-input"><option selected>Asia/Kolkata</option><option>UTC</option></select></div>
        <div class="adm-field"><label class="adm-label">Role (Protected)</label><input type="text" class="adm-input" value="<?php echo e($admin_account['role_name'] ?? 'Administrator'); ?>" readonly></div>
      </div>

      <div class="adm-field">
        <label class="adm-label">Profile Photo (Local Preview)</label>
        <div class="mod-upload-zone">
          <input type="file" accept="image/*" data-image-preview="#profile-photo-preview">
          <div id="profile-photo-preview" class="mod-upload-previews"></div>
        </div>
      </div>

      <div class="mod-form-actions"><button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Validate Profile Changes</button></div>
    </div>
  </form>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
