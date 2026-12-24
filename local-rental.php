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
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <?php foreach ($rental_packages as $pkg):
          $pkg_km = (string)$pkg['included_km'];
          if (strpos($pkg_km, '.') !== false) {
              $pkg_km = rtrim(rtrim($pkg_km, '0'), '.');
          }
        ?>
          <div class="bg-white rounded-2xl border border-slate-200 p-6 h-full flex flex-col justify-between shadow-xs hover:shadow-md transition-shadow">
            <div>
              <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 text-amber-700 text-xs font-bold mb-3">
                <i data-lucide="clock" class="w-3.5 h-3.5"></i> <?php echo e($pkg['name']); ?>
              </div>
              <h3 class="text-lg font-bold text-slate-900 mb-1.5"><?php echo e(($pkg['included_minutes']/60) . ' Hours / ' . $pkg_km . ' KM'); ?></h3>
            </div>
            <a href="<?php echo e(page_url('local-rental.php#booking-widget')); ?>"
               class="card-book-action mt-4 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl btn-primary text-xs font-semibold">
              Check Package Fares <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
          </div>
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
