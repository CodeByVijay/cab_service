<?php
require_once __DIR__ . '/includes/batch3-data.php';

$active_menu    = 'users';
$active_submenu = 'admin-users';
$page_heading   = 'Admin Users';
$breadcrumbs    = ['Users & Permissions', 'Admin Users'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
$tones = ['Active' => 'success', 'Invited' => 'info', 'Inactive' => 'neutral'];
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Admin Users</h1><p class="mod-head__sub">Manage staff accounts, assigned roles and invite statuses. Passwords are never displayed.</p></div>
    <button type="button" class="adm-btn adm-btn--primary adm-btn--sm" data-demo-action="Add Admin User" data-demo-detail="User creation & invitation emails will be connected during Backend B2."><i data-lucide="user-plus" aria-hidden="true"></i><span>Add User</span></button>
  </div>

  <section class="adm-card" data-list-root>
    <div class="mod-toolbar">
      <div class="mod-search"><i data-lucide="search" aria-hidden="true"></i><input type="search" id="usr-search" name="usr_search" data-list-search placeholder="Search name, username, role..."></div>
      <div class="mod-filters">
        <select id="usr-status" name="usr_status" class="mod-select" data-list-filter="status">
          <option value="all">All Statuses</option>
          <option value="Active">Active</option>
          <option value="Invited">Invited</option>
          <option value="Inactive">Inactive</option>
        </select>
      </div>
    </div>

    <div class="mod-desktop-view adm-table-wrap">
      <table class="adm-table">
        <thead><tr><th class="mod-sortable" data-sort-col>User</th><th>Username &amp; Contact</th><th class="mod-sortable" data-sort-col>Role</th><th>Last Login</th><th>Status</th><th style="text-align:right;">Action</th></tr></thead>
        <tbody>
          <?php foreach ($b3_admin_users as $u): ?>
          <tr data-list-item data-uid="<?php echo e($u['id']); ?>" data-status="<?php echo e($u['status']); ?>">
            <td><strong><?php echo e($u['name']); ?></strong><br><span style="font-size:0.72rem;color:var(--adm-muted);">Added <?php echo e($u['created']); ?></span></td>
            <td><?php echo e($u['username']); ?><br><span style="font-size:0.75rem;color:var(--adm-muted);"><?php echo e($u['email']); ?> · <?php echo e($u['phone']); ?></span></td>
            <td><span class="adm-badge adm-badge--neutral"><?php echo e($u['role']); ?></span></td>
            <td style="white-space:nowrap;font-size:0.8125rem;"><?php echo e($u['last_login']); ?></td>
            <td><span class="adm-badge adm-badge--<?php echo e($tones[$u['status']] ?? 'neutral'); ?>"><?php echo e($u['status']); ?></span></td>
            <td style="text-align:right;"><button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-demo-action="Manage <?php echo e($u['username']); ?>" data-demo-detail="Role & status changes are UI previews only.">Edit</button></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="mod-mobile-view">
      <?php foreach ($b3_admin_users as $u): ?>
      <article class="mod-record-card" data-list-item data-uid="<?php echo e($u['id']); ?>" data-status="<?php echo e($u['status']); ?>">
        <div class="mod-record-card__top"><div><div class="mod-record-card__title"><?php echo e($u['name']); ?></div><span class="mod-record-card__sub"><?php echo e($u['role']); ?> · <?php echo e($u['username']); ?></span></div><span class="adm-badge adm-badge--<?php echo e($tones[$u['status']] ?? 'neutral'); ?>"><?php echo e($u['status']); ?></span></div>
        <div class="mod-record-card__grid"><div><span>Email</span><strong><?php echo e($u['email']); ?></strong></div><div><span>Last Login</span><strong><?php echo e($u['last_login']); ?></strong></div></div>
      </article>
      <?php endforeach; ?>
    </div>
    <div class="mod-empty" data-list-empty hidden><strong>No users match</strong></div>
    <div class="mod-pagination"><span data-list-count></span></div>
  </section>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
