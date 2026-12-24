<?php
require_once __DIR__ . '/config/site.php';
$page_title       = 'Popular Intercity Routes — ' . $site['business_name'];
$page_description = 'Browse published intercity routes, distances, and estimated trip times.';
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
    <h1 class="text-3xl sm:text-4xl font-extrabold"><?php echo e(($pageContent['title'] ?? '') ?: 'Popular Outstation Routes'); ?></h1>
    <p class="text-sm sm:text-base text-slate-300 mt-2 max-w-2xl"><?php echo e(($pageContent['description'] ?? '') ?: 'Explore published intercity routes and check fares for your trip.'); ?></p>
  </div>
</section>
<?php if (!empty($pageContent['body'])): ?><section class="site-shell py-10 cms-rich"><?php echo cms_rich_text($pageContent['body']); ?></section><?php endif; ?>


<section class="py-10 lg:py-14">
  <div class="site-shell">
    <div class="route-grid">
      <?php foreach ($popular_routes as $route): ?>
        <?php include __DIR__ . '/includes/route-card.php'; ?>
      <?php endforeach; ?>
    </div>
    <?php if (!$popular_routes): ?><p>No routes are currently published. <a href="<?php echo e(page_url('contact.php')); ?>">Request a quote</a>.</p><?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
