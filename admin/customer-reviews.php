<?php
require_once __DIR__ . '/includes/batch2-data.php';

$active_menu    = 'website';
$active_submenu = 'customer-reviews';
$page_heading   = 'Customer Reviews';
$breadcrumbs    = ['Website Management', 'Customer Reviews'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
$tones = ['Approved' => 'success', 'Pending' => 'warning', 'Hidden' => 'neutral', 'Rejected' => 'danger'];
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Customer Reviews</h1><p class="mod-head__sub">Moderate genuine reviews. Section can stay hidden until real verified testimonials exist.</p></div>
    <button type="button" class="adm-btn adm-btn--primary adm-btn--sm" data-demo-action="Add Verified Review" data-demo-detail="Do not publish sample testimonials on live websites."><i data-lucide="plus" aria-hidden="true"></i><span>Add Review</span></button>
  </div>

  <div class="adm-alert adm-alert--warning"><i data-lucide="info" aria-hidden="true"></i><span>All entries below are placeholder sample records for moderation UI demonstration only.</span></div>

  <div class="mod-media-grid">
    <?php foreach ($b2_reviews as $rv): ?>
    <article class="adm-card">
      <div class="adm-card__body mod-stack" style="gap:0.6rem;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:0.5rem;">
          <div>
            <strong style="font-family:var(--adm-font-display);"><?php echo e($rv['name']); ?></strong>
            <span style="display:block;font-size:0.75rem;color:var(--adm-muted);"><?php echo e($rv['source']); ?> · <?php echo e($rv['date']); ?></span>
          </div>
          <span class="adm-badge adm-badge--<?php echo e($tones[$rv['status']] ?? 'neutral'); ?>"><?php echo e($rv['status']); ?></span>
        </div>
        <div style="color:#D97706;font-size:0.9rem;letter-spacing:1px;"><?php echo str_repeat('★', (int) $rv['rating']) . str_repeat('☆', 5 - (int) $rv['rating']); ?></div>
        <p style="font-size:0.84375rem;color:var(--adm-text-secondary);"><?php echo e($rv['text']); ?></p>
        <div style="display:flex;gap:0.45rem;padding-top:0.4rem;border-top:1px solid var(--adm-border-subtle);">
          <button type="button" class="adm-btn adm-btn--soft adm-btn--sm" data-demo-action="Approve Review" data-demo-detail="UI moderation preview only.">Approve</button>
          <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-demo-action="Hide Review" data-demo-detail="UI moderation preview only.">Hide</button>
        </div>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
