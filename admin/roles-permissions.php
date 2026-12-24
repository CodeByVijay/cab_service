<?php
require_once __DIR__ . '/includes/admin-config.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/data/staff-accounts.php';
require_once __DIR__ . '/includes/billing-fields.php';

$active_menu    = 'users';
$active_submenu = 'roles-permissions';
$page_heading   = 'Roles & Permissions';
$breadcrumbs    = ['Users & Permissions', 'Roles & Permissions'];
$staff          = cab_require_admin('users.roles-permissions.view');
$actor          = (int) $staff['id'];
$db             = cab_pdo();
$canCreate      = cab_admin_can($db, $actor, 'users.roles-permissions.create');
$canEdit        = cab_admin_can($db, $actor, 'users.roles-permissions.edit');
$actorIsOwner   = staff_actor_is_owner($db, $actor);
$actorAllowed   = array_flip(staff_actor_permission_ids($db, $actor));

$extra_css = ['assets/css/modules.css', 'assets/css/billing.css'];
$extra_js  = ['assets/js/modules.js', 'assets/js/staff-account.js'];
$pageUrl   = admin_page_url('roles-permissions.php');

$mode = $_GET['action'] ?? 'list';
$id   = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$id   = ($id === false || $id === null) ? null : (int) $id;
if ($id !== null && $mode === 'list') {
    $mode = 'edit';
}
if (!in_array($mode, ['list', 'add', 'edit'], true)) {
    $mode = 'list';
}

$role = $id !== null ? staff_role_find($db, $id) : null;
if ($id !== null && !$role) {
    http_response_code(404);
    exit('Role not found.');
}
if (($mode === 'add' && !$canCreate) || ($mode === 'edit' && !$canEdit)) {
    http_response_code(403);
    exit('Access denied.');
}

$error  = '';
$notice = $_SESSION['role_notice'] ?? '';
unset($_SESSION['role_notice']);
$inputName = $role['name'] ?? '';
$inputCode = $role['code'] ?? '';
$selectedIds = $role ? array_flip($role['permission_ids']) : [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!cab_csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Access denied or expired form.');
    }
    if (($id === null && !$canCreate) || ($id !== null && !$canEdit)) {
        http_response_code(403);
        exit('Access denied.');
    }
    $inputName = is_string($_POST['name'] ?? null) ? $_POST['name'] : '';
    $inputCode = is_string($_POST['code'] ?? null) ? $_POST['code'] : '';
    $postedPerms = is_array($_POST['permissions'] ?? null) ? $_POST['permissions'] : [];
    $selectedIds = array_flip(array_map('intval', $postedPerms));
    try {
        $savedId = staff_role_save($db, $id, $inputName, $inputCode, $postedPerms, $actor);
        $_SESSION['role_notice'] = $id === null ? 'Custom role created.' : 'Role permissions updated.';
        header('Location: ' . $pageUrl . '?id=' . $savedId, true, 303);
        exit;
    } catch (DomainException $failure) {
        http_response_code(422);
        $error = $failure->getMessage();
    }
}

$roles  = staff_roles_list($db);
$groups = staff_permissions_grouped($db);
$isProtectedRole = $role && $role['code'] === 'owner';
$roleLockedForActor = $role && !$actorIsOwner && !staff_role_within_actor_scope($db, (int) $role['id'], $actor);
$readOnlyForm = $isProtectedRole || $roleLockedForActor;

require __DIR__ . '/includes/app-header.php';
?>
<div class="mod-stack">
  <div class="mod-head">
    <div>
      <h1 class="mod-head__title"><?php echo e($mode === 'add' ? 'Create Custom Role' : ($mode === 'edit' ? 'Edit Role: ' . $role['name'] : 'Roles & Permissions')); ?></h1>
      <p class="mod-head__sub">Configure custom roles with module-wise permissions. Staff can only grant permissions within their own authorized scope.</p>
    </div>
    <?php if ($mode === 'list' && $canCreate): ?>
      <a href="<?php echo e($pageUrl . '?action=add'); ?>" class="adm-btn adm-btn--primary adm-btn--sm"><i data-lucide="plus" aria-hidden="true"></i><span>Add Role</span></a>
    <?php elseif ($mode !== 'list'): ?>
      <a href="<?php echo e($pageUrl); ?>" class="adm-btn adm-btn--ghost adm-btn--sm">&larr; Back to Roles</a>
    <?php endif; ?>
  </div>

  <?php if ($error): ?><div class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <?php if ($notice): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($notice); ?></div><?php endif; ?>

  <?php if ($mode === 'list'): ?>
    <div class="mod-media-grid">
      <?php foreach ($roles as $r): ?>
      <article class="mod-record-card">
        <div class="mod-record-card__top">
          <div class="mod-record-card__title"><?php echo e($r['name']); ?></div>
          <span class="adm-badge adm-badge--<?php echo $r['code'] === 'owner' ? 'warning' : 'success'; ?>"><?php echo $r['code'] === 'owner' ? 'Protected' : 'Custom / Editable'; ?></span>
        </div>
        <p style="font-size:0.8125rem;color:var(--adm-muted);">Code: <?php echo e($r['code']); ?></p>
        <div style="font-size:0.8125rem;color:var(--adm-text-secondary);display:flex;gap:0.75rem;flex-wrap:wrap;">
          <span><strong><?php echo (int) $r['user_count']; ?></strong> user(s)</span>
          <span><strong><?php echo (int) $r['permission_count']; ?></strong> permission(s)</span>
        </div>
        <?php if ($canEdit && $r['code'] !== 'owner'): ?>
          <div style="margin-top:0.5rem;">
            <a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e($pageUrl . '?id=' . $r['id']); ?>">Configure Permissions</a>
          </div>
        <?php elseif ($r['code'] === 'owner'): ?>
          <div style="margin-top:0.5rem;font-size:0.75rem;color:var(--adm-muted);">Owner holds full protected system access.</div>
        <?php endif; ?>
      </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <form method="post" class="mod-stack" data-role-matrix>
      <?php billing_hidden(); ?>
      <?php if ($isProtectedRole): ?>
        <div class="adm-alert adm-alert--warning">The Owner Administrator role is protected and cannot be modified.</div>
      <?php elseif ($roleLockedForActor): ?>
        <div class="adm-alert adm-alert--warning">This role holds permissions outside your authorized scope and is read-only.</div>
      <?php elseif ($role && (int) $role['user_count'] > 0): ?>
        <div class="adm-alert adm-alert--info">This role is currently assigned to <?php echo (int) $role['user_count']; ?> user(s). Saving updates their active permissions on next request.</div>
      <?php endif; ?>

      <section class="adm-card"><div class="adm-card__body mod-form-grid mod-form-grid--3">
        <label class="adm-field">
          <span class="adm-label">Role Name *</span>
          <input type="text" class="adm-input" name="name" maxlength="100" value="<?php echo e($inputName); ?>" required <?php echo $readOnlyForm ? 'disabled' : ''; ?> placeholder="e.g. Booking Manager">
        </label>
        <label class="adm-field">
          <span class="adm-label">Role Code<?php echo $mode === 'add' ? ' (optional slug)' : ' (Read-only)'; ?></span>
          <input type="text" class="adm-input" name="code" maxlength="60" value="<?php echo e($inputCode); ?>" <?php echo ($mode === 'edit' || $readOnlyForm) ? 'readonly' : ''; ?> placeholder="booking-manager">
        </label>
      </div></section>

      <section class="adm-card">
        <div class="adm-card__header" style="flex-wrap:wrap;gap:0.75rem;">
          <div>
            <h2 class="adm-card__title">Module Permissions</h2>
            <p style="font-size:0.8125rem;color:var(--adm-muted);" data-perm-total>0 selected</p>
          </div>
          <div style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;">
            <input type="search" class="adm-input" style="min-width:200px;width:auto;" data-perm-search placeholder="Search permissions...">
            <?php if (!$readOnlyForm): ?>
              <button type="button" class="adm-btn adm-btn--soft adm-btn--sm" data-perm-select-all>Select All</button>
              <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-perm-clear-all>Clear All</button>
            <?php endif; ?>
          </div>
        </div>
        <div class="adm-card__body mod-stack" style="gap:0.65rem;">
          <?php foreach ($groups as $modCode => $group): ?>
            <details class="mod-record-card" data-perm-module="<?php echo e($modCode); ?>"<?php echo in_array($modCode, ['bookings', 'payments', 'users'], true) ? ' open' : ''; ?>>
              <summary style="cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:0.5rem;flex-wrap:wrap;font-family:var(--adm-font-display);font-weight:700;list-style:none;">
                <span style="display:inline-flex;align-items:center;gap:0.5rem;">
                  <input type="checkbox" class="adm-checkbox js-module-all" <?php echo $readOnlyForm ? 'disabled' : ''; ?> onclick="event.stopPropagation();">
                  <span><?php echo e($group['label']); ?></span>
                </span>
                <span style="display:inline-flex;align-items:center;gap:0.4rem;">
                  <span class="adm-badge adm-badge--neutral" data-module-count>0 / <?php echo count($group['permissions']); ?></span>
                  <?php if (!$readOnlyForm): ?>
                    <button type="button" class="adm-btn adm-btn--soft adm-btn--sm" data-module-select onclick="event.preventDefault();event.stopPropagation();">All</button>
                    <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-module-clear onclick="event.preventDefault();event.stopPropagation();">Clear</button>
                  <?php endif; ?>
                </span>
              </summary>
              <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:0.55rem;margin-top:0.65rem;padding-top:0.65rem;border-top:1px solid var(--adm-border-subtle);">
                <?php foreach ($group['permissions'] as $perm):
                  $permId = (int) $perm['id'];
                  $locked = $readOnlyForm || (!$actorIsOwner && !isset($actorAllowed[$permId]));
                  $checked = isset($selectedIds[$permId]);
                ?>
                  <label data-perm-item data-perm-text="<?php echo e($group['label'] . ' ' . $perm['code'] . ' ' . $perm['description']); ?>" style="display:flex;align-items:flex-start;gap:0.5rem;padding:0.55rem 0.65rem;min-height:44px;background:#FFFFFF;border:1px solid var(--adm-border-subtle);border-radius:8px;cursor:<?php echo $locked ? 'not-allowed' : 'pointer'; ?>;font-size:0.8125rem;">
                    <input type="checkbox" class="adm-checkbox js-perm-cb" name="permissions[]" value="<?php echo $permId; ?>"
                      <?php echo $checked ? 'checked' : ''; ?>
                      <?php echo $locked ? 'disabled data-permission-locked="1"' : ''; ?>>
                    <span>
                      <strong style="display:block;font-weight:600;"><?php echo e($perm['description']); ?></strong>
                      <span style="font-size:0.72rem;color:var(--adm-muted);"><?php echo e($perm['code']); ?></span>
                    </span>
                  </label>
                <?php endforeach; ?>
              </div>
            </details>
          <?php endforeach; ?>
        </div>
      </section>

      <?php if (!$readOnlyForm): ?>
        <div class="mod-form-actions">
          <button type="submit" class="adm-btn adm-btn--primary"><?php echo $mode === 'add' ? 'Create Role' : 'Save Permissions'; ?></button>
          <button type="reset" class="adm-btn adm-btn--ghost">Reset</button>
        </div>
      <?php endif; ?>
    </form>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/app-footer.php'; ?>
