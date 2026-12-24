<?php
require_once __DIR__.'/../config/site.php';
$staticTitles = ['about.php'=>'About Us','terms.php'=>'Terms & Conditions','privacy-policy.php'=>'Privacy Policy',
    'cancellation-policy.php'=>'Cancellation & Refund Policy'];
$staticTitle = $staticTitles[$cms_page_code] ?? 'Information';
$page_title = $staticTitle.' — '.$site['business_name'];
$active_nav = $cms_page_code==='about.php' ? 'about' : '';
include __DIR__.'/header.php';
?>
<section class="page-hero text-white py-12">
  <div class="site-shell relative z-10">
    <nav class="text-xs text-slate-300 mb-3" aria-label="Breadcrumb">
      <a href="<?php echo e(page_url('index.php')); ?>">Home</a> · <?php echo e($pageContent['title'] ?? $staticTitle); ?>
    </nav>
    <h1 class="text-3xl sm:text-4xl font-extrabold"><?php echo e($pageContent['title'] ?? $staticTitle); ?></h1>
    <?php if (!empty($pageContent['description'])): ?><p><?php echo e($pageContent['description']); ?></p><?php endif; ?>
  </div>
</section>
<section class="py-10 lg:py-14">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 cms-rich">
      <?php if (!empty($pageContent['body'])):
        echo cms_rich_text($pageContent['body']);
      else: ?>
        <p>This information is currently unavailable. <a class="text-action" href="<?php echo e(page_url('contact.php')); ?>">Contact support</a>.</p>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php include __DIR__.'/footer.php'; ?>
