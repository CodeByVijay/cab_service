<?php
require_once __DIR__ . '/includes/batch3-data.php';

$active_menu    = 'notifications';
$active_submenu = 'notification-settings';
$page_heading   = 'Notification Settings';
$breadcrumbs    = ['Notifications', 'Notification Settings'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Notification Settings</h1><p class="mod-head__sub">Configure 15 event triggers across In-app, Email, WhatsApp and future SMS channels (UI preview).</p></div>
  </div>

  <form class="adm-card" data-demo-form novalidate>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead><tr><th>Group</th><th>Business Event</th><th>Customer</th><th>Admin</th><th>In-app</th><th>Email</th><th>WhatsApp</th><th>Timing</th></tr></thead>
        <tbody>
          <?php foreach ($b3_notif_events as $idx => $ev): ?>
          <tr>
            <td><span class="adm-badge adm-badge--neutral"><?php echo e($ev['group']); ?></span></td>
            <td><strong><?php echo e($ev['event']); ?></strong></td>
            <td><input type="checkbox" class="adm-checkbox" aria-label="Customer for <?php echo e($ev['event']); ?>"<?php echo !empty($ev['cust']) ? ' checked' : ''; ?>></td>
            <td><input type="checkbox" class="adm-checkbox" aria-label="Admin for <?php echo e($ev['event']); ?>"<?php echo !empty($ev['admin']) ? ' checked' : ''; ?>></td>
            <td><input type="checkbox" class="adm-checkbox" aria-label="In-app for <?php echo e($ev['event']); ?>"<?php echo !empty($ev['inapp']) ? ' checked' : ''; ?>></td>
            <td><input type="checkbox" class="adm-checkbox" aria-label="Email for <?php echo e($ev['event']); ?>"<?php echo !empty($ev['email']) ? ' checked' : ''; ?>></td>
            <td><input type="checkbox" class="adm-checkbox" aria-label="WhatsApp for <?php echo e($ev['event']); ?>"<?php echo !empty($ev['wa']) ? ' checked' : ''; ?>></td>
            <td style="white-space:nowrap;font-size:0.8rem;color:var(--adm-muted);"><?php echo e($ev['timing']); ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="adm-card__body">
      <div class="mod-form-actions"><button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Validate Notification Matrix</button></div>
    </div>
  </form>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
