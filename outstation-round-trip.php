<?php
require_once __DIR__ . '/config/site.php';
$page_title       = 'Outstation Round-Trip Cab — ' . $site['business_name'];
$page_description = 'Plan flexible multi-day outstation round-trip road journeys with dedicated AC cabs and clear fares.';
$active_nav       = 'services';
include __DIR__ . '/includes/header.php';
$srv = $services['round_trip'];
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

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
      <?php foreach ($srv['highlights'] as $hl): ?>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 flex items-start gap-3">
          <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5"></i>
          <p class="text-sm font-medium text-slate-800"><?php echo e($hl); ?></p>
        </div>
      <?php endforeach; ?>
    </div>

    <div>
      <h2 class="text-2xl font-extrabold text-slate-900 mb-6">Recommended Vehicles for Round Trips</h2>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach (array_slice($vehicles,0,3) as $vehicle): include __DIR__ . '/includes/vehicle-card.php'; endforeach; ?>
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
