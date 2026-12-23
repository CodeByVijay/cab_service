<?php
require_once __DIR__ . '/includes/batch3-data.php';

$active_menu    = 'notifications';
$active_submenu = 'notification-overview';
$page_heading   = 'Notification Overview';
$breadcrumbs    = ['Notifications', 'Notification Overview'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
$tones = ['High' => 'danger', 'Normal' => 'info', 'Low' => 'neutral'];
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Notification Center</h1><p class="mod-head__sub">Alerts across bookings, payments, fleet renewals and CRM reminders (demo preview).</p></div>
    <button type="button" class="adm-btn adm-btn--soft adm-btn--sm" data-demo-action="Mark All as Read" data-demo-detail="Read/unread state changes are temporary UI demonstrations until Backend B2.">Mark All as Read</button>
  </div>

  <section class="adm-card" data-list-root>
    <div class="mod-toolbar">
      <div class="mod-search"><i data-lucide="search" aria-hidden="true"></i><input type="search" id="ntf-search" name="ntf_search" data-list-search placeholder="Search notifications..."></div>
      <div class="mod-filters">
        <select id="ntf-cat" name="ntf_cat" class="mod-select" data-list-filter="cat">
          <option value="all">All Categories</option>
          <option value="Bookings">Bookings</option>
          <option value="Payments">Payments</option>
          <option value="Fleet">Fleet</option>
          <option value="CRM">CRM</option>
          <option value="System">System</option>
        </select>
        <select id="ntf-read" name="ntf_read" class="mod-select" data-list-filter="read">
          <option value="all">All States</option>
          <option value="Unread">Unread</option>
          <option value="Read">Read</option>
        </select>
      </div>
    </div>

    <div class="adm-card__body mod-stack" style="gap:0.65rem;">
      <?php foreach ($b3_notifications as $n): ?>
      <article class="mod-record-card" data-list-item data-uid="<?php echo e($n['id']); ?>" data-cat="<?php echo e($n['cat']); ?>" data-read="<?php echo !empty($n['unread']) ? 'Unread' : 'Read'; ?>">
        <div class="mod-record-card__top">
          <div>
            <div style="display:flex;align-items:center;gap:0.45rem;flex-wrap:wrap;margin-bottom:0.2rem;">
              <span class="adm-badge adm-badge--neutral"><?php echo e($n['cat']); ?></span>
              <span class="adm-badge adm-badge--<?php echo e($tones[$n['priority']] ?? 'neutral'); ?>"><?php echo e($n['priority']); ?></span>
              <?php if (!empty($n['unread'])): ?><span class="adm-badge adm-badge--warning">Unread</span><?php endif; ?>
            </div>
            <div class="mod-record-card__title"><?php echo e($n['title']); ?></div>
          </div>
          <span style="font-size:0.75rem;color:var(--adm-muted);white-space:nowrap;"><?php echo e($n['time']); ?></span>
        </div>
        <p style="font-size:0.84375rem;color:var(--adm-text-secondary);"><?php echo e($n['desc']); ?></p>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
          <?php if ($n['url'] !== ''): ?>
            <a href="<?php echo e(admin_page_url($n['url'])); ?>" class="adm-btn adm-btn--soft adm-btn--sm">Open Record</a>
          <?php else: ?>
            <button type="button" class="adm-btn adm-btn--soft adm-btn--sm" data-demo-action="Preview <?php echo e($n['id']); ?>" data-demo-detail="Illustrative demo notification only. No live booking record exists for VC-24108 until Notifications (B8) connects to real events.">Open Preview</button>
          <?php endif; ?>
          <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-demo-action="Mark as Read" data-demo-detail="UI preview only.">Mark Read</button>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <div class="mod-empty" data-list-empty hidden><strong>No notifications match</strong></div>
    <div class="mod-pagination"><span data-list-count></span></div>
  </section>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
