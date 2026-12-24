<?php
require_once __DIR__ . '/config/site.php';
$page_title       = 'Outstation One-Way Cab — ' . $site['business_name'];
$page_description = 'Check fares for single-direction intercity one-way cab travel across major cities.';
$active_nav       = 'services';
include __DIR__ . '/includes/header.php';
$srv = $services['one_way'];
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <h2 class="text-lg font-bold text-slate-900 mb-3">Key Benefits</h2>
        <ul class="space-y-2.5 text-sm text-slate-600">
          <?php foreach ($srv['highlights'] as $hl): ?>
            <li class="flex items-start gap-2">
              <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 mt-0.5 shrink-0"></i>
              <span><?php echo e($hl); ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6">
        <h2 class="text-lg font-bold text-slate-900 mb-4">Popular One-Way Routes</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <?php foreach (array_slice($popular_routes, 0, 4) as $r): ?>
            <div class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200/80">
              <div>
                <div class="text-sm font-bold text-slate-900"><?php echo e($r['from'] . ' → ' . $r['to']); ?></div>
                <div class="text-xs text-slate-500"><?php echo e((string) $r['distance_km']); ?> km · <?php echo e($r['duration']); ?></div>
              </div>
              <a href="<?php echo e(page_url('index.php?service=one_way&from=' . urlencode($r['from']) . '&to=' . urlencode($r['to']) . '#booking-widget')); ?>"
                 class="card-book-action text-xs font-bold text-amber-700 hover:text-amber-800 whitespace-nowrap">
                Check fare
              </a>
            </div>
          <?php endforeach; ?>
        </div>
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
