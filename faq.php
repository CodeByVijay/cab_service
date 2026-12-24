<?php
require_once __DIR__ . '/config/site.php';
$page_title       = 'Frequently Asked Questions — ' . $site['business_name'];
$page_description = 'Find answers about cab booking, fare calculation, driver charges, tolls, luggage capacity, and cancellations.';
$active_nav       = 'faq';
include __DIR__ . '/includes/header.php';
?>

<section class="page-hero text-white py-12 lg:py-16">
  <div class="site-shell relative z-10">
    <nav class="text-xs text-slate-300 mb-3 flex items-center gap-1.5" aria-label="Breadcrumb">
      <a href="<?php echo e(page_url('index.php')); ?>" class="hover:text-amber-400">Home</a>
      <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
      <span class="text-white">FAQ</span>
    </nav>
    <h1 class="text-3xl sm:text-4xl font-extrabold"><?php echo e(($pageContent['title'] ?? '') ?: 'Frequently Asked Questions'); ?></h1>
    <p class="text-sm sm:text-base text-slate-300 mt-2 max-w-2xl"><?php echo e(($pageContent['description'] ?? '') ?: 'Helpful answers about booking flows, fare breakdowns, luggage limits, and policies.'); ?></p>
  </div>
</section>
<?php if (!empty($pageContent['body'])): ?><section class="site-shell py-10 cms-rich"><?php echo cms_rich_text($pageContent['body']); ?></section><?php endif; ?>


<section class="py-10 lg:py-14">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
    <?php $faq_items = $faqs; include __DIR__ . '/includes/faq-list.php'; ?>

    <div class="bg-slate-900 text-white rounded-2xl p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h2 class="text-lg font-bold">Still have a question?</h2>
        <p class="text-xs text-slate-300 mt-1">Contact customer support directly for assistance with your trip.</p>
      </div>
      <a href="<?php echo e(page_url('contact.php')); ?>" class="inline-flex items-center justify-center gap-2 btn-accent px-5 py-2.5 rounded-xl text-sm font-bold shrink-0">
        Contact Support <i data-lucide="arrow-right" class="w-4 h-4"></i>
      </a>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
