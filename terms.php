<?php
require_once __DIR__ . '/config/site.php';
$page_title = 'Terms & Conditions — ' . $site['business_name'];
include __DIR__ . '/includes/header.php';
?>

<section class="page-hero text-white py-12">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
    <h1 class="text-3xl font-extrabold">Terms &amp; Conditions</h1>
    <p class="text-xs sm:text-sm text-slate-300 mt-2">Booking requests and fare estimates.</p>
  </div>
</section>

<section class="py-10 lg:py-14">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-10 space-y-6 text-sm text-slate-700 leading-relaxed">
      <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-medium">
        This template requires the operator's review before a public launch.
      </div>
      <div>
        <h2 class="text-lg font-bold text-slate-900 mb-2">1. Booking Requests</h2>
        <p>Submitting a booking creates a request for review. The operator confirms requests separately. Use your booking reference and private tracking code to check the status.</p>
      </div>
      <div>
        <h2 class="text-lg font-bold text-slate-900 mb-2">2. Fare Estimates &amp; Extra Charges</h2>
        <p>Your booking estimate shows the selected fare, discounts, and any charges payable separately. Any trip charges that depend on actual usage are determined after the trip under the agreed pricing.</p>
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
