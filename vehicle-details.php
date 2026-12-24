<?php

require_once __DIR__.'/config/site.php';
require_once __DIR__.'/app/data/website-catalog.php';

$vehicleId = $_GET['id'] ?? '';
$matches = [];
if (is_string($vehicleId) && preg_match('/\A[0-9]{1,18}\z/',$vehicleId)) {
    $matches = website_fleet(cab_pdo(),(int)$vehicleId);
} elseif (is_string($vehicleId) && preg_match('/\A[a-z0-9_-]{1,80}\z/',$vehicleId)) {
    foreach (website_fleet(cab_pdo()) as $candidate) {
        $legacy = strtolower(trim(preg_replace('/[^a-z0-9]+/i','-',$candidate['name']),'-'));
        if ($legacy===str_replace('_','-',$vehicleId)) {
            header('Location: '.page_url('vehicle-details.php?id='.$candidate['id']),true,302);
            exit;
        }
    }
}
if (!$matches) {require __DIR__.'/404.php';exit;}
$vehicle = reset($matches);
$page_title       = $vehicle['name'] . ' — Fleet Details — ' . $site['business_name'];
$page_description = $vehicle['description'];
$active_nav       = 'fleet';
$load_swiper      = true;

$gallery_images = [];
foreach (website_vehicle_gallery(cab_pdo(),(int)$vehicle['id']) as $photo) {
    $gallery_images[]=['src'=>'catalog-image.php?type=vehicle&id='.$photo,'alt'=>$vehicle['name'],'caption'=>$vehicle['name']];
}
$gallery_count = count($gallery_images);
$gallery_single = $gallery_count<=1;
$canonicalDetail = 'vehicle-details.php?id='.$vehicle['id'];

include __DIR__ . '/includes/header.php';
?>

<section class="page-hero text-white py-10 lg:py-14">
  <div class="site-shell relative z-10">
    <nav class="text-xs text-slate-300 mb-3 flex items-center gap-1.5" aria-label="Breadcrumb">
      <a href="<?php echo e(page_url('index.php')); ?>" class="hover:text-amber-400">Home</a>
      <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
      <a href="<?php echo e(page_url('fleet.php')); ?>" class="hover:text-amber-400">Our Fleet</a>
      <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
      <span class="text-white"><?php echo e($vehicle['name']); ?></span>
    </nav>
    <h1 class="text-3xl sm:text-4xl font-extrabold"><?php echo e($vehicle['name']); ?></h1>
    <p class="text-sm sm:text-base text-slate-300 mt-1.5"><?php echo e($vehicle['description']); ?></p>
  </div>
</section>

<section class="py-10 lg:py-14">
  <div class="site-shell">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
      <!-- Image & Overview -->
      <div class="lg:col-span-7 space-y-6">
        <div class="vd-gallery-card<?php echo $gallery_single ? ' vd-gallery-single' : ''; ?>" data-vd-gallery>
          <?php if ($gallery_images): ?><div class="vd-gallery-stage">
            <span class="vd-gallery-counter" data-vd-counter aria-live="polite">1 / <?php echo e((string) $gallery_count); ?></span>
            <button type="button" class="vd-expand-btn" data-vd-expand aria-label="Open full-screen photo preview">
              <i data-lucide="maximize-2" aria-hidden="true"></i>
              <span>Fullscreen</span>
            </button>

            <div class="swiper vd-main-swiper" aria-label="<?php echo e($vehicle['name']); ?> photo gallery">
              <div class="swiper-wrapper">
                <?php foreach ($gallery_images as $idx => $gimg): ?>
                  <div class="swiper-slide" data-caption="<?php echo e($gimg['caption'] ?? $vehicle['name']); ?>">
                    <img src="<?php echo e(asset_url($gimg['src'])); ?>"
                         alt="<?php echo e($gimg['alt'] ?? ($vehicle['name'])); ?>"
                         <?php if (!empty($gimg['width']) && !empty($gimg['height'])): ?>width="<?php echo (int) $gimg['width']; ?>" height="<?php echo (int) $gimg['height']; ?>"<?php endif; ?>
                         data-vd-image
                         loading="eager"
                         decoding="async">
                    <?php if (!empty($gimg['caption'])): ?>
                      <span class="vd-slide-caption"><?php echo e($gimg['caption']); ?></span>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>

            <?php if (!$gallery_single): ?>
              <button type="button" class="vd-nav-btn vd-prev" aria-label="Previous photo">
                <i data-lucide="chevron-left" aria-hidden="true"></i>
              </button>
              <button type="button" class="vd-nav-btn vd-next" aria-label="Next photo">
                <i data-lucide="chevron-right" aria-hidden="true"></i>
              </button>
            <?php endif; ?>
          </div>

          <?php if (!$gallery_single): ?>
            <div class="vd-gallery-thumbs-wrap">
              <div class="swiper vd-thumbs-swiper" aria-label="Gallery thumbnails">
                <div class="swiper-wrapper">
                  <?php foreach ($gallery_images as $tidx => $timg): ?>
                    <div class="swiper-slide" role="button" tabindex="0" aria-label="<?php echo e('View photo ' . ($tidx + 1) . ' of ' . $gallery_count); ?>" data-thumb-index="<?php echo (int) $tidx; ?>">
                      <img src="<?php echo e(asset_url($timg['src'])); ?>"
                           alt=""
                           <?php if (!empty($timg['width']) && !empty($timg['height'])): ?>width="<?php echo (int) $timg['width']; ?>" height="<?php echo (int) $timg['height']; ?>"<?php endif; ?>
                           data-vd-image
                           loading="eager"
                           decoding="async">
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
              <div class="vd-pagination" aria-hidden="true"></div>
            </div>
          <?php endif; ?>

          <?php else: ?><div class="cms-vehicle-fallback"><i data-lucide="car-front" aria-hidden="true"></i></div><?php endif; ?>
          <div class="p-6">
            <h2 class="text-xl font-bold text-slate-900 mb-2">Vehicle Overview</h2>
            <p class="text-sm text-slate-600 leading-relaxed mb-5"><?php echo e($vehicle['description']); ?></p>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
              <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-center">
                <i data-lucide="users" class="w-5 h-5 text-amber-600 mx-auto mb-1"></i>
                <div class="text-xs text-slate-500">Passengers</div>
                <div class="text-sm font-bold text-slate-900"><?php echo e((string) $vehicle['passengers']); ?> Seats</div>
              </div>
              <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-center">
                <i data-lucide="briefcase" class="w-5 h-5 text-amber-600 mx-auto mb-1"></i>
                <div class="text-xs text-slate-500">Luggage</div>
                <div class="text-sm font-bold text-slate-900"><?php echo e((string) $vehicle['luggage']); ?> Bags</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="lg:col-span-5">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 lg:sticky lg:top-24 space-y-5">
          <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div>
              <span class="text-xs text-slate-500">Fare estimate</span>
              <div class="text-3xl font-extrabold text-slate-900">Check trip fares</div>
            </div>
          </div>
          <p>Choose a service and enter your trip details for applicable pricing.</p>
          <a href="<?php echo e(page_url('index.php#booking-widget')); ?>"
             class="card-book-action w-full inline-flex items-center justify-center gap-2 btn-accent px-5 py-3.5 rounded-xl text-sm font-bold shadow-sm">
            <span>Select <?php echo e($vehicle['name']); ?> &amp; Check Fare</span>
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
          </a>
          <p class="text-[11px] text-slate-500 text-center">Availability and fares depend on your route and pickup time.</p>
        </div>
      </div>
    </div>
  </div>
</section>



<?php if ($gallery_images): ?>
<!-- Full-Screen Vehicle Gallery Lightbox (supports pinch-to-zoom) -->
<div id="vd-lightbox" class="vd-lightbox" role="dialog" aria-modal="true" aria-hidden="true" aria-label="<?php echo e($vehicle['name']); ?> full-screen photo preview">
  <div class="vd-lightbox-bar">
    <div class="vd-lightbox-meta">
      <span class="vd-lightbox-counter" data-lb-counter>1 / <?php echo e((string) $gallery_count); ?></span>
      <span class="vd-lightbox-title" data-lb-title><?php echo e($gallery_images[0]['caption'] ?? $vehicle['name']); ?></span>
    </div>
    <div class="vd-lightbox-actions">
      <button type="button" class="vd-lightbox-btn" data-lb-zoom aria-label="Toggle zoom" aria-pressed="false">
        <i data-lucide="zoom-in" aria-hidden="true"></i>
      </button>
      <button type="button" class="vd-lightbox-btn" data-lb-close aria-label="Close preview">
        <i data-lucide="x" aria-hidden="true"></i>
      </button>
    </div>
  </div>
  <div class="vd-lightbox-body">
    <div class="swiper vd-lightbox-swiper">
      <div class="swiper-wrapper">
        <?php foreach ($gallery_images as $lbimg): ?>
          <div class="swiper-slide">
            <div class="swiper-zoom-container">
              <img src="<?php echo e(asset_url($lbimg['src'])); ?>" alt="<?php echo e($lbimg['alt'] ?? ($vehicle['name'])); ?>" data-vd-image loading="lazy">
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php if (!$gallery_single): ?>
      <button type="button" class="vd-lightbox-nav vd-lightbox-prev" aria-label="Previous photo">
        <i data-lucide="chevron-left" aria-hidden="true"></i>
      </button>
      <button type="button" class="vd-lightbox-nav vd-lightbox-next" aria-label="Next photo">
        <i data-lucide="chevron-right" aria-hidden="true"></i>
      </button>
    <?php endif; ?>
  </div>
</div>
<?php endif; include __DIR__.'/includes/footer.php'; ?>
