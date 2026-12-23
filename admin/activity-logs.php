<?php
require_once __DIR__ . '/includes/batch3-data.php';

$active_menu    = 'users';
$active_submenu = 'activity-logs';
$page_heading   = 'Activity Logs';
$breadcrumbs    = ['Users & Permissions', 'Activity Logs'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Activity Logs</h1><p class="mod-head__sub">Audit history preview. Sensitive secrets, tokens and passwords are never logged.</p></div>
  </div>

  <section class="adm-card" data-list-root>
    <div class="mod-toolbar">
      <div class="mod-search"><i data-lucide="search" aria-hidden="true"></i><input type="search" id="act-search" name="act_search" data-list-search placeholder="Search user, action, module, record..."></div>
      <div class="mod-filters">
        <select id="act-mod" name="act_mod" class="mod-select" data-list-filter="module">
          <option value="all">All Modules</option>
          <option value="Authentication">Authentication</option>
          <option value="Bookings">Bookings</option>
          <option value="Customers & CRM">Customers &amp; CRM</option>
          <option value="Payments & Billing">Payments &amp; Billing</option>
        </select>
      </div>
    </div>

    <div class="mod-desktop-view adm-table-wrap">
      <table class="adm-table">
        <thead><tr><th>ID</th><th>User</th><th>Action</th><th>Module &amp; Record</th><th>Description</th><th>Date &amp; Time</th><th>IP</th><th>Result</th></tr></thead>
        <tbody>
          <?php foreach ($b3_activity_logs as $lg): ?>
          <tr data-list-item data-uid="<?php echo e($lg['id']); ?>" data-module="<?php echo e($lg['module']); ?>">
            <td><strong style="color:var(--adm-primary);"><?php echo e($lg['id']); ?></strong></td>
            <td><?php echo e($lg['user']); ?></td>
            <td><span class="adm-badge adm-badge--neutral"><?php echo e($lg['action']); ?></span></td>
            <td><?php echo e($lg['module']); ?><br><span style="font-size:0.75rem;color:var(--adm-muted);"><?php echo e($lg['record']); ?></span></td>
            <td><?php echo e($lg['desc']); ?></td>
            <td style="white-space:nowrap;"><?php echo e($lg['time']); ?></td>
            <td style="font-family:monospace;font-size:0.78rem;"><?php echo e($lg['ip']); ?></td>
            <td><span class="adm-badge adm-badge--success"><?php echo e($lg['result']); ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="mod-mobile-view">
      <?php foreach ($b3_activity_logs as $lg): ?>
      <article class="mod-record-card" data-list-item data-uid="<?php echo e($lg['id']); ?>" data-module="<?php echo e($lg['module']); ?>">
        <div class="mod-record-card__top"><div><span class="mod-record-card__sub"><?php echo e($lg['user']); ?> · <?php echo e($lg['module']); ?></span><div class="mod-record-card__title"><?php echo e($lg['action']); ?> — <?php echo e($lg['record']); ?></div></div><span class="adm-badge adm-badge--success"><?php echo e($lg['result']); ?></span></div>
        <p style="font-size:0.84375rem;"><?php echo e($lg['desc']); ?></p>
        <span class="mod-record-card__sub"><?php echo e($lg['time']); ?> · IP <?php echo e($lg['ip']); ?></span>
      </article>
      <?php endforeach; ?>
    </div>
    <div class="mod-empty" data-list-empty hidden><strong>No activity matches</strong></div>
    <div class="mod-pagination"><span data-list-count></span></div>
  </section>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
