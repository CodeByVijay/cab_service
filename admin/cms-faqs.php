<?php
require_once __DIR__ . '/includes/batch2-data.php';

$active_menu    = 'website';
$active_submenu = 'faqs';
$page_heading   = 'FAQs';
$breadcrumbs    = ['Website Management', 'FAQs'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Website FAQs</h1><p class="mod-head__sub">Manage categorized FAQs and preview how the accordion renders on your customer site.</p></div>
    <button type="button" class="adm-btn adm-btn--primary adm-btn--sm" data-demo-action="Add FAQ" data-demo-detail="FAQ CRUD will connect to the database during backend development."><i data-lucide="plus" aria-hidden="true"></i><span>Add FAQ</span></button>
  </div>

  <div class="mod-stack" style="gap:0.75rem;">
    <?php foreach ($b2_faqs as $fq): ?>
    <details class="adm-card" style="padding:0.95rem 1.125rem;">
      <summary style="cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:0.75rem;font-family:var(--adm-font-display);font-weight:700;font-size:0.9375rem;color:var(--adm-text);list-style:none;">
        <span><?php echo e($fq['q']); ?></span>
        <span class="adm-badge adm-badge--neutral"><?php echo e($fq['category']); ?></span>
      </summary>
      <p style="margin-top:0.65rem;padding-top:0.65rem;border-top:1px solid var(--adm-border-subtle);font-size:0.875rem;color:var(--adm-muted);line-height:1.55;"><?php echo e($fq['a']); ?></p>
      <div style="margin-top:0.5rem;font-size:0.75rem;color:var(--adm-muted-light);">Service: <?php echo e($fq['service']); ?> · Order #<?php echo (int) $fq['order']; ?></div>
    </details>
    <?php endforeach; ?>
  </div>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
