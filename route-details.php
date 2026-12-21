<?php
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/config/demo-data.php';

$slug  = $_GET['route'] ?? '';
$route = $popular_routes[0];
foreach ($popular_routes as $r) {
    if ($r['slug'] === $slug) {
        $route = $r;
        break;
    }
}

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
      <span class="inline-flex items-center gap-1.5"><i data-lucide="tag" class="w-4 h-4 text-amber-400"></i> From <?php echo e(format_price($route['starting'])); ?>*</span>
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
        <h3 class="text-base font-bold text-slate-900 pt-2">Route Highlights</h3>
        <ul class="space-y-2 text-sm text-slate-700">
          <?php foreach ($route['highlights'] as $hl): ?>
            <li class="flex items-center gap-2"><i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i> <?php echo e($hl); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-6">
        <h2 class="text-xl font-bold text-slate-900 mb-4">Illustrative Fares by Cab</h2>
        <div class="space-y-3">
          <?php foreach (['hatchback', 'sedan', 'suv', 'premium_suv'] as $vid):
            $v = $vehicles[$vid];
            $est = max($v['starting_fare'], $route['distance_km'] * $v['per_km_rate']);
          ?>
            <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200/80">
              <div>
                <div class="text-sm font-bold text-slate-900"><?php echo e($v['name']); ?></div>
                <div class="text-[11px] text-slate-500"><?php echo e((string) $v['passengers']); ?> Seats · <?php echo e((string) $v['luggage']); ?> Bags</div>
              </div>
              <div class="text-right">
                <div class="text-sm font-extrabold text-slate-900"><?php echo e(format_price($est)); ?></div>
                <a href="<?php echo e(page_url('booking.php?service=one_way&vehicle=' . urlencode($vid) . '&from=' . urlencode($route['from']) . '&to=' . urlencode($route['to']) . '&fare=' . urlencode((string) $est))); ?>" class="card-book-action text-[11px] font-bold text-amber-700 hover:underline">Select &rarr;</a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
