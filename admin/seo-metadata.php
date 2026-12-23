<?php
require_once __DIR__ . '/includes/batch3-data.php';

$active_menu    = 'settings';
$active_submenu = 'seo-metadata';
$page_heading   = 'SEO & Metadata';
$breadcrumbs    = ['Settings', 'SEO & Metadata'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">SEO &amp; Metadata</h1><p class="mod-head__sub">Manage global &amp; page-level metadata for all 22 customer-facing pages (preview only; no script injection).</p></div>
  </div>

  <div class="mod-form-layout mod-form-layout--aside">
    <form class="adm-card" data-demo-form novalidate>
      <div class="adm-card__header"><h2 class="adm-card__title">Global Default SEO</h2></div>
      <div class="adm-card__body mod-stack">
        <div class="adm-field"><label class="adm-label">Default Meta Title *</label><input type="text" class="adm-input" value="<?php echo e($site['business_name'] . ' — ' . $site['tagline']); ?>" required></div>
        <div class="adm-field"><label class="adm-label">Default Meta Description *</label><textarea class="mod-textarea" required><?php echo e($site['meta_description']); ?></textarea></div>
        <div class="adm-field"><label class="adm-label">Canonical Domain</label><input type="url" class="adm-input" placeholder="https://yourdomain.com"></div>
        <div class="mod-form-actions"><button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Validate SEO Preview</button></div>
      </div>
    </form>

    <aside class="adm-card">
      <div class="adm-card__header"><h2 class="adm-card__title">Search Snippet Preview</h2></div>
      <div class="adm-card__body">
        <div style="font-size:0.75rem;color:var(--adm-success);">https://yourdomain.com/</div>
        <div style="font-size:1.05rem;font-weight:700;color:#1A0DAB;margin:0.15rem 0;"><?php echo e($site['business_name'] . ' — ' . $site['tagline']); ?></div>
        <p style="font-size:0.8125rem;color:var(--adm-muted);line-height:1.45;"><?php echo e($site['meta_description']); ?></p>
      </div>
    </aside>
  </div>

  <section class="adm-card">
    <div class="adm-card__header"><h2 class="adm-card__title">All 22 Customer Pages Coverage</h2></div>
    <div class="adm-card__body" style="display:flex;flex-wrap:wrap;gap:0.45rem;">
      <?php foreach ($b3_customer_pages as $cp): ?>
      <button type="button" class="adm-badge adm-badge--neutral" style="font-family:monospace;cursor:pointer;" data-demo-action="Edit SEO: <?php echo e($cp); ?>" data-demo-detail="Page-level title, description, canonical & index toggle preview for <?php echo e($cp); ?>."><?php echo e($cp); ?></button>
      <?php endforeach; ?>
    </div>
  </section>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
