<?php
require_once __DIR__ . '/includes/batch2-data.php';

$active_menu    = 'website';
$active_submenu = 'why-choose-us';
$page_heading   = 'Why Choose Us';
$breadcrumbs    = ['Website Management', 'Why Choose Us'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Why Choose Us</h1><p class="mod-head__sub">Display only verified operator strengths and configurable highlights (no fabricated claims).</p></div>
    <button type="button" class="adm-btn adm-btn--primary adm-btn--sm" data-demo-action="Add Benefit" data-demo-detail="Benefit items will connect to the database in the backend phase."><i data-lucide="plus" aria-hidden="true"></i><span>Add Benefit</span></button>
  </div>

  <div class="mod-form-grid">
    <?php foreach ($b2_benefits as $bf): ?>
    <article class="adm-card">
      <div class="adm-card__body" style="display:flex;gap:0.875rem;align-items:flex-start;">
        <span class="dash-kpi-icon dash-kpi-icon--accent" style="width:2.5rem;height:2.5rem;border-radius:10px;background:var(--adm-accent-soft);color:var(--adm-accent);display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">
          <i data-lucide="<?php echo e($bf['icon']); ?>" aria-hidden="true"></i>
        </span>
        <div style="flex:1 1 auto;">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
            <strong style="font-family:var(--adm-font-display);font-size:0.95rem;"><?php echo e($bf['title']); ?></strong>
            <span class="adm-badge adm-badge--success">Visible</span>
          </div>
          <p style="font-size:0.84375rem;color:var(--adm-muted);margin-top:0.25rem;"><?php echo e($bf['desc']); ?></p>
        </div>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
