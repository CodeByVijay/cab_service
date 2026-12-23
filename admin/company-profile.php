<?php
require_once __DIR__ . '/includes/batch3-data.php';

$active_menu    = 'settings';
$active_submenu = 'company-profile';
$page_heading   = 'Company Profile';
$breadcrumbs    = ['Settings', 'Company Profile'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Company Profile</h1><p class="mod-head__sub">Single source of truth for company identity, regional defaults and business hours. Tax details live in Tax &amp; Invoice Settings.</p></div>
  </div>

  <form class="mod-stack" data-demo-form novalidate>
    <section class="adm-card">
      <div class="adm-card__header"><h2 class="adm-card__title">Basic Information</h2></div>
      <div class="adm-card__body mod-form-grid mod-form-grid--3">
        <div class="adm-field"><label class="adm-label">Company Display Name *</label><input type="text" class="adm-input" value="<?php echo e($site['business_name']); ?>" required></div>
        <div class="adm-field"><label class="adm-label">Legal Business Name</label><input type="text" class="adm-input" value="<?php echo e($site['copyright_owner']); ?>"></div>
        <div class="adm-field"><label class="adm-label">Business Type</label><select class="adm-input"><option>Proprietorship</option><option>Partnership</option><option>Private Limited</option><option>LLP</option></select></div>
        <div class="adm-field"><label class="adm-label">Established Year</label><input type="number" class="adm-input" value="2020"></div>
        <div class="adm-field mod-span-2"><label class="adm-label">Website Domain</label><input type="url" class="adm-input" placeholder="https://yourdomain.com"></div>
        <div class="adm-field mod-span-2"><label class="adm-label">Business Description</label><textarea class="mod-textarea"><?php echo e($site['meta_description']); ?></textarea></div>
      </div>
    </section>

    <section class="adm-card">
      <div class="adm-card__header"><h2 class="adm-card__title">Address &amp; Regional Defaults</h2></div>
      <div class="adm-card__body mod-form-grid mod-form-grid--3">
        <div class="adm-field mod-span-2"><label class="adm-label">Business Address</label><input type="text" class="adm-input" value="<?php echo e($site['address']); ?>"></div>
        <div class="adm-field"><label class="adm-label">City</label><input type="text" class="adm-input" value="<?php echo e($site['default_city']); ?>"></div>
        <div class="adm-field"><label class="adm-label">State</label><input type="text" class="adm-input" value="Maharashtra"></div>
        <div class="adm-field"><label class="adm-label">PIN Code</label><input type="text" class="adm-input" value="400001"></div>
        <div class="adm-field"><label class="adm-label">Country</label><input type="text" class="adm-input" value="India"></div>
        <div class="adm-field"><label class="adm-label">Currency</label><select class="adm-input"><option selected>INR (₹)</option><option>USD ($)</option><option>AED</option></select></div>
        <div class="adm-field"><label class="adm-label">Timezone</label><select class="adm-input"><option selected>Asia/Kolkata</option><option>UTC</option></select></div>
        <div class="adm-field"><label class="adm-label">Operating Hours</label><input type="text" class="adm-input" value="<?php echo e($site['support_hours']); ?>"></div>
      </div>
      <div class="adm-card__body"><div class="mod-form-actions"><button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Validate Company Profile</button></div></div>
    </section>
  </form>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
