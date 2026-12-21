<?php
require_once __DIR__ . '/config/site.php';
$page_title = 'Cancellation & Refund Policy — ' . $site['business_name'];
include __DIR__ . '/includes/header.php';
?>

<section class="page-hero text-white py-12">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
    <h1 class="text-3xl font-extrabold">Cancellation &amp; Refund Policy</h1>
    <p class="text-xs sm:text-sm text-slate-300 mt-2">Template placeholder policy for Phase 1 frontend demonstration.</p>
  </div>
</section>

<section class="py-10 lg:py-14">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-10 space-y-6 text-sm text-slate-700 leading-relaxed">
      <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-medium">
        Note: Cancellation windows and refund fees are configurable per business. Update this document with your official policy prior to launch.
      </div>
      <div>
        <h2 class="text-lg font-bold text-slate-900 mb-2">1. Cancellation Requests</h2>
        <p>In a live deployment, customers may request cancellations or schedule changes prior to the scheduled pickup window through customer support or booking management tools.</p>
      </div>
      <div>
        <h2 class="text-lg font-bold text-slate-900 mb-2">2. Refund Eligibility</h2>
        <p>No payments are collected in this Phase 1 frontend build. In production, eligible refunds for advance payments are processed according to the operator's cancellation timelines.</p>
      </div>
      <div>
        <h2 class="text-lg font-bold text-slate-900 mb-2">3. Rescheduling</h2>
        <p>Changes to pickup time, date, or vehicle category are subject to vehicle availability and any applicable fare difference.</p>
      </div>
      <div>
        <h2 class="text-lg font-bold text-slate-900 mb-2">4. Contact Support</h2>
        <p>To discuss a booking change in production, reach support at <a href="tel:<?php echo e($site['phone_raw']); ?>" class="text-amber-700 underline"><?php echo e($site['phone_display']); ?></a>.</p>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
