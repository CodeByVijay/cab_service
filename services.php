<?php
require_once __DIR__ . '/config/site.php';
$page_title       = 'All Cab Services — ' . $site['business_name'];
$page_description = 'Explore outstation one-way, round-trip, in-city pickup & drop, local hourly rentals, and airport transfer cab services.';
$active_nav       = 'services';
include __DIR__ . '/includes/header.php';
?>

<section class="page-hero text-white py-12 lg:py-16">
  <div class="site-shell relative z-10">
    <nav class="text-xs text-slate-300 mb-3 flex items-center gap-1.5" aria-label="Breadcrumb">
      <a href="<?php echo e(page_url('index.php')); ?>" class="hover:text-amber-400">Home</a>
      <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
      <span class="text-white">All Services</span>
    </nav>
    <h1 class="text-3xl sm:text-4xl font-extrabold"><?php echo e(($pageContent['title'] ?? '') ?: 'Our Cab Services'); ?></h1>
    <p class="text-sm sm:text-base text-slate-300 mt-2 max-w-2xl"><?php echo e(($pageContent['description'] ?? '') ?: 'Flexible travel solutions for daily city commutes, airport runs, multi-stop rentals, and intercity highways.'); ?></p>
  </div>
</section>
<?php if (!empty($pageContent['body'])): ?><section class="site-shell py-10 cms-rich"><?php echo cms_rich_text($pageContent['body']); ?></section><?php endif; ?>


<section class="py-12 lg:py-16">
  <div class="site-shell space-y-8">
    <?php $service_counter = 0; foreach ($services as $srv): ?>
      <?php if (!in_array($srv['key'], $site['enabled_services'], true)) continue; ?>
      <?php $is_odd = ($service_counter % 2 === 1); $service_counter++; ?>
      <article class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden grid grid-cols-1 lg:grid-cols-12">
        <div class="lg:col-span-5 bg-slate-100 aspect-[16/10] lg:aspect-auto <?php echo $is_odd ? 'lg:order-2' : ''; ?>">
          <?php if ($srv['image']): ?><img src="<?php echo e(asset_url($srv['image'])); ?>" alt="<?php echo e(($srv['image_alt'] ?? '') ?: $srv['title']); ?>" loading="lazy" class="w-full h-full object-cover"><?php endif; ?>
        </div>
        <div class="lg:col-span-7 p-6 sm:p-8 flex flex-col justify-center <?php echo $is_odd ? 'lg:order-1' : ''; ?>">
          <div class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-amber-600 mb-2">
            <i data-lucide="<?php echo e($srv['icon']); ?>" class="w-4 h-4"></i>
            <span><?php echo e($srv['tab_label']); ?></span>
          </div>
          <h2 class="text-2xl font-extrabold text-slate-900 mb-3"><?php echo e($srv['title']); ?></h2>
          <p class="text-sm text-slate-600 leading-relaxed mb-5"><?php echo e($srv['description']); ?></p>
          <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 mb-6 text-sm text-slate-700">
            <?php foreach ($srv['highlights'] as $hl): ?>
              <li class="flex items-center gap-2">
                <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                <span><?php echo e($hl); ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
          <div class="service-list-actions flex flex-wrap gap-3">
            <a href="<?php echo e(page_url($srv['url'])); ?>" class="inline-flex items-center gap-2 btn-accent px-5 py-2.5 rounded-xl text-sm font-bold">
              <?php echo e($srv['cta'] ?: 'View Service & Book'); ?> <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </a>
            <a href="<?php echo e(page_url('fleet.php')); ?>" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-sm font-semibold text-slate-700">
              Compare Vehicles
            </a>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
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
