<?php
require_once __DIR__ . '/config/site.php';
$page_title = 'Privacy Policy — ' . $site['business_name'];
include __DIR__ . '/includes/header.php';
?>

<section class="page-hero text-white py-12">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
    <h1 class="text-3xl font-extrabold">Privacy Policy</h1>
    <p class="text-xs sm:text-sm text-slate-300 mt-2">Template placeholder policy for Phase 1 frontend demonstration.</p>
  </div>
</section>

<section class="py-10 lg:py-14">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-10 space-y-6 text-sm text-slate-700 leading-relaxed">
      <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-medium">
        Note: This is a neutral demonstration template. Replace with your business's legally reviewed Privacy Policy prior to live launch.
      </div>
      <div>
        <h2 class="text-lg font-bold text-slate-900 mb-2">1. Information Collection</h2>
        <p>In a live deployment, <?php echo e($site['business_name']); ?> may collect customer name, phone number, email address, and pickup/drop location details solely to process cab booking requests and provide support. In this Phase 1 demonstration, no personal information is saved to any database.</p>
      </div>
      <div>
        <h2 class="text-lg font-bold text-slate-900 mb-2">2. Use of Information</h2>
        <p>Collected trip information is used strictly for confirming rides, coordinating pickup logistics, sharing booking status updates, and responding to customer inquiries.</p>
      </div>
      <div>
        <h2 class="text-lg font-bold text-slate-900 mb-2">3. Data Security &amp; Retention</h2>
        <p>When backend systems are connected in subsequent phases, appropriate technical safeguards and retention policies should be configured by the operating business.</p>
      </div>
      <div>
        <h2 class="text-lg font-bold text-slate-900 mb-2">4. Contact</h2>
        <p>For privacy questions, contact <a href="mailto:<?php echo e($site['email']); ?>" class="text-amber-700 underline"><?php echo e($site['email']); ?></a>.</p>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
