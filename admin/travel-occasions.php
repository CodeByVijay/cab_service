<?php
require_once __DIR__ . '/includes/batch2-data.php';

$active_menu    = 'website';
$active_submenu = 'travel-occasions';
$page_heading   = 'Travel Occasions';
$breadcrumbs    = ['Website Management', 'Travel Occasions'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Travel Occasions</h1><p class="mod-head__sub">Highlight family trips, pilgrimages, corporate travel, weddings and group vans.</p></div>
    <button type="button" class="adm-btn adm-btn--primary adm-btn--sm" data-demo-action="Add Occasion" data-demo-detail="Travel occasion editor is a UI preview only."><i data-lucide="plus" aria-hidden="true"></i><span>Add Occasion</span></button>
  </div>

  <div class="mod-media-grid">
    <?php foreach ($b2_occasions as $oc): ?>
    <article class="mod-media-card">
      <img src="<?php echo e(admin_shared_asset_url($oc['image'])); ?>" alt="<?php echo e($oc['title']); ?>" class="mod-media-card__img">
      <div class="mod-media-card__body">
        <div style="display:flex;align-items:center;justify-content:space-between;"><h2 style="font-size:1rem;font-weight:700;"><?php echo e($oc['title']); ?></h2><span class="adm-badge adm-badge--success">Active</span></div>
        <p style="font-size:0.8125rem;color:var(--adm-muted);"><?php echo e($oc['desc']); ?></p>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:auto;padding-top:0.45rem;"><span style="font-size:0.78rem;color:var(--adm-muted);">Order #<?php echo (int) $oc['order']; ?> · <?php echo e($oc['cta']); ?></span><button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-demo-action="Edit Occasion" data-demo-detail="UI preview only.">Edit</button></div>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
