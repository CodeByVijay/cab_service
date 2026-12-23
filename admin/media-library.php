<?php
require_once __DIR__ . '/includes/batch2-data.php';

$active_menu    = 'website';
$active_submenu = 'media-library';
$page_heading   = 'Media Library';
$breadcrumbs    = ['Website Management', 'Media Library'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Media Library</h1><p class="mod-head__sub">Centralized local assets &amp; ordinary photo uploads (aspect ratios preserved; previews stay local).</p></div>
  </div>

  <!-- Upload / Local Preview Dropzone -->
  <section class="adm-card">
    <div class="adm-card__body">
      <div class="mod-upload-zone">
        <i data-lucide="upload-cloud" style="width:26px;height:26px;color:var(--adm-primary);" aria-hidden="true"></i>
        <span><strong>Drop or pick images</strong> (JPG, PNG, WebP, SVG) for instant local browser preview. No server upload occurs.</span>
        <input type="file" accept="image/*" multiple data-image-preview="#media-new-previews">
        <div id="media-new-previews" class="mod-upload-previews"></div>
      </div>
    </div>
  </section>

  <!-- Filterable Grid -->
  <section class="adm-card" data-list-root>
    <div class="mod-toolbar">
      <div class="mod-search"><i data-lucide="search" aria-hidden="true"></i><input type="search" id="media-search" name="media_search" data-list-search placeholder="Search filename, alt text..."></div>
      <div class="mod-filters">
        <select id="media-cat" name="media_cat" class="mod-select" data-list-filter="cat">
          <option value="all">All Categories</option>
          <option value="Company Branding">Company Branding</option>
          <option value="Hero & Banners">Hero &amp; Banners</option>
          <option value="Vehicles">Vehicles</option>
          <option value="Routes">Routes</option>
          <option value="Destinations">Destinations</option>
          <option value="Services">Services</option>
        </select>
      </div>
    </div>

    <div class="adm-card__body mod-media-grid">
      <?php foreach ($b2_media_items as $m): ?>
      <article class="mod-media-card" data-list-item data-cat="<?php echo e($m['cat']); ?>">
        <img src="<?php echo e(admin_shared_asset_url($m['path'])); ?>" alt="<?php echo e($m['alt']); ?>" class="mod-media-card__img" style="object-fit:<?php echo $m['type'] === 'SVG' ? 'contain;padding:1.25rem;background:#F4F6F6;' : 'cover;'; ?>">
        <div class="mod-media-card__body">
          <strong style="font-size:0.875rem;word-break:break-all;"><?php echo e($m['name']); ?></strong>
          <span style="font-size:0.75rem;color:var(--adm-muted);"><?php echo e($m['cat']); ?> · <?php echo e($m['dims']); ?> · <?php echo e($m['size']); ?></span>
          <div style="display:flex;gap:0.4rem;margin-top:auto;padding-top:0.45rem;">
            <button type="button" class="adm-btn adm-btn--soft adm-btn--sm" style="flex:1 1 auto;" data-demo-action="Media Details" data-demo-detail="<?php echo e($m['name'] . ' (' . $m['dims'] . ', ' . $m['size'] . ') — ' . $m['alt']); ?>">Inspect</button>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <div class="mod-empty" data-list-empty hidden><strong>No media files match</strong></div>
    <div class="mod-pagination"><span data-list-count><?php echo count($b2_media_items); ?> assets</span></div>
  </section>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
