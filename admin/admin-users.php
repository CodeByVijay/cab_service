<?php
require_once __DIR__ . '/includes/admin-config.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/data/staff-accounts.php';
require_once __DIR__ . '/includes/billing-fields.php';

$active_menu    = 'users';
$active_submenu = 'admin-users';
$page_heading   = 'Admin Users';
$breadcrumbs    = ['Users & Permissions', 'Admin Users'];
$staff          = cab_require_admin('users.admin-users.view');
$actor          = (int) $staff['id'];
$db             = cab_pdo();
$canCreate      = cab_admin_can($db, $actor, 'users.admin-users.create');
$canEdit        = cab_admin_can($db, $actor, 'users.admin-users.edit');
$canDeactivate  = cab_admin_can($db, $actor, 'users.admin-users.deactivate');
$actorIsOwner   = staff_actor_is_owner($db, $actor);

$extra_css = ['assets/css/modules.css', 'assets/css/billing.css'];
$extra_js  = ['assets/js/modules.js', 'assets/js/staff-account.js'];
$pageUrl   = admin_page_url('admin-users.php');

$mode = $_GET['action'] ?? 'list';
$id   = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$id   = ($id === false || $id === null) ? null : (int) $id;
if ($id !== null && $mode === 'list') {
    $mode = 'view';
}
if (!in_array($mode, ['list', 'add', 'edit', 'view'], true)) {
    $mode = 'list';
}

$record = $id !== null ? staff_find($db, $id) : null;
if ($id !== null && !$record) {
    http_response_code(404);
    exit('Staff account not found.');
}
if (($mode === 'add' && !$canCreate) || ($mode === 'edit' && !$canEdit)) {
    http_response_code(403);
    exit('Access denied.');
}

$error  = '';
$notice = $_SESSION['staff_notice'] ?? '';
unset($_SESSION['staff_notice']);
$input  = $record ?: ['status' => 'active', 'role_id' => ''];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!cab_csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Access denied or expired form.');
    }
    $operation = $_POST['operation'] ?? '';
    try {
        if ($operation === 'save') {
            if (($id === null && !$canCreate) || ($id !== null && !$canEdit)) {
                http_response_code(403);
                exit('Access denied.');
            }
            $input = array_filter($_POST, 'is_string');
            if ($id !== null && empty($_POST['reset_password_enabled'])) {
                $input['password'] = '';
                $input['password_confirm'] = '';
            }
            $savedId = staff_save($db, $id, $input, $actor);
            $_SESSION['staff_notice'] = $id === null
                ? 'Staff account created. Password change is required on first login.'
                : 'Staff account updated.';
            header('Location: ' . $pageUrl . '?id=' . $savedId, true, 303);
            exit;
        } elseif ($operation === 'status' && $id !== null) {
            if (!$canDeactivate) {
                http_response_code(403);
                exit('Access denied.');
            }
            staff_set_status($db, $id, (string) ($_POST['status'] ?? ''), $actor);
            $_SESSION['staff_notice'] = 'Staff status updated.';
            header('Location: ' . $pageUrl . '?id=' . $id, true, 303);
            exit;
        }
    } catch (DomainException $failure) {
        http_response_code(422);
        $error = $failure->getMessage();
    }
}

$assignableRoles = staff_assignable_roles($db, $actor);
$allRoles        = staff_roles_list($db);
$filters = [
    'q'       => is_string($_GET['q'] ?? null) ? $_GET['q'] : '',
    'status'  => is_string($_GET['status'] ?? null) ? $_GET['status'] : '',
    'role_id' => is_string($_GET['role_id'] ?? null) ? $_GET['role_id'] : '',
];
$size = (int) ($_GET['size'] ?? 25);
$page = (int) ($_GET['page'] ?? 1);
$list = $mode === 'list' ? staff_list($db, $filters, $page, $size) : ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1, 'size' => 25];

require __DIR__ . '/includes/app-header.php';
?>
<div class="mod-stack">
  <div class="mod-head">
    <div>
      <h1 class="mod-head__title"><?php echo e($mode === 'add' ? 'Add Staff User' : ($mode === 'edit' ? 'Edit Staff User' : ($mode === 'view' ? $record['display_name'] : 'Admin Users'))); ?></h1>
      <p class="mod-head__sub">Manage staff accounts, roles, access status and password resets. Passwords are never displayed.</p>
    </div>
    <?php if ($mode === 'list' && $canCreate): ?>
      <a href="<?php echo e($pageUrl . '?action=add'); ?>" class="adm-btn adm-btn--primary adm-btn--sm"><i data-lucide="user-plus" aria-hidden="true"></i><span>Add User</span></a>
    <?php elseif ($mode !== 'list'): ?>
      <a href="<?php echo e($pageUrl); ?>" class="adm-btn adm-btn--ghost adm-btn--sm">&larr; Back to Users</a>
    <?php endif; ?>
  </div>

  <?php if ($error): ?><div class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <?php if ($notice): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($notice); ?></div><?php endif; ?>

  <?php if ($mode === 'list'): ?>
    <form class="adm-card" method="get">
      <div class="adm-card__body mod-form-grid mod-form-grid--3">
        <label class="adm-field">
          <span class="adm-label">Search</span>
          <input type="search" class="adm-input" name="q" value="<?php echo e($filters['q']); ?>" placeholder="Name, username, email, mobile...">
        </label>
        <label class="adm-field">
          <span class="adm-label">Status</span>
          <select class="adm-input" name="status" data-searchable="true">
            <option value="">All Statuses</option>
            <option value="active" <?php echo $filters['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
            <option value="inactive" <?php echo $filters['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
          </select>
        </label>
        <label class="adm-field">
          <span class="adm-label">Role</span>
          <select class="adm-input" name="role_id" data-searchable="true">
            <option value="">All Roles</option>
            <?php foreach ($allRoles as $role): ?>
              <option value="<?php echo (int) $role['id']; ?>" <?php echo (string) $filters['role_id'] === (string) $role['id'] ? 'selected' : ''; ?>><?php echo e($role['name']); ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <div class="mod-form-actions">
          <button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Filter</button>
          <a href="<?php echo e($pageUrl); ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Clear</a>
        </div>
      </div>
    </form>

    <?php if (!$list['rows']): ?>
      <div class="adm-card mod-empty"><strong>No matching staff users found.</strong></div>
    <?php else: ?>
      <div class="adm-card adm-table-wrap mod-desktop-view">
        <table class="adm-table">
          <thead>
            <tr><th>User</th><th>Contact</th><th>Role</th><th>Last Login</th><th>Status</th><th style="text-align:right;">Action</th></tr>
          </thead>
          <tbody>
            <?php foreach ($list['rows'] as $u): ?>
            <tr>
              <td>
                <strong><?php echo e($u['display_name']); ?></strong>
                <?php if ((int) $u['owner_slot'] === 1): ?> <span class="adm-badge adm-badge--warning">Owner</span><?php endif; ?>
                <?php if (!empty($u['must_change_password'])): ?> <span class="adm-badge adm-badge--info">Password Reset Due</span><?php endif; ?>
                <br><span style="font-size:0.75rem;color:var(--adm-muted);"><?php echo e($u['username']); ?></span>
              </td>
              <td><?php echo e($u['email']); ?><?php if (!empty($u['mobile'])): ?><br><span style="font-size:0.75rem;color:var(--adm-muted);"><?php echo e($u['mobile']); ?></span><?php endif; ?></td>
              <td><span class="adm-badge adm-badge--neutral"><?php echo e($u['role_name']); ?></span></td>
              <td style="white-space:nowrap;font-size:0.8125rem;"><?php echo $u['last_login_at'] ? e(substr($u['last_login_at'], 0, 16) . ' UTC') : 'Never'; ?></td>
              <td><span class="adm-badge adm-badge--<?php echo $u['status'] === 'active' ? 'success' : 'neutral'; ?>"><?php echo e(ucfirst($u['status'])); ?></span></td>
              <td style="text-align:right;white-space:nowrap;">
                <a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e($pageUrl . '?id=' . $u['id']); ?>">View</a>
                <?php if ($canEdit && ((int) $u['owner_slot'] !== 1 || $actorIsOwner)): ?>
                  <a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?php echo e($pageUrl . '?id=' . $u['id'] . '&action=edit'); ?>">Edit</a>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="mod-mobile-view mod-stack">
        <?php foreach ($list['rows'] as $u): ?>
        <article class="adm-card"><div class="adm-card__body mod-stack">
          <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:0.5rem;">
            <div>
              <strong><?php echo e($u['display_name']); ?></strong>
              <?php if ((int) $u['owner_slot'] === 1): ?> <span class="adm-badge adm-badge--warning">Owner</span><?php endif; ?>
              <div style="font-size:0.8rem;color:var(--adm-muted);"><?php echo e($u['role_name'] . ' · ' . $u['username']); ?></div>
            </div>
            <span class="adm-badge adm-badge--<?php echo $u['status'] === 'active' ? 'success' : 'neutral'; ?>"><?php echo e(ucfirst($u['status'])); ?></span>
          </div>
          <div style="font-size:0.8125rem;color:var(--adm-muted);overflow-wrap:anywhere;">
            <?php echo e($u['email']); ?><?php if (!empty($u['mobile'])): ?> · <?php echo e($u['mobile']); ?><?php endif; ?>
          </div>
          <div class="mod-form-actions">
            <a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e($pageUrl . '?id=' . $u['id']); ?>">View</a>
            <?php if ($canEdit && ((int) $u['owner_slot'] !== 1 || $actorIsOwner)): ?>
              <a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?php echo e($pageUrl . '?id=' . $u['id'] . '&action=edit'); ?>">Edit</a>
            <?php endif; ?>
          </div>
        </div></article>
        <?php endforeach; ?>
      </div>

      <nav class="mod-pagination" aria-label="Staff pages">
        <span><?php echo (int) $list['total']; ?> staff user(s) · Page <?php echo (int) $list['page']; ?> of <?php echo (int) $list['pages']; ?></span>
        <div class="mod-pagination__btns">
          <?php if ($list['page'] > 1): ?>
            <a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e($pageUrl . '?' . http_build_query($filters + ['size' => $list['size'], 'page' => $list['page'] - 1])); ?>">Previous</a>
          <?php endif; ?>
          <?php if ($list['page'] < $list['pages']): ?>
            <a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e($pageUrl . '?' . http_build_query($filters + ['size' => $list['size'], 'page' => $list['page'] + 1])); ?>">Next</a>
          <?php endif; ?>
        </div>
      </nav>
    <?php endif; ?>

  <?php elseif ($mode === 'view'): ?>
    <?php $isOwnerTarget = (int) $record['owner_slot'] === 1; ?>
    <section class="adm-card"><div class="adm-card__body mod-stack">
      <div class="mod-form-actions" style="align-items:center;">
        <span class="adm-badge adm-badge--<?php echo $record['status'] === 'active' ? 'success' : 'neutral'; ?>"><?php echo e(ucfirst($record['status'])); ?></span>
        <?php if ($isOwnerTarget): ?><span class="adm-badge adm-badge--warning">Protected Owner Account</span><?php endif; ?>
        <?php if (!empty($record['must_change_password'])): ?><span class="adm-badge adm-badge--info">Password change required on next login</span><?php endif; ?>
      </div>
      <dl class="mod-form-grid mod-form-grid--3">
        <div><dt class="adm-label">Full Name</dt><dd><?php echo e($record['display_name']); ?></dd></div>
        <div><dt class="adm-label">Username</dt><dd><?php echo e($record['username']); ?></dd></div>
        <div><dt class="adm-label">Role</dt><dd><?php echo e($record['role_name']); ?></dd></div>
        <div><dt class="adm-label">Email</dt><dd><?php echo e($record['email']); ?></dd></div>
        <div><dt class="adm-label">Mobile</dt><dd><?php echo e($record['mobile'] ?: '—'); ?></dd></div>
        <div><dt class="adm-label">Last Login</dt><dd><?php echo $record['last_login_at'] ? e(substr($record['last_login_at'], 0, 16) . ' UTC') : 'Never'; ?></dd></div>
      </dl>
      <div class="mod-form-actions">
        <?php if ($canEdit && (!$isOwnerTarget || $actorIsOwner)): ?>
          <a href="<?php echo e($pageUrl . '?id=' . $record['id'] . '&action=edit'); ?>" class="adm-btn adm-btn--primary adm-btn--sm">Edit User</a>
        <?php endif; ?>
        <?php if ($canDeactivate && !$isOwnerTarget && (int) $record['id'] !== $actor && ($actorIsOwner || staff_role_within_actor_scope($db, (int) $record['role_id'], $actor))): ?>
          <form method="post">
            <?php billing_hidden(); ?>
            <input type="hidden" name="operation" value="status">
            <input type="hidden" name="status" value="<?php echo $record['status'] === 'active' ? 'inactive' : 'active'; ?>">
            <button type="submit" class="adm-btn adm-btn--ghost adm-btn--sm"><?php echo $record['status'] === 'active' ? 'Deactivate Account' : 'Activate Account'; ?></button>
          </form>
        <?php endif; ?>
      </div>
    </div></section>

  <?php else: ?>
    <?php $isOwnerTarget = $record && (int) $record['owner_slot'] === 1; ?>
    <form method="post" class="adm-card" data-staff-form><div class="adm-card__body mod-stack">
      <?php billing_hidden(); ?>
      <input type="hidden" name="operation" value="save">
      <?php if ($isOwnerTarget): ?>
        <div class="adm-alert adm-alert--warning">Owner account role and active status are protected and cannot be changed.</div>
      <?php endif; ?>
      <div class="mod-form-grid mod-form-grid--3">
        <label class="adm-field">
          <span class="adm-label">Full Name *</span>
          <input type="text" class="adm-input" name="display_name" maxlength="120" value="<?php echo e($input['display_name'] ?? ''); ?>" placeholder="Enter full name" required>
        </label>
        <label class="adm-field">
          <span class="adm-label">Username<?php echo $mode === 'add' ? ' *' : ' (Read-only)'; ?></span>
          <input type="text" class="adm-input" name="username" maxlength="80" value="<?php echo e($input['username'] ?? ''); ?>" placeholder="<?php echo $mode === 'add' ? 'Enter username' : ''; ?>" <?php echo $mode === 'add' ? 'required autocomplete="off"' : 'readonly'; ?>>
        </label>
        <label class="adm-field">
          <span class="adm-label">Email *</span>
          <input type="email" class="adm-input" name="email" maxlength="254" value="<?php echo e($input['email'] ?? ''); ?>" placeholder="Enter email address" required>
        </label>
        <label class="adm-field">
          <span class="adm-label">Mobile</span>
          <input type="tel" class="adm-input" name="mobile" maxlength="20" value="<?php echo e($input['mobile'] ?? ''); ?>" placeholder="+91 9876543210">
        </label>
        <label class="adm-field">
          <span class="adm-label">Role *</span>
          <?php if ($isOwnerTarget): ?>
            <input type="text" class="adm-input" value="<?php echo e($record['role_name']); ?>" readonly>
          <?php else: ?>
            <select class="adm-input" name="role_id" data-searchable="true" required>
              <option value="">Select role</option>
              <?php foreach ($assignableRoles as $role): ?>
                <?php if ($role['code'] === 'owner') { continue; } ?>
                <option value="<?php echo (int) $role['id']; ?>" <?php echo (string) ($input['role_id'] ?? '') === (string) $role['id'] ? 'selected' : ''; ?>><?php echo e($role['name']); ?></option>
              <?php endforeach; ?>
            </select>
          <?php endif; ?>
        </label>
        <label class="adm-field">
          <span class="adm-label">Account Status *</span>
          <?php if ($isOwnerTarget || ($record && (int) $record['id'] === $actor)): ?>
            <input type="text" class="adm-input" value="Active (Protected)" readonly>
            <input type="hidden" name="status" value="active">
          <?php else: ?>
            <select class="adm-input" name="status" required>
              <option value="active" <?php echo ($input['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
              <option value="inactive" <?php echo ($input['status'] ?? 'active') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
            </select>
          <?php endif; ?>
        </label>
      </div>

      <?php if ($mode === 'add'): ?>
        <div class="mod-form-grid mod-form-grid--3">
          <div class="adm-field">
            <label class="adm-label" for="staff-password">Initial Password (min 8 chars) *</label>
            <div style="display:flex;gap:0.4rem;">
              <input type="password" id="staff-password" class="adm-input" name="password" placeholder="Enter initial password" autocomplete="new-password" required>
              <button type="button" class="adm-icon-btn" data-toggle-password="#staff-password" aria-label="Show password" aria-pressed="false"><i data-lucide="eye" aria-hidden="true"></i></button>
            </div>
          </div>
          <div class="adm-field">
            <label class="adm-label" for="staff-password-confirm">Confirm Password *</label>
            <div style="display:flex;gap:0.4rem;">
              <input type="password" id="staff-password-confirm" class="adm-input" name="password_confirm" placeholder="Re-enter initial password" autocomplete="new-password" required>
              <button type="button" class="adm-icon-btn" data-toggle-password="#staff-password-confirm" aria-label="Show password" aria-pressed="false"><i data-lucide="eye" aria-hidden="true"></i></button>
            </div>
          </div>
        </div>
        <p style="font-size:0.8125rem;color:var(--adm-muted);">Newly created staff must change their password on first login.</p>
      <?php else: ?>
        <label class="adm-checkbox-label vc-toggle">
          <input type="checkbox" class="adm-checkbox" name="reset_password_enabled" value="1" data-reset-password-toggle <?php echo !empty($_POST['reset_password_enabled']) ? 'checked' : ''; ?>>
          <span class="vc-toggle__track" aria-hidden="true"></span>
          <span>Reset this user's password</span>
        </label>
        <div class="mod-form-grid mod-form-grid--3" data-reset-password-fields hidden>
          <div class="adm-field">
            <label class="adm-label" for="staff-reset-password">New Password (min 8 chars) *</label>
            <div style="display:flex;gap:0.4rem;">
              <input type="password" id="staff-reset-password" class="adm-input" name="password" placeholder="Enter new password" autocomplete="new-password" disabled>
              <button type="button" class="adm-icon-btn" data-toggle-password="#staff-reset-password" aria-label="Show password" aria-pressed="false"><i data-lucide="eye" aria-hidden="true"></i></button>
            </div>
          </div>
          <div class="adm-field">
            <label class="adm-label" for="staff-reset-confirm">Confirm New Password *</label>
            <div style="display:flex;gap:0.4rem;">
              <input type="password" id="staff-reset-confirm" class="adm-input" name="password_confirm" placeholder="Re-enter new password" autocomplete="new-password" disabled>
              <button type="button" class="adm-icon-btn" data-toggle-password="#staff-reset-confirm" aria-label="Show password" aria-pressed="false"><i data-lucide="eye" aria-hidden="true"></i></button>
            </div>
          </div>
          <label class="adm-checkbox-label vc-toggle">
            <input type="checkbox" class="adm-checkbox" name="must_change_password" value="1" checked disabled>
            <span class="vc-toggle__track" aria-hidden="true"></span>
            <span>Require change on next login</span>
          </label>
        </div>
      <?php endif; ?>

      <div class="mod-form-actions">
        <button type="submit" class="adm-btn adm-btn--primary"><?php echo $mode === 'add' ? 'Create Staff Account' : 'Save Changes'; ?></button>
        <button type="reset" class="adm-btn adm-btn--ghost">Reset</button>
      </div>
    </div></form>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/app-footer.php'; ?>
