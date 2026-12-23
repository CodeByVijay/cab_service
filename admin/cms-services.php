<?php
require_once __DIR__ . '/includes/batch2-data.php';

$active_menu    = 'website';
$active_submenu = 'services';
$page_heading   = 'Services';
$breadcrumbs    = ['Website Management', 'Services'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Website Services</h1><p class="mod-head__sub">Manage content for the 5 protected booking modes. Fares stay in Pricing &amp; Packages.</p></div>
    <a href="<?php echo e(admin_page_url('fares.php?type=one-way')); ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Manage Fares &rarr;</a>
  </div>

  <div class="mod-media-grid">
    <?php foreach ($b2_services as $sv): ?>
    <article class="mod-media-card">
      <img src="<?php echo e(admin_shared_asset_url($sv['image'])); ?>" alt="<?php echo e($sv['name']); ?>" class="mod-media-card__img">
      <div class="mod-media-card__body">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;">
          <h2 style="font-size:1rem;font-weight:700;"><?php echo e($sv['name']); ?></h2>
          <span class="adm-badge adm-badge--success">Visible</span>
        </div>
        <p style="font-size:0.8125rem;color:var(--adm-text-secondary);"><?php echo e($sv['desc']); ?></p>
        <p style="font-size:0.75rem;color:var(--adm-muted);"><?php echo e($sv['features']); ?></p>
        <div style="display:flex;align-items:center;justify-content:space-between;margin-top:auto;padding-top:0.5rem;border-top:1px solid var(--adm-border-subtle);">
          <span style="font-size:0.78rem;color:var(--adm-muted);">CTA: <strong><?php echo e($sv['cta']); ?></strong></span>
          <button type="button" class="adm-btn adm-btn--soft adm-btn--sm" data-demo-action="Edit <?php echo e($sv['name']); ?>" data-demo-detail="Internal mode key '<?php echo e($sv['id']); ?>' is protected to keep booking forms safe.">Edit</button>
        </div>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
