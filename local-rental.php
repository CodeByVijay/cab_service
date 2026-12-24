<?php
require_once __DIR__ . '/config/site.php';
$page_title       = 'Local Hourly Rental — ' . $site['business_name'];
$page_description = 'Flexible 4, 8, and 12-hour local cab rental packages for business meetings, errands, and city sightseeing.';
$active_nav       = 'services';
include __DIR__ . '/includes/header.php';
$srv = $services['hourly_rental'];
?>

<section class="page-hero text-white py-12 lg:py-16">
  <div class="site-shell relative z-10">
    <nav class="text-xs text-slate-300 mb-3 flex items-center gap-1.5" aria-label="Breadcrumb">
      <a href="<?php echo e(page_url('index.php')); ?>" class="hover:text-amber-400">Home</a>
      <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
      <a href="<?php echo e(page_url('services.php')); ?>" class="hover:text-amber-400">Services</a>
      <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
      <span class="text-white"><?php echo e($srv['title']); ?></span>
    </nav>
    <h1 class="text-3xl sm:text-4xl font-extrabold"><?php echo e($srv['title']); ?></h1>
    <p class="text-sm sm:text-base text-slate-300 mt-2 max-w-2xl"><?php echo e($srv['description']); ?></p>
  </div>
</section>

<section class="py-10 lg:py-14">
  <div class="site-shell space-y-12">
    <?php include __DIR__ . '/includes/service-booking.php'; ?>

    <div>
      <h2 class="text-2xl font-extrabold text-slate-900 mb-6">Available Rental Packages</h2>
      <div class="packages-grid">
        <?php foreach ($rental_packages as $pkg):
          $pkg_hours = (string)($pkg['included_minutes'] / 60);
          if (strpos($pkg_hours, '.') !== false) {
              $pkg_hours = rtrim(rtrim($pkg_hours, '0'), '.');
          }
          $pkg_km = (string)$pkg['included_km'];
          if (strpos($pkg_km, '.') !== false) {
              $pkg_km = rtrim(rtrim($pkg_km, '0'), '.');
          }
          $pkg_fare = (float)($pkg['starting_fare'] ?? 0);
          $pkg_extra_km = (float)($pkg['extra_km_rate'] ?? 0);
          $pkg_extra_hr = (float)($pkg['extra_hour_rate'] ?? 0);
          $pkg_inclusions = !empty($pkg['inclusions']) ? array_slice($pkg['inclusions'], 0, 3) : [];
          $pkg_exclusions = !empty($pkg['exclusions']) ? array_slice($pkg['exclusions'], 0, 3) : [];
          $pkg_currency = $site['currency_symbol'] ?? ($site['currency_code'] ?? 'INR') . ' ';
          $pkg_fmt = function (float $val) use ($pkg_currency): string {
              $num = fmod($val, 1.0) == 0.0 ? number_format($val, 0) : number_format($val, 2);
              return $pkg_currency . $num;
          };
        ?>
          <article class="package-card">
            <div>
              <span class="package-badge">
                <i data-lucide="clock" aria-hidden="true"></i>
                <?php echo e($pkg_hours . ' Hours'); ?>
              </span>
              <h3><?php echo e($pkg['name']); ?></h3>
              <?php if (!empty($pkg['city_name']) || !empty($pkg['category_name'])): ?>
                <div class="package-meta">
                  <?php if (!empty($pkg['city_name'])): ?>
                    <span><i data-lucide="map-pin" aria-hidden="true"></i><?php echo e($pkg['city_name']); ?></span>
                  <?php endif; ?>
                  <?php if (!empty($pkg['category_name'])): ?>
                    <span><i data-lucide="car" aria-hidden="true"></i><?php echo e($pkg['category_name']); ?></span>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
              <?php if ($pkg_fare > 0): ?>
                <div class="package-fare">
                  <small>Starting fare</small>
                  <strong><?php echo e($pkg_fmt($pkg_fare)); ?></strong>
                </div>
              <?php endif; ?>
              <div class="package-specs">
                <span><i data-lucide="clock" aria-hidden="true"></i><?php echo e($pkg_hours . ' Hours included'); ?></span>
                <span><i data-lucide="route" aria-hidden="true"></i><?php echo e($pkg_km . ' km included'); ?></span>
              </div>
              <?php if ($pkg_extra_km > 0 || $pkg_extra_hr > 0): ?>
                <div class="package-prices">
                  <?php if ($pkg_extra_km > 0): ?>
                    <div><span>Extra km</span><strong><?php echo e($pkg_fmt($pkg_extra_km) . '/km'); ?></strong></div>
                  <?php endif; ?>
                  <?php if ($pkg_extra_hr > 0): ?>
                    <div><span>Extra hour</span><strong><?php echo e($pkg_fmt($pkg_extra_hr) . '/hr'); ?></strong></div>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
              <?php if ($pkg_inclusions || $pkg_exclusions): ?>
                <div class="package-terms">
                  <?php if ($pkg_inclusions): ?>
                    <span><strong>Included:</strong> <?php echo e(implode(', ', $pkg_inclusions)); ?></span>
                  <?php endif; ?>
                  <?php if ($pkg_exclusions): ?>
                    <span><strong>Excluded:</strong> <?php echo e(implode(', ', $pkg_exclusions)); ?></span>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </div>
            <div>
              <a href="<?php echo e(page_url('local-rental.php#booking-widget')); ?>" class="btn-primary w-full">
                Check Package Fares <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i>
              </a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<?php if ($faq_items || $occasions): ?><section class="site-shell py-10 space-y-8">
  <?php if ($occasions): ?><div class="occasions-grid"><?php foreach ($occasions as $occasion): ?>
    <article class="occasion-card"><h3><?php echo e($occasion['title']); ?></h3><p><?php echo e($occasion['description']); ?></p>
      <?php if (!empty($occasion['cta']) && !empty($occasion['url'])): ?><a class="text-action" href="<?php echo e(website_link($occasion['url'])); ?>"><?php echo e($occasion['cta']); ?></a><?php endif; ?>
    </article>
  <?php endforeach; ?></div><?php endif; ?>
  <?php if ($faq_items): include __DIR__.'/includes/faq-list.php'; endif; ?>
</section><?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
