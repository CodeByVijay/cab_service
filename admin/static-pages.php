<?php
require_once __DIR__ . '/includes/batch2-data.php';

$active_menu    = 'website';
$active_submenu = 'static-pages-policies';
$page_heading   = 'Static Pages & Policies';
$breadcrumbs    = ['Website Management', 'Static Pages & Policies'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Static Pages &amp; Policies</h1><p class="mod-head__sub">Editable page content &amp; SEO metadata. Review legal policy templates before launch.</p></div>
  </div>

  <div class="mod-form-grid">
    <section class="adm-card">
      <div class="adm-card__header"><h2 class="adm-card__title">Existing Customer Pages</h2></div>
      <div class="adm-table-wrap">
        <table class="adm-table">
          <thead><tr><th>Page</th><th>Updated</th><th>Status</th><th style="text-align:right;">Action</th></tr></thead>
          <tbody>
            <?php foreach ($b2_static_pages as $pg): ?>
            <tr>
              <td><strong><?php echo e($pg['title']); ?></strong><br><span style="font-size:0.75rem;color:var(--adm-muted);"><?php echo e($pg['slug']); ?></span></td>
              <td style="white-space:nowrap;"><?php echo e($pg['updated']); ?></td>
              <td><span class="adm-badge adm-badge--success"><?php echo e($pg['status']); ?></span></td>
              <td style="text-align:right;"><button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-demo-action="Edit <?php echo e($pg['title']); ?>" data-demo-detail="Use the safe editor panel to preview editing without executable HTML/PHP.">Edit</button></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <form class="adm-card" data-demo-form novalidate>
      <div class="adm-card__header"><h2 class="adm-card__title">Quick Content Editor (Preview)</h2></div>
      <div class="adm-card__body mod-stack">
        <div class="adm-field"><label class="adm-label">Page Title *</label><input type="text" class="adm-input" value="Cancellation Policy" required></div>
        <div class="adm-field">
          <label class="adm-label">Content Body (Safe Formatting Only)</label>
          <div class="b2-rte-toolbar" aria-label="Formatting toolbar">
            <button type="button" class="b2-rte-btn">H2</button>
            <button type="button" class="b2-rte-btn">B</button>
            <button type="button" class="b2-rte-btn">I</button>
            <button type="button" class="b2-rte-btn">List</button>
            <button type="button" class="b2-rte-btn">Link</button>
          </div>
          <textarea class="mod-textarea" style="border-radius:0 0 var(--adm-radius-md) var(--adm-radius-md);">Free cancellation rules and refund timelines are configurable per operator. Clients should have legal counsel review policy text before publishing.</textarea>
        </div>
        <div class="adm-field"><label class="adm-label">SEO Description</label><input type="text" class="adm-input" value="Review cancellation windows, rescheduling rules and refund timelines."></div>
        <div class="mod-form-actions"><button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Validate Content Preview</button></div>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
