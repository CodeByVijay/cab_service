<?php
require_once __DIR__ . '/includes/batch3-data.php';

$active_menu    = 'notifications';
$active_submenu = 'message-templates';
$page_heading   = 'Message Templates';
$breadcrumbs    = ['Notifications', 'Message Templates'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';

$vars = ['{{company_name}}','{{customer_name}}','{{booking_number}}','{{pickup_location}}','{{destination}}','{{pickup_datetime}}','{{vehicle_name}}','{{driver_name}}','{{driver_phone}}','{{total_fare}}','{{paid_amount}}','{{outstanding_amount}}','{{support_phone}}','{{tracking_url}}'];
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Message Templates</h1><p class="mod-head__sub">Unicode-ready Email, WhatsApp, SMS &amp; In-app templates with safe placeholders (EN &amp; HI).</p></div>
    <button type="button" class="adm-btn adm-btn--primary adm-btn--sm" data-demo-action="Add Template" data-demo-detail="Template persistence is awaiting backend integration."><i data-lucide="plus" aria-hidden="true"></i><span>Add Template</span></button>
  </div>

  <div class="mod-media-grid">
    <?php foreach ($b3_templates as $t): ?>
    <article class="adm-card">
      <div class="adm-card__body mod-stack" style="gap:0.55rem;">
        <div class="mod-record-card__top">
          <div><div class="mod-record-card__title"><?php echo e($t['name']); ?></div><span class="mod-record-card__sub"><?php echo e($t['event']); ?> · <?php echo e($t['lang']); ?></span></div>
          <span class="adm-badge adm-badge--<?php echo $t['status'] === 'Active' ? 'success' : 'neutral'; ?>"><?php echo e($t['channel']); ?></span>
        </div>
        <?php if ($t['subject'] !== ''): ?><div style="font-size:0.78rem;color:var(--adm-muted);"><strong>Subject:</strong> <?php echo e($t['subject']); ?></div><?php endif; ?>
        <p style="font-size:0.84375rem;color:var(--adm-text-secondary);background:var(--adm-surface-subtle);padding:0.7rem;border-radius:8px;border:1px solid var(--adm-border-subtle);line-height:1.5;"><?php echo e($t['body']); ?></p>
      </div>
    </article>
    <?php endforeach; ?>
  </div>

  <section class="adm-card">
    <div class="adm-card__header"><h2 class="adm-card__title">Available Safe Placeholders</h2></div>
    <div class="adm-card__body" style="display:flex;flex-wrap:wrap;gap:0.45rem;">
      <?php foreach ($vars as $v): ?>
      <button type="button" class="adm-badge adm-badge--neutral" style="font-family:monospace;cursor:pointer;" onclick="if(window.VeloCabAdmin){window.VeloCabAdmin.toast('Placeholder <?php echo e($v); ?> copied (preview)');}"><?php echo e($v); ?></button>
      <?php endforeach; ?>
    </div>
  </section>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
