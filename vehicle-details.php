<?php
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/config/demo-data.php';

$vehicle_id = $_GET['id'] ?? 'sedan';
$vehicle    = $vehicles[$vehicle_id] ?? reset($vehicles);

$page_title       = $vehicle['name'] . ' — Fleet Details — ' . $site['business_name'];
$page_description = $vehicle['description'];
$active_nav       = 'fleet';
$load_swiper      = true;

// Build gallery array compatible with future admin-uploaded multiple images.
// Falls back cleanly to single primary image when no gallery array is provided.
if (!empty($vehicle['gallery']) && is_array($vehicle['gallery'])) {
    $gallery_images = $vehicle['gallery'];
} else {
    $gallery_images = [
        [
            'src'     => $vehicle['image'],
            'alt'     => 'Illustrative ' . $vehicle['name'] . ' — Primary view',
            'caption' => $vehicle['name'] . ' — Studio Photo',
        ],
    ];
    $jpg_variant = preg_replace('/\.webp$/i', '.jpg', $vehicle['image']);
    if ($jpg_variant !== $vehicle['image'] && is_file(__DIR__ . '/' . $jpg_variant)) {
        $gallery_images[] = [
            'src'     => $jpg_variant,
            'alt'     => 'Illustrative ' . $vehicle['name'] . ' — Alternate format sample',
            'caption' => $vehicle['name'] . ' — Standard JPG Photo',
        ];
    }
    $gallery_images[] = [
        'src'     => 'assets/images/destinations/highway-outstation.webp',
        'alt'     => 'Outstation highway travel context',
        'caption' => 'Outstation Highway Context',
    ];
    $gallery_images[] = [
        'src'     => 'assets/images/destinations/city-drive.webp',
        'alt'     => 'In-city commute travel context',
        'caption' => 'In-City Commute Context',
    ];
}
$gallery_count  = count($gallery_images);
$gallery_single = ($gallery_count <= 1);

// Resolve actual image dimensions for each gallery image (PHP 7.3 compatible).
foreach ($gallery_images as $gi => $gitem) {
    $abs_path = __DIR__ . '/' . ltrim($gitem['src'], '/');
    if (is_file($abs_path)) {
        $size = @getimagesize($abs_path);
        if (is_array($size) && !empty($size[0]) && !empty($size[1])) {
            $gallery_images[$gi]['width']  = (int) $size[0];
            $gallery_images[$gi]['height'] = (int) $size[1];
        }
    }
}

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
    <p class="text-sm sm:text-base text-slate-300 mt-1.5"><?php echo e($vehicle['models']); ?></p>
  </div>
</section>

<section class="py-10 lg:py-14">
  <div class="site-shell">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
      <!-- Image & Overview -->
      <div class="lg:col-span-7 space-y-6">
        <div class="vd-gallery-card<?php echo $gallery_single ? ' vd-gallery-single' : ''; ?>" data-vd-gallery>
          <div class="vd-gallery-stage">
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
                         alt="<?php echo e($gimg['alt'] ?? ('Illustrative ' . $vehicle['name'])); ?>"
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
              <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-center">
                <i data-lucide="snowflake" class="w-5 h-5 text-sky-500 mx-auto mb-1"></i>
                <div class="text-xs text-slate-500">Climate</div>
                <div class="text-sm font-bold text-slate-900"><?php echo $vehicle['ac'] ? 'AC' : 'Non-AC'; ?></div>
              </div>
              <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-center">
                <i data-lucide="fuel" class="w-5 h-5 text-emerald-600 mx-auto mb-1"></i>
                <div class="text-xs text-slate-500">Fuel</div>
                <div class="text-sm font-bold text-slate-900 text-xs leading-tight mt-0.5"><?php echo e($vehicle['fuel_type']); ?></div>
              </div>
            </div>

            <h3 class="text-base font-bold text-slate-900 mb-3">Comfort Features</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-sm text-slate-700">
              <?php foreach ($vehicle['features'] as $feat): ?>
                <div class="flex items-center gap-2">
                  <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                  <span><?php echo e($feat); ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
          <div class="bg-white rounded-2xl border border-slate-200 p-6">
            <h3 class="text-base font-bold text-slate-900 mb-3">Typical Inclusions</h3>
            <ul class="space-y-2 text-sm text-slate-600">
              <?php foreach ($vehicle['inclusions'] as $inc): ?>
                <li class="flex items-start gap-2"><i data-lucide="check" class="w-4 h-4 text-emerald-600 mt-0.5 shrink-0"></i><span><?php echo e($inc); ?></span></li>
              <?php endforeach; ?>
            </ul>
          </div>
          <div class="bg-white rounded-2xl border border-slate-200 p-6">
            <h3 class="text-base font-bold text-slate-900 mb-3">Typical Exclusions</h3>
            <ul class="space-y-2 text-sm text-slate-600">
              <?php foreach ($vehicle['exclusions'] as $exc): ?>
                <li class="flex items-start gap-2"><i data-lucide="minus-circle" class="w-4 h-4 text-amber-600 mt-0.5 shrink-0"></i><span><?php echo e($exc); ?></span></li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>
      </div>

      <!-- Sticky Illustrative Fare Summary -->
      <div class="lg:col-span-5">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 lg:sticky lg:top-24 space-y-5">
          <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div>
              <span class="text-xs text-slate-500">Illustrative Starting Fare</span>
              <div class="text-3xl font-extrabold text-slate-900"><?php echo e(format_price($vehicle['starting_fare'])); ?></div>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 text-xs font-semibold">Demo Rate</span>
          </div>

          <div class="space-y-2.5 text-sm">
            <div class="flex justify-between py-1.5 border-b border-slate-100">
              <span class="text-slate-600">Per KM Outstation Rate</span>
              <span class="font-semibold text-slate-900"><?php echo e(format_price($vehicle['per_km_rate'])); ?> / km</span>
            </div>
            <div class="flex justify-between py-1.5 border-b border-slate-100">
              <span class="text-slate-600">Local 4h / 40km</span>
              <span class="font-semibold text-slate-900"><?php echo e(format_price($vehicle['hourly_rates']['4h_40km'])); ?></span>
            </div>
            <div class="flex justify-between py-1.5 border-b border-slate-100">
              <span class="text-slate-600">Local 8h / 80km</span>
              <span class="font-semibold text-slate-900"><?php echo e(format_price($vehicle['hourly_rates']['8h_80km'])); ?></span>
            </div>
            <div class="flex justify-between py-1.5">
              <span class="text-slate-600">Airport Transfer (from)</span>
              <span class="font-semibold text-slate-900"><?php echo e(format_price($vehicle['airport_fare'])); ?></span>
            </div>
          </div>

          <div>
            <div class="text-xs font-semibold text-slate-700 mb-2">Suitable Trip Types</div>
            <div class="flex flex-wrap gap-1.5">
              <?php foreach ($vehicle['trip_types'] as $t): ?>
                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-medium"><?php echo e($t); ?></span>
              <?php endforeach; ?>
            </div>
          </div>

          <a href="<?php echo e(page_url('search-results.php?service=one_way&category=' . urlencode($vehicle['id']))); ?>"
             class="card-book-action w-full inline-flex items-center justify-center gap-2 btn-accent px-5 py-3.5 rounded-xl text-sm font-bold shadow-sm">
            <span>Select <?php echo e($vehicle['name']); ?> &amp; Check Fare</span>
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
          </a>
          <p class="text-[11px] text-slate-500 text-center">Demonstration rates only. Final fares are confirmed by the operator in production.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>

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
              <img src="<?php echo e(asset_url($lbimg['src'])); ?>" alt="<?php echo e($lbimg['alt'] ?? ('Illustrative ' . $vehicle['name'])); ?>" data-vd-image loading="lazy">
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
