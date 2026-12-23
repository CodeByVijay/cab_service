<?php
require_once __DIR__ . '/includes/batch3-data.php';

$active_menu    = 'users';
$active_submenu = 'roles-permissions';
$page_heading   = 'Roles & Permissions';
$breadcrumbs    = ['Users & Permissions', 'Roles & Permissions'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
$perm_cols = ['View', 'Add', 'Edit', 'Delete', 'Export'];
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Roles &amp; Permissions</h1><p class="mod-head__sub">Configurable roles with expandable module permission cards covering all 14 menus &amp; 72 pages.</p></div>
    <button type="button" class="adm-btn adm-btn--primary adm-btn--sm" data-demo-action="Create Custom Role" data-demo-detail="Role creation UI preview only. Backend B1 permissions remain untouched."><i data-lucide="plus" aria-hidden="true"></i><span>Add Role</span></button>
  </div>

  <div class="mod-media-grid">
    <?php foreach ($b3_roles as $r): ?>
    <article class="mod-record-card">
      <div class="mod-record-card__top">
        <div class="mod-record-card__title"><?php echo e($r['name']); ?></div>
        <span class="adm-badge adm-badge--<?php echo $r['status'] === 'Protected' ? 'warning' : 'success'; ?>"><?php echo e($r['status']); ?></span>
      </div>
      <p style="font-size:0.8125rem;color:var(--adm-muted);"><?php echo e($r['desc']); ?></p>
      <span style="font-size:0.78125rem;color:var(--adm-text-secondary);"><strong><?php echo (int) $r['users']; ?></strong> assigned user(s)</span>
    </article>
    <?php endforeach; ?>
  </div>

  <section class="adm-card">
    <div class="adm-card__header">
      <div><h2 class="adm-card__title">Permission Matrix Preview (14 Modules / 72 Pages)</h2><p class="mod-card__subtitle" style="font-size:0.8125rem;color:var(--adm-muted);">Expand any module below to inspect or toggle illustrative permissions.</p></div>
      <div style="display:flex;gap:0.45rem;">
        <button type="button" class="adm-btn adm-btn--soft adm-btn--sm" onclick="jQuery('.perm-cb').prop('checked',true);">Select All</button>
        <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" onclick="jQuery('.perm-cb').prop('checked',false);">Clear All</button>
      </div>
    </div>
    <div class="adm-card__body mod-stack" style="gap:0.65rem;">
      <?php foreach ($admin_menus as $m): ?>
      <details class="mod-record-card"<?php echo $m['id'] === 'bookings' ? ' open' : ''; ?>>
        <summary style="cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:0.5rem;font-family:var(--adm-font-display);font-weight:700;list-style:none;">
          <span><?php echo e($m['label']); ?></span>
          <span class="adm-badge adm-badge--neutral"><?php echo count($m['items']); ?> pages</span>
        </summary>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:0.55rem;margin-top:0.65rem;padding-top:0.65rem;border-top:1px solid var(--adm-border-subtle);">
          <?php foreach ($m['items'] as $sub): ?>
          <div style="padding:0.55rem 0.65rem;background:#FFFFFF;border:1px solid var(--adm-border-subtle);border-radius:8px;">
            <strong style="display:block;font-size:0.8rem;margin-bottom:0.35rem;"><?php echo e($sub['label']); ?></strong>
            <div style="display:flex;flex-wrap:wrap;gap:0.4rem 0.65rem;font-size:0.75rem;color:var(--adm-muted);">
              <?php foreach ($perm_cols as $pc): ?>
              <label style="display:inline-flex;align-items:center;gap:0.25rem;cursor:pointer;">
                <input type="checkbox" class="adm-checkbox perm-cb" style="width:14px;height:14px;" checked> <?php echo e($pc); ?>
              </label>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </details>
      <?php endforeach; ?>
    </div>
  </section>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
