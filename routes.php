<?php
require_once __DIR__ . '/config/site.php';
$page_title       = 'Popular Intercity Routes — ' . $site['business_name'];
$page_description = 'Browse sample intercity cab routes with approximate distances, durations, and illustrative starting fares.';
$active_nav       = 'routes';
include __DIR__ . '/includes/header.php';
?>

<section class="page-hero text-white py-12 lg:py-16">
  <div class="site-shell relative z-10">
    <nav class="text-xs text-slate-300 mb-3 flex items-center gap-1.5" aria-label="Breadcrumb">
      <a href="<?php echo e(page_url('index.php')); ?>" class="hover:text-amber-400">Home</a>
      <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
      <span class="text-white">Popular Routes</span>
    </nav>
    <h1 class="text-3xl sm:text-4xl font-extrabold">Popular Outstation Routes</h1>
    <p class="text-sm sm:text-base text-slate-300 mt-2 max-w-2xl">Explore commonly requested intercity corridors with approximate travel distances and illustrative sample fares.</p>
  </div>
</section>

<section class="py-10 lg:py-14">
  <div class="site-shell">
    <div class="route-grid">
      <?php foreach ($popular_routes as $route): ?>
        <?php include __DIR__ . '/includes/route-card.php'; ?>
      <?php endforeach; ?>
    </div>
    <p class="section-note">Starting fares are illustrative. Distances and travel times are approximate.</p>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
