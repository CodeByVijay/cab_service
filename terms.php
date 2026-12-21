<?php
require_once __DIR__ . '/config/site.php';
$page_title = 'Terms & Conditions — ' . $site['business_name'];
include __DIR__ . '/includes/header.php';
?>

<section class="page-hero text-white py-12">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
    <h1 class="text-3xl font-extrabold">Terms &amp; Conditions</h1>
    <p class="text-xs sm:text-sm text-slate-300 mt-2">Template placeholder terms for Phase 1 frontend demonstration.</p>
  </div>
</section>

<section class="py-10 lg:py-14">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-10 space-y-6 text-sm text-slate-700 leading-relaxed">
      <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-medium">
        Note: This is a neutral demonstration template. Replace with your business's reviewed Terms &amp; Conditions before going live.
      </div>
      <div>
        <h2 class="text-lg font-bold text-slate-900 mb-2">1. Demonstration Scope</h2>
        <p>All fares, vehicle availability displays, booking references, and tracking timelines presented on this website are illustrative frontend demonstrations only.</p>
      </div>
      <div>
        <h2 class="text-lg font-bold text-slate-900 mb-2">2. Fare Estimates &amp; Extra Charges</h2>
        <p>Actual fares depend on distance traveled, package hours, route selection, toll charges, parking fees, interstate taxes, and operator pricing rules confirmed at booking time.</p>
      </div>
      <div>
        <h2 class="text-lg font-bold text-slate-900 mb-2">3. Passenger Responsibilities</h2>
        <p>Passengers are expected to provide accurate pickup details, arrive on time for scheduled pickups, and choose a vehicle category suitable for their passenger count and luggage.</p>
      </div>
      <div>
        <h2 class="text-lg font-bold text-slate-900 mb-2">4. Support</h2>
        <p>For questions regarding booking terms, contact <?php echo e($site['phone_display']); ?> or <a href="mailto:<?php echo e($site['email']); ?>" class="text-amber-700 underline"><?php echo e($site['email']); ?></a>.</p>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
