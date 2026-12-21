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
      <h2 class="text-2xl font-extrabold text-slate-900 mb-6">Available Rental Packages (Sample)</h2>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <?php foreach ($rental_packages as $pkg): ?>
          <div class="bg-white rounded-2xl border border-slate-200 p-6 flex flex-col justify-between shadow-xs hover:shadow-md transition-shadow">
            <div>
              <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 text-amber-700 text-xs font-bold mb-3">
                <i data-lucide="clock" class="w-3.5 h-3.5"></i> <?php echo e($pkg['label']); ?>
              </div>
              <h3 class="text-lg font-bold text-slate-900 mb-1.5"><?php echo e($pkg['hours'] . ' Hours / ' . $pkg['km'] . ' KM'); ?></h3>
              <p class="text-sm text-slate-600 mb-4"><?php echo e($pkg['best_for']); ?></p>
              <div class="text-xs text-slate-500 border-t border-slate-100 pt-3">
                Hatchback from <strong class="text-slate-900"><?php echo e(format_price($vehicles['hatchback']['hourly_rates'][$pkg['id']])); ?></strong> ·
                Sedan from <strong class="text-slate-900"><?php echo e(format_price($vehicles['sedan']['hourly_rates'][$pkg['id']])); ?></strong>
              </div>
            </div>
            <a href="<?php echo e(page_url('search-results.php?service=hourly_rental&package=' . urlencode($pkg['id']) . '&city=' . urlencode($site['default_city']) . '&pickup_date=' . urlencode(date('Y-m-d', strtotime('+1 day'))))); ?>"
               class="card-book-action mt-5 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl btn-primary text-xs font-semibold">
              Check Package Fares <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
