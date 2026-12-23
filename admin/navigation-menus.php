<?php
require_once __DIR__ . '/includes/batch2-data.php';

$active_menu    = 'website';
$active_submenu = 'navigation-menus';
$page_heading   = 'Navigation Menus';
$breadcrumbs    = ['Website Management', 'Navigation Menus'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';

$nav_groups = [
    ['label' => 'Home',     'url' => 'index.php',        'location' => 'Header & Mobile', 'order' => 1, 'protected' => true],
    ['label' => 'Services', 'url' => 'services.php',     'location' => 'Header Dropdown', 'order' => 2, 'protected' => true],
    ['label' => 'Fleet',    'url' => 'fleet.php',        'location' => 'Header & Footer', 'order' => 3, 'protected' => false],
    ['label' => 'Routes',   'url' => 'routes.php',       'location' => 'Header & Footer', 'order' => 4, 'protected' => false],
    ['label' => 'About',    'url' => 'about.php',        'location' => 'Header & Footer', 'order' => 5, 'protected' => false],
    ['label' => 'Contact',  'url' => 'contact.php',      'location' => 'Header & Footer', 'order' => 6, 'protected' => false],
    ['label' => 'Track',    'url' => 'track-booking.php','location' => 'Topbar & Footer', 'order' => 7, 'protected' => false],
];
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Navigation Menus</h1><p class="mod-head__sub">Manage customer website header, footer and mobile menu labels safely (no unsafe URL schemes).</p></div>
    <button type="button" class="adm-btn adm-btn--primary adm-btn--sm" data-demo-action="Add Menu Item" data-demo-detail="Menu changes will sync once connected to the database."><i data-lucide="plus" aria-hidden="true"></i><span>Add Link</span></button>
  </div>

  <section class="adm-card" data-list-root>
    <div class="mod-toolbar">
      <div class="mod-search"><i data-lucide="search" aria-hidden="true"></i><input type="search" id="navm-search" name="navm_search" data-list-search placeholder="Search menu label, URL or placement..."></div>
    </div>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead><tr><th class="mod-sortable" data-sort-col>Order</th><th class="mod-sortable" data-sort-col>Label</th><th>Destination</th><th>Placement</th><th>Protection</th><th style="text-align:right;">Action</th></tr></thead>
        <tbody>
          <?php foreach ($nav_groups as $ng): ?>
          <tr data-list-item data-uid="nav-<?php echo (int) $ng['order']; ?>">
            <td>#<?php echo (int) $ng['order']; ?></td>
            <td><strong><?php echo e($ng['label']); ?></strong></td>
            <td style="font-family:monospace;font-size:0.8rem;"><?php echo e($ng['url']); ?></td>
            <td><?php echo e($ng['location']); ?></td>
            <td><?php if (!empty($ng['protected'])): ?><span class="adm-badge adm-badge--warning">Protected</span><?php else: ?><span class="adm-badge adm-badge--success">Editable</span><?php endif; ?></td>
            <td style="text-align:right;"><button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-demo-action="Edit Menu Link" data-demo-detail="Editing '<?php echo e($ng['label']); ?>' (demo preview).">Edit</button></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="mod-empty" data-list-empty hidden><strong>No menu links match</strong></div>
    <div class="mod-pagination"><span data-list-count></span><div class="mod-pagination__btns"></div></div>
  </section>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
