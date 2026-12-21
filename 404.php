<?php
http_response_code(404);
require_once __DIR__ . '/config/site.php';
$page_title = 'Page Not Found — ' . $site['business_name'];
include __DIR__ . '/includes/header.php';
?>

<section class="py-20 lg:py-28">
  <div class="max-w-xl mx-auto px-4 sm:px-6 text-center space-y-5">
    <div class="text-7xl sm:text-8xl font-extrabold text-amber-500/90 leading-none">404</div>
    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Looks Like a Wrong Turn</h1>
    <p class="text-sm sm:text-base text-slate-600">The page you are looking for could not be found or may have moved. Head back to the homepage to search and book your cab.</p>
    <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
      <a href="<?php echo e(page_url('index.php')); ?>" class="inline-flex items-center gap-2 btn-accent px-6 py-3 rounded-xl text-sm font-bold">
        <i data-lucide="home" class="w-4 h-4"></i> Back to Homepage
      </a>
      <a href="<?php echo e(page_url('contact.php')); ?>" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-sm font-semibold text-slate-800">
        Contact Support
      </a>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
