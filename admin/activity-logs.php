<?php
require_once __DIR__ . '/includes/admin-config.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/data/staff-accounts.php';

$active_menu    = 'users';
$active_submenu = 'activity-logs';
$page_heading   = 'Activity Logs';
$breadcrumbs    = ['Users & Permissions', 'Activity Logs'];
cab_require_admin('users.activity-logs.view');
$db = cab_pdo();

$extra_css = ['assets/css/modules.css'];
$extra_js  = ['assets/js/modules.js'];
$pageUrl   = admin_page_url('activity-logs.php');

$filters = [
    'q'         => is_string($_GET['q'] ?? null) ? $_GET['q'] : '',
    'actor_id'  => is_string($_GET['actor_id'] ?? null) ? $_GET['actor_id'] : '',
    'module'    => is_string($_GET['module'] ?? null) ? $_GET['module'] : '',
    'outcome'   => is_string($_GET['outcome'] ?? null) ? $_GET['outcome'] : '',
    'date_from' => is_string($_GET['date_from'] ?? null) ? $_GET['date_from'] : '',
    'date_to'   => is_string($_GET['date_to'] ?? null) ? $_GET['date_to'] : '',
];
$size    = (int) ($_GET['size'] ?? 25);
$page    = (int) ($_GET['page'] ?? 1);
$list    = staff_activity_list($db, $filters, $page, $size);
$actors  = staff_activity_actors($db);
$modules = staff_activity_modules($db);
$tones   = ['success' => 'success', 'denied' => 'danger', 'throttled' => 'warning', 'failed' => 'danger'];

require __DIR__ . '/includes/app-header.php';
?>
<div class="mod-stack">
  <div class="mod-head">
    <div>
      <h1 class="mod-head__title">Activity Logs</h1>
      <p class="mod-head__sub">Read-only audit history. Passwords, tokens, secrets and authentication credentials are never displayed.</p>
    </div>
  </div>

  <form class="adm-card" method="get">
    <div class="adm-card__body mod-form-grid mod-form-grid--3">
      <label class="adm-field">
        <span class="adm-label">Search</span>
        <input type="search" class="adm-input" name="q" value="<?php echo e($filters['q']); ?>" placeholder="Action, staff name, outcome...">
      </label>
      <label class="adm-field">
        <span class="adm-label">Staff User</span>
        <select class="adm-input" name="actor_id" data-searchable="true">
          <option value="">All Users</option>
          <?php foreach ($actors as $a): ?>
            <option value="<?php echo (int) $a['id']; ?>" <?php echo (string) $filters['actor_id'] === (string) $a['id'] ? 'selected' : ''; ?>><?php echo e($a['display_name'] . ' (' . $a['username'] . ')'); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="adm-field">
        <span class="adm-label">Module</span>
        <select class="adm-input" name="module" data-searchable="true">
          <option value="">All Modules</option>
          <?php foreach ($modules as $code => $label): ?>
            <option value="<?php echo e($code); ?>" <?php echo $filters['module'] === $code ? 'selected' : ''; ?>><?php echo e($label); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="adm-field">
        <span class="adm-label">Outcome</span>
        <select class="adm-input" name="outcome">
          <option value="">All Outcomes</option>
          <?php foreach (['success' => 'Success', 'denied' => 'Denied', 'throttled' => 'Throttled', 'failed' => 'Failed'] as $k => $v): ?>
            <option value="<?php echo e($k); ?>" <?php echo $filters['outcome'] === $k ? 'selected' : ''; ?>><?php echo e($v); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="adm-field">
        <span class="adm-label">Date From</span>
        <input type="date" class="adm-input" name="date_from" value="<?php echo e($filters['date_from']); ?>">
      </label>
      <label class="adm-field">
        <span class="adm-label">Date To</span>
        <input type="date" class="adm-input" name="date_to" value="<?php echo e($filters['date_to']); ?>">
      </label>
      <div class="mod-form-actions">
        <button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Filter</button>
        <a href="<?php echo e($pageUrl); ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Clear</a>
      </div>
    </div>
  </form>

  <?php if (!$list['rows']): ?>
    <div class="adm-card mod-empty"><strong>No activity logs match your filters.</strong></div>
  <?php else: ?>
    <div class="adm-card adm-table-wrap mod-desktop-view">
      <table class="adm-table">
        <thead>
          <tr><th>ID</th><th>User</th><th>Action</th><th>Outcome</th><th>Date &amp; Time (UTC)</th><th>Details</th></tr>
        </thead>
        <tbody>
          <?php foreach ($list['rows'] as $lg):
            $safeDetails = staff_safe_details($lg['details']);
          ?>
          <tr>
            <td><strong>#<?php echo (int) $lg['id']; ?></strong></td>
            <td><?php echo $lg['display_name'] ? e($lg['display_name']) . '<br><span style="font-size:0.75rem;color:var(--adm-muted);">' . e($lg['username']) . '</span>' : '<span style="color:var(--adm-muted);">System / Guest</span>'; ?></td>
            <td><span class="adm-badge adm-badge--neutral"><?php echo e($lg['action']); ?></span></td>
            <td><span class="adm-badge adm-badge--<?php echo e($tones[$lg['outcome']] ?? 'neutral'); ?>"><?php echo e(ucfirst($lg['outcome'])); ?></span></td>
            <td style="white-space:nowrap;font-size:0.8125rem;"><?php echo e(substr($lg['created_at'], 0, 19)); ?></td>
            <td style="font-size:0.78rem;overflow-wrap:anywhere;">
              <?php if ($safeDetails): ?>
                <details><summary style="cursor:pointer;">View</summary>
                  <?php foreach ($safeDetails as $k => $v): ?>
                    <div><strong><?php echo e($k); ?>:</strong> <?php echo e($v); ?></div>
                  <?php endforeach; ?>
                </details>
              <?php else: ?>—<?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="mod-mobile-view mod-stack">
      <?php foreach ($list['rows'] as $lg):
        $safeDetails = staff_safe_details($lg['details']);
      ?>
      <article class="adm-card"><div class="adm-card__body mod-stack">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:0.5rem;">
          <div>
            <strong><?php echo e($lg['action']); ?></strong>
            <div style="font-size:0.8rem;color:var(--adm-muted);"><?php echo $lg['display_name'] ? e($lg['display_name'] . ' (' . $lg['username'] . ')') : 'System / Guest'; ?></div>
          </div>
          <span class="adm-badge adm-badge--<?php echo e($tones[$lg['outcome']] ?? 'neutral'); ?>"><?php echo e(ucfirst($lg['outcome'])); ?></span>
        </div>
        <div style="font-size:0.78rem;color:var(--adm-muted);">#<?php echo (int) $lg['id']; ?> · <?php echo e(substr($lg['created_at'], 0, 19)); ?> UTC</div>
        <?php if ($safeDetails): ?>
          <details><summary style="cursor:pointer;font-size:0.8125rem;">Details</summary>
            <?php foreach ($safeDetails as $k => $v): ?>
              <div style="font-size:0.78rem;overflow-wrap:anywhere;"><strong><?php echo e($k); ?>:</strong> <?php echo e($v); ?></div>
            <?php endforeach; ?>
          </details>
        <?php endif; ?>
      </div></article>
      <?php endforeach; ?>
    </div>

    <nav class="mod-pagination" aria-label="Activity log pages">
      <span><?php echo (int) $list['total']; ?> record(s) · Page <?php echo (int) $list['page']; ?> of <?php echo (int) $list['pages']; ?></span>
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
</div>
<?php require __DIR__ . '/includes/app-footer.php'; ?>
