<?php
require_once __DIR__ . '/includes/batch2-data.php';

$active_menu    = 'website';
$active_submenu = 'homepage-sections';
$page_heading   = 'Homepage Sections';
$breadcrumbs    = ['Website Management', 'Homepage Sections'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
?>

<div class="mod-stack">
  <div class="mod-head">
    <div>
      <h1 class="mod-head__title">Homepage Sections</h1>
      <p class="mod-head__sub">Mirrors all 15 real sections in your customer homepage. Protected booking &amp; hero sections cannot be deleted.</p>
    </div>
    <button type="button" class="adm-btn adm-btn--primary adm-btn--sm" data-demo-action="Save Section Order" data-demo-detail="Display order & visibility changes will persist to the database once backend development is complete.">Save Order</button>
  </div>

  <div class="adm-card">
    <div class="adm-card__body mod-stack" style="gap:0.625rem;" id="hp-section-list">
      <?php foreach ($b2_home_sections as $idx => $sec): ?>
      <article class="mod-record-card" style="flex-direction:row;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.75rem;">
        <div style="min-width:0;flex:1 1 220px;">
          <div style="display:flex;align-items:center;gap:0.45rem;flex-wrap:wrap;">
            <span class="adm-badge adm-badge--neutral">#<?php echo (int) $sec['order']; ?></span>
            <strong style="font-family:var(--adm-font-display);font-size:0.9375rem;"><?php echo e($sec['name']); ?></strong>
            <?php if (!empty($sec['protected'])): ?>
            <span class="adm-badge adm-badge--warning">Protected</span>
            <?php endif; ?>
          </div>
          <span class="mod-record-card__sub"><?php echo e($sec['heading']); ?></span>
        </div>
        <div style="display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;">
          <button type="button" class="adm-icon-btn" aria-label="Move up" data-demo-action="Move Section Up" data-demo-detail="Reordering preview only for <?php echo e($sec['name']); ?>."><i data-lucide="arrow-up" aria-hidden="true"></i></button>
          <button type="button" class="adm-icon-btn" aria-label="Move down" data-demo-action="Move Section Down" data-demo-detail="Reordering preview only for <?php echo e($sec['name']); ?>."><i data-lucide="arrow-down" aria-hidden="true"></i></button>
          <a href="<?php echo e(admin_page_url($sec['module'])); ?>" class="adm-btn adm-btn--soft adm-btn--sm">Edit</a>
          <span class="adm-badge adm-badge--success">Enabled</span>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
