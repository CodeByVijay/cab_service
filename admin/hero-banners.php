<?php
require_once __DIR__ . '/includes/batch2-data.php';

$active_menu    = 'website';
$active_submenu = 'hero-banners';
$page_heading   = 'Hero & Banners';
$breadcrumbs    = ['Website Management', 'Hero & Banners'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Hero &amp; Banners</h1><p class="mod-head__sub">Customize homepage headline, call-to-action buttons and background imagery without editing code.</p></div>
  </div>

  <!-- Live Cinematic Preview -->
  <div class="b2-preview-frame">
    <div class="b2-hero-preview" style="background-image:url('<?php echo e(admin_shared_asset_url('assets/images/banners/hero-bg.webp')); ?>');">
      <span class="adm-badge adm-badge--dark" style="align-self:flex-start;">Live Preview (Desktop Hero)</span>
      <h2 style="color:#FFFFFF;font-size:clamp(1.35rem,3vw,2rem);font-weight:800;max-width:34rem;">Reliable Local &amp; <span style="color:#F4A574;">Outstation</span> Cab Services</h2>
      <p style="color:#CBD5D5;max-width:32rem;font-size:0.9rem;">Book comfortable local, airport transfer, hourly rental and intercity rides with transparent fares.</p>
      <div style="display:flex;gap:0.5rem;flex-wrap:wrap;margin-top:0.5rem;">
        <span class="adm-btn adm-btn--accent adm-btn--sm">Book a Ride</span>
        <span class="adm-btn adm-btn--ghost adm-btn--sm" style="color:#FFFFFF;border-color:rgba(255,255,255,0.35);">Explore Fleet</span>
      </div>
    </div>
  </div>

  <form class="adm-card" data-demo-form novalidate>
    <div class="adm-card__body mod-stack">
      <div class="mod-form-grid">
        <div class="adm-field"><label class="adm-label">Main Heading *</label><input type="text" class="adm-input" value="Reliable Local &amp; Outstation Cab Services" required></div>
        <div class="adm-field"><label class="adm-label">Highlighted Accent Word</label><input type="text" class="adm-input" value="Outstation"></div>
        <div class="adm-field mod-span-2"><label class="adm-label">Hero Description</label><textarea class="mod-textarea">Book comfortable local, airport transfer, hourly rental and intercity rides with transparent fares.</textarea></div>
        <div class="adm-field"><label class="adm-label">Primary CTA Text</label><input type="text" class="adm-input" value="Book a Ride"></div>
        <div class="adm-field"><label class="adm-label">Secondary CTA Text</label><input type="text" class="adm-input" value="Explore Fleet"></div>
      </div>

      <div class="adm-field">
        <label class="adm-label">Desktop Banner Image (Local Preview)</label>
        <div class="mod-upload-zone">
          <i data-lucide="image-plus" style="width:22px;height:22px;color:var(--adm-primary);" aria-hidden="true"></i>
          <span>Ordinary landscape photos are supported (no transparent renders required).</span>
          <input type="file" accept="image/*" data-image-preview="#hero-img-preview">
          <div id="hero-img-preview" class="mod-upload-previews">
            <img src="<?php echo e(admin_shared_asset_url('assets/images/banners/hero-bg.webp')); ?>" alt="Current hero banner">
          </div>
        </div>
      </div>

      <div class="mod-form-actions">
        <button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Validate Banner Changes</button>
      </div>
    </div>
  </form>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
