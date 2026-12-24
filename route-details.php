<?php

require_once __DIR__.'/config/site.php';
require_once __DIR__.'/app/data/website-catalog.php';

$routeId = $_GET['route'] ?? '';
$matches = [];
if (is_string($routeId) && preg_match('/\A[0-9]{1,18}\z/',$routeId)) {
    $matches = website_routes(cab_pdo(),(int)$routeId);
} elseif (is_string($routeId) && preg_match('/\A[a-z0-9-]{1,100}\z/',$routeId)) {
    foreach (website_routes(cab_pdo()) as $candidate) {
        $legacy = strtolower(trim(preg_replace('/[^a-z0-9]+/i','-',$candidate['from'].'-'.$candidate['to']),'-'));
        if ($legacy===$routeId || str_replace('-to-','-',$routeId)===$legacy) {
            header('Location: '.page_url('route-details.php?route='.$candidate['slug']),true,302);
            exit;
        }
    }
}
if (!$matches) {require __DIR__.'/404.php';exit;}
$route = $matches[0];
$canonicalDetail = 'route-details.php?route='.$route['slug'];
$routeEstimates = in_array('one_way',$site['enabled_services'],true)
    ? website_route_estimates(cab_pdo(),$route,website_fleet(cab_pdo()),$site['currency_code']) : [];
$route['starting'] = $routeEstimates ? min(array_column($routeEstimates,'estimate')) : null;
$page_title       = $route['from'] . ' to ' . $route['to'] . ' Cab — ' . $site['business_name'];
$page_description = $route['overview'];
$active_nav       = 'routes';
include __DIR__ . '/includes/header.php';
?>

<section class="page-hero text-white py-12 lg:py-16">
  <div class="site-shell relative z-10">
    <nav class="text-xs text-slate-300 mb-3 flex items-center gap-1.5" aria-label="Breadcrumb">
      <a href="<?php echo e(page_url('index.php')); ?>" class="hover:text-amber-400">Home</a>
      <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
      <a href="<?php echo e(page_url('routes.php')); ?>" class="hover:text-amber-400">Popular Routes</a>
      <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
      <span class="text-white"><?php echo e($route['from'] . ' to ' . $route['to']); ?></span>
    </nav>
    <h1 class="text-3xl sm:text-4xl font-extrabold"><?php echo e($route['from'] . ' to ' . $route['to']); ?> Cab</h1>
    <div class="flex flex-wrap items-center gap-4 text-sm text-slate-200 mt-3">
      <span class="inline-flex items-center gap-1.5"><i data-lucide="map" class="w-4 h-4 text-amber-400"></i> <?php echo e((string) $route['distance_km']); ?> km approx.</span>
      <span class="inline-flex items-center gap-1.5"><i data-lucide="clock" class="w-4 h-4 text-amber-400"></i> <?php echo e($route['duration']); ?></span>
      <span class="inline-flex items-center gap-1.5"><i data-lucide="tag" class="w-4 h-4 text-amber-400"></i> <?php echo $route['starting']===null ? 'Request a quote' : e('Estimate from '.format_price($route['starting'])); ?></span>
    </div>
  </div>
</section>

<section class="py-10 lg:py-14">
  <div class="site-shell space-y-12">
    <div class="route-booking">
      <?php
      $default_service = 'one_way';
      $prefill_from    = $route['from'];
      $prefill_to      = $route['to'];
      include __DIR__ . '/includes/booking-form.php';
      ?>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
      <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
        <h2 class="text-xl font-bold text-slate-900">Route Overview</h2>
        <p class="text-sm text-slate-600 leading-relaxed"><?php echo e($route['overview']); ?></p>
        <?php if ($route['image']): ?><img src="<?php echo e(asset_url($route['image'])); ?>" alt="" loading="lazy"><?php endif; ?>
      </div>

      <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-6">
        <h2 class="text-xl font-bold text-slate-900 mb-4">Trip Estimates by Category</h2>
        <div class="space-y-3">
          <?php if (!$routeEstimates): ?><p><a class="text-action" href="<?php echo e(page_url('contact.php')); ?>">Request a quote for this route</a></p><?php endif; ?>
          <?php foreach ($routeEstimates as $v): ?>
            <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200/80">
              <div>
                <div class="text-sm font-bold text-slate-900"><?php echo e($v['name']); ?></div>
                <div class="text-[11px] text-slate-500"><?php echo e((string) $v['passengers']); ?> Seats · <?php echo e((string) $v['luggage']); ?> Bags</div>
              </div>
              <div class="text-right">
                <div class="text-sm font-extrabold text-slate-900"><?php echo e(format_price($v['estimate'])); ?></div>
                <div class="text-xs text-slate-500"><?php echo e($v['date'].' · 09:00'); ?></div>
                <a href="<?php echo e(page_url('index.php?service=one_way&from=' . urlencode($route['from']) . '&to=' . urlencode($route['to']) . '#booking-widget')); ?>" class="card-book-action text-[11px] font-bold text-amber-700 hover:underline">Check fare &rarr;</a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
