<?php
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/config/demo-data.php';

$service_key  = $_GET['service'] ?? 'one_way';
$current_srv  = $services[$service_key] ?? $services['one_way'];
$vehicle_id   = $_GET['vehicle'] ?? 'sedan';
$vehicle      = $vehicles[$vehicle_id] ?? $vehicles['sedan'];

$from         = trim($_GET['from'] ?? $site['default_city']);
$to           = trim($_GET['to'] ?? 'Pune');
$city         = trim($_GET['city'] ?? $site['default_city']);
$pickup_date  = $_GET['pickup_date'] ?? date('Y-m-d', strtotime('+1 day'));
$pickup_time  = $_GET['pickup_time'] ?? '09:00';
$return_date  = $_GET['return_date'] ?? '';
$fare         = (float) ($_GET['fare'] ?? $vehicle['starting_fare']);
if ($fare <= 0) {
    $fare = (float) $vehicle['starting_fare'];
}
$driver_allowance = (float) $vehicle['driver_allowance'];
$estimated_total  = $fare + $driver_allowance;

$trip_route = $from . ' → ' . $to;
if ($service_key === 'local_cab') {
    $trip_route = $city . ' · ' . ($_GET['pickup_location'] ?? 'City Center') . ' → ' . ($_GET['drop_location'] ?? 'Railway Station');
} elseif ($service_key === 'hourly_rental') {
    $package_id = $_GET['package'] ?? '8h_80km';
    $package = $rental_packages[$package_id] ?? $rental_packages['8h_80km'];
    $trip_route = $city . ' · ' . $package['label'];
    if (!empty($_GET['rental_pickup'])) $trip_route .= ' · ' . $_GET['rental_pickup'];
} elseif ($service_key === 'airport') {
    $airport = $_GET['airport'] ?? ($sample_airports[0] ?? 'Airport');
    $address = $_GET['airport_address'] ?? 'City Center';
    $trip_route = ($_GET['airport_mode'] ?? 'pickup') === 'drop' ? $address . ' → ' . $airport : $airport . ' → ' . $address;
}

$page_title = 'Booking Details — ' . $site['business_name'];
include __DIR__ . '/includes/header.php';
?>

<section class="page-hero text-white py-8">
  <div class="site-shell relative z-10">
    <h1 class="text-2xl sm:text-3xl font-extrabold">Complete Your Booking Details</h1>
    <p class="text-xs sm:text-sm text-slate-300 mt-1">Demonstration checkout — no registration required and no real booking is stored.</p>
  </div>
</section>

<section class="py-8 lg:py-12">
  <div class="site-shell conversion-shell">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
      <!-- Customer Form -->
      <div class="lg:col-span-7">
        <div class="mobile-fare-preview">
          <div><span>Estimated total</span><strong><?php echo e(format_price($estimated_total)); ?></strong></div>
          <a class="text-action" href="#checkout-fare-details">Fare breakdown</a>
        </div>
        <form id="checkout-booking-form" action="<?php echo e(page_url('booking-confirmation.php')); ?>" method="POST" novalidate class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 sm:p-7 space-y-5">
          <input type="hidden" name="service" value="<?php echo e($current_srv['key']); ?>">
          <input type="hidden" name="vehicle_id" value="<?php echo e($vehicle['id']); ?>">
          <input type="hidden" name="from" value="<?php echo e($from); ?>">
          <input type="hidden" name="to" value="<?php echo e($to); ?>">
          <input type="hidden" name="city" value="<?php echo e($city); ?>">
          <input type="hidden" name="trip_route" value="<?php echo e($trip_route); ?>">
          <input type="hidden" name="pickup_date" value="<?php echo e($pickup_date); ?>">
          <input type="hidden" name="pickup_time" value="<?php echo e($pickup_time); ?>">
          <input type="hidden" name="return_date" value="<?php echo e($return_date); ?>">
          <input type="hidden" name="estimated_total" value="<?php echo e((string) $estimated_total); ?>">

          <div class="flex flex-wrap gap-2 items-center justify-between border-b border-slate-100 pb-4">
            <h2 class="text-lg font-bold text-slate-900">Traveller Information</h2>
            <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 text-[11px] font-semibold">Demo Mode</span>
          </div>

          <div id="checkout-error-banner" class="hidden p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium" role="alert"></div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="cb-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Full Name <span class="text-rose-500">*</span></label>
              <input type="text" id="cb-name" name="customer_name" autocomplete="name" required placeholder="Enter your name" class="form-input">
            </div>
            <div>
              <label for="cb-phone" class="block text-xs font-semibold text-slate-700 mb-1.5">Mobile Number <span class="text-rose-500">*</span></label>
              <input type="tel" id="cb-phone" name="customer_phone" autocomplete="tel" required placeholder="<?php echo e($site['phone_display']); ?>" class="form-input">
            </div>
          </div>

          <div>
            <label for="cb-email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email Address <span class="text-slate-400 font-normal">(Optional)</span></label>
            <input type="email" id="cb-email" name="customer_email" autocomplete="email" placeholder="you@example.com" class="form-input">
          </div>

          <div>
            <label for="cb-address" class="block text-xs font-semibold text-slate-700 mb-1.5">Detailed Pickup Address <span class="text-rose-500">*</span></label>
            <textarea id="cb-address" name="pickup_address" rows="3" required placeholder="Building, street, landmark, area" class="form-input"></textarea>
          </div>

          <div>
            <label for="cb-notes" class="block text-xs font-semibold text-slate-700 mb-1.5">Special Instructions <span class="text-slate-400 font-normal">(Optional)</span></label>
            <textarea id="cb-notes" name="special_notes" rows="2" placeholder="Flight number, extra luggage note, or pickup preference" class="form-input"></textarea>
          </div>

          <label class="flex items-start gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 cursor-pointer leading-relaxed">
            <input type="checkbox" name="accept_terms" value="1" class="mt-0.5 w-5 h-5 shrink-0 rounded border-slate-300 text-amber-600 focus:ring-amber-500">
            <span>I understand this is a <strong>Phase 1 frontend demonstration</strong> and agree to the <a href="<?php echo e(page_url('terms.php')); ?>" class="text-amber-700 underline" target="_blank">Terms</a> and <a href="<?php echo e(page_url('cancellation-policy.php')); ?>" class="text-amber-700 underline" target="_blank">Cancellation Policy</a>.</span>
          </label>

          <button type="submit" class="w-full inline-flex items-center justify-center gap-2 btn-accent px-6 py-4 rounded-xl text-sm font-bold shadow-md cursor-pointer">
            <span>Submit Demo Booking Request</span>
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
          </button>
        </form>
      </div>

      <!-- Fare Summary -->
      <aside id="checkout-fare-details" class="checkout-summary lg:col-span-5 lg:sticky lg:top-24 space-y-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
          <div class="p-5 bg-slate-900 text-white">
            <div class="text-xs text-amber-300 font-semibold uppercase tracking-wider mb-1"><?php echo e($current_srv['title']); ?></div>
            <h2 class="text-lg font-extrabold"><?php echo e($vehicle['name']); ?></h2>
            <p class="text-xs text-slate-300"><?php echo e($vehicle['models']); ?></p>
          </div>

          <div class="p-5 space-y-4">
            <div class="flex items-center gap-3">
              <img src="<?php echo e(asset_url($vehicle['image'])); ?>" alt="<?php echo e($vehicle['name']); ?>" class="w-24 h-16 rounded-lg object-cover bg-slate-100 shrink-0">
              <div class="text-xs text-slate-600 space-y-1">
                <div><strong>Trip:</strong> <?php echo e($trip_route); ?></div>
                <div><strong>Pickup:</strong> <?php echo e($pickup_date . ' · ' . $pickup_time); ?></div>
                <?php if ($service_key === 'round_trip' && $return_date): ?>
                  <div><strong>Return:</strong> <?php echo e($return_date); ?></div>
                <?php endif; ?>
              </div>
            </div>

            <div class="border-t border-slate-100 pt-4 space-y-2.5 text-sm">
              <div class="flex justify-between">
                <span class="text-slate-600">Base Illustrative Fare</span>
                <span class="font-semibold text-slate-900"><?php echo e(format_price($fare)); ?></span>
              </div>
              <div class="flex justify-between">
                <span class="text-slate-600">Driver Allowance (Demo)</span>
                <span class="font-semibold text-slate-900"><?php echo e(format_price($driver_allowance)); ?></span>
              </div>
              <div class="flex justify-between pt-3 border-t border-slate-200 text-base font-extrabold text-slate-900">
                <span>Estimated Total</span>
                <span><?php echo e(format_price($estimated_total)); ?></span>
              </div>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 text-xs space-y-2">
              <div class="font-semibold text-slate-800">Fare Notes</div>
              <p class="text-emerald-700">✓ Inclusions: <?php echo e(implode(', ', $vehicle['inclusions'])); ?></p>
              <p class="text-slate-600">• Exclusions: <?php echo e(implode(', ', $vehicle['exclusions'])); ?></p>
            </div>
          </div>
        </div>
      </aside>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
