<?php
require_once __DIR__ . '/includes/batch2-data.php';

$active_menu    = 'website';
$active_submenu = 'header-footer';
$page_heading   = 'Header & Footer';
$breadcrumbs    = ['Website Management', 'Header & Footer'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Header &amp; Footer</h1><p class="mod-head__sub">Controls topbar phone, CTA button, social links and footer content. Shared branding comes from Company Profile.</p></div>
  </div>

  <form class="mod-form-grid" data-demo-form novalidate>
    <section class="adm-card">
      <div class="adm-card__header"><h2 class="adm-card__title">Website Header</h2></div>
      <div class="adm-card__body mod-stack">
        <div class="adm-field"><label class="adm-label">Active Logo Preview</label><img src="<?php echo e(admin_shared_asset_url($admin_brand['logo_dark'])); ?>" alt="<?php echo e($admin_brand['company_name']); ?>" style="height:30px;padding:0.25rem 0;"></div>
        <div class="adm-field"><label class="adm-label">Support Phone Display</label><input type="text" class="adm-input" value="<?php echo e($site['phone_display']); ?>"></div>
        <div class="adm-field"><label class="adm-label">Primary Header CTA Text</label><input type="text" class="adm-input" value="Book a Cab"></div>
        <div class="adm-field"><label class="adm-label">Topbar Announcement (Optional)</label><input type="text" class="adm-input" placeholder="e.g. 24x7 airport pickups available"></div>
      </div>
    </section>

    <section class="adm-card">
      <div class="adm-card__header"><h2 class="adm-card__title">Website Footer</h2></div>
      <div class="adm-card__body mod-stack">
        <div class="adm-field"><label class="adm-label">Company Short Description</label><textarea class="mod-textarea"><?php echo e($site['meta_description']); ?></textarea></div>
        <div class="adm-field"><label class="adm-label">Copyright Owner</label><input type="text" class="adm-input" value="<?php echo e($site['copyright_owner']); ?>"></div>
        <div class="adm-field"><label class="adm-label">Support Hours Note</label><input type="text" class="adm-input" value="<?php echo e($site['support_hours']); ?>"></div>
        <div class="mod-form-actions"><button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Validate Preview</button></div>
      </div>
    </section>
  </form>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
