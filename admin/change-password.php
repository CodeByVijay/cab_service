<?php
$active_menu    = 'account';
$active_submenu = 'change-password';
$page_heading   = 'Change Password';
$breadcrumbs    = ['My Account', 'Change Password'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Change Password</h1><p class="mod-head__sub">Minimum 8 characters. Longer passwords and passphrases are supported (UI validation preview only).</p></div>
    <a href="<?php echo e(admin_page_url('my-profile.php')); ?>" class="adm-btn adm-btn--ghost adm-btn--sm">&larr; Back to Profile</a>
  </div>

  <div class="adm-alert adm-alert--warning">
    <i data-lucide="info" aria-hidden="true"></i>
    <span>UI Preview Only: This screen validates length and confirmation locally. It does not change your real account password or touch Backend B1 auth.</span>
  </div>

  <form class="adm-card" id="cpw-form" style="max-width:560px;" novalidate>
    <div class="adm-card__body mod-stack">
      <div class="adm-field">
        <label for="cpw-current" class="adm-label">Current Password *</label>
        <input type="password" id="cpw-current" name="current_password" class="adm-input" autocomplete="current-password" required>
      </div>
      <div class="adm-field">
        <label for="cpw-new" class="adm-label">New Password (min 8 chars) *</label>
        <input type="password" id="cpw-new" name="new_password" class="adm-input" autocomplete="new-password" required>
        <div class="adm-progress" style="margin-top:0.35rem;"><div class="adm-progress__bar" id="cpw-bar" style="width:0%;"></div></div>
        <span id="cpw-hint" style="font-size:0.75rem;color:var(--adm-muted);">Enter at least 8 characters.</span>
      </div>
      <div class="adm-field">
        <label for="cpw-confirm" class="adm-label">Confirm New Password *</label>
        <input type="password" id="cpw-confirm" name="confirm_password" class="adm-input" autocomplete="new-password" required>
      </div>
      <div class="mod-form-actions">
        <button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Validate Password Form</button>
      </div>
    </div>
  </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var np = document.getElementById('cpw-new');
  var bar = document.getElementById('cpw-bar');
  var hint = document.getElementById('cpw-hint');
  var form = document.getElementById('cpw-form');
  if (np) {
    np.addEventListener('input', function () {
      var len = np.value.length;
      var pct = Math.min(100, Math.round((len / 16) * 100));
      bar.style.width = pct + '%';
      bar.className = 'adm-progress__bar ' + (len >= 12 ? 'adm-progress__bar--success' : (len >= 8 ? 'adm-progress__bar--warning' : ''));
      hint.textContent = len === 0 ? 'Enter at least 8 characters.' : (len < 8 ? 'Too short (' + len + '/8 min).' : (len >= 12 ? 'Strong length (' + len + ' chars).' : 'Acceptable length (' + len + ' chars).'));
    });
  }
  if (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var c = document.getElementById('cpw-current').value;
      var n = np.value;
      var cf = document.getElementById('cpw-confirm').value;
      if (!c) { window.VeloCabAdmin.toast('Enter your current password.'); return; }
      if (n.length < 8) { window.VeloCabAdmin.toast('New password must be at least 8 characters.'); return; }
      if (n !== cf) { window.VeloCabAdmin.toast('New password and confirmation do not match.'); return; }
      window.VeloCabAdmin.toast('UI Preview: Password rules passed (no password was updated).');
    });
  }
});
</script>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
