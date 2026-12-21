<?php
require_once __DIR__ . '/config/site.php';
$page_title       = 'About Us — ' . $site['business_name'];
$page_description = 'Learn about our focus on clear cab booking, passenger comfort, and transparent travel options.';
$active_nav       = 'about';
include __DIR__ . '/includes/header.php';
?>

<section class="page-hero text-white py-12 lg:py-16">
  <div class="site-shell relative z-10">
    <nav class="text-xs text-slate-300 mb-3 flex items-center gap-1.5" aria-label="Breadcrumb">
      <a href="<?php echo e(page_url('index.php')); ?>" class="hover:text-amber-400">Home</a>
      <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
      <span class="text-white">About Us</span>
    </nav>
    <h1 class="text-3xl sm:text-4xl font-extrabold">About <?php echo e($site['business_name']); ?></h1>
    <p class="text-sm sm:text-base text-slate-300 mt-2 max-w-2xl">Designed to make local, airport, and outstation cab booking straightforward, transparent, and comfortable for every traveller.</p>
  </div>
</section>

<section class="py-12 lg:py-16">
  <div class="site-shell space-y-12">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 items-center">
      <div class="rounded-2xl overflow-hidden shadow-md aspect-[16/10] bg-slate-200">
        <img src="<?php echo e(asset_url('assets/images/destinations/city-drive.webp')); ?>" alt="Urban cab service" loading="lazy" class="w-full h-full object-cover">
      </div>
      <div class="space-y-4">
        <span class="text-xs font-bold uppercase tracking-wider text-amber-600">Our Approach</span>
        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Clear Choices Without Unnecessary Complexity</h2>
        <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
          Travellers should not have to search through cluttered pages just to compare a sedan with an SUV or understand what an estimated fare includes. This frontend focuses on immediate clarity: select a trip type, review vehicle options, and submit your request in a few intuitive steps.
        </p>
        <p class="text-sm text-slate-600 leading-relaxed">
          All business details, branding, colors, routes, and service configurations shown in this Phase 1 demonstration are centrally managed so independent cab operators can tailor the website to their own identity.
        </p>
        <div class="pt-2 flex flex-wrap gap-3">
          <a href="<?php echo e(page_url('fleet.php')); ?>" class="btn-primary px-5 py-2.5 rounded-xl text-sm font-semibold">Explore Our Fleet</a>
          <a href="<?php echo e(page_url('contact.php')); ?>" class="px-5 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-sm font-semibold text-slate-800">Contact Us</a>
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
      <?php foreach ($why_choose_us as $item): ?>
        <div class="bg-white rounded-2xl border border-slate-200 p-6">
          <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center mb-4">
            <i data-lucide="<?php echo e($item['icon']); ?>" class="w-5 h-5"></i>
          </div>
          <h3 class="text-base font-bold text-slate-900 mb-1.5"><?php echo e($item['title']); ?></h3>
          <p class="text-sm text-slate-600 leading-relaxed"><?php echo e($item['desc']); ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
