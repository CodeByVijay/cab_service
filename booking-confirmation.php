<?php
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/config/demo-data.php';

$demo_ref        = 'DEMO-VC-' . date('Y') . '-' . random_int(1000, 9999);
$service_key     = $_POST['service'] ?? 'one_way';
$selected_service = $services[$service_key] ?? $services['one_way'];
$vehicle_id      = $_POST['vehicle_id'] ?? 'sedan';
$vehicle         = $vehicles[$vehicle_id] ?? $vehicles['sedan'];

$customer_name   = trim($_POST['customer_name'] ?? 'Guest Traveller');
$customer_phone  = trim($_POST['customer_phone'] ?? $site['phone_display']);
$customer_email  = trim($_POST['customer_email'] ?? '');
$pickup_address  = trim($_POST['pickup_address'] ?? 'Sample Pickup Address');
$from            = trim($_POST['from'] ?? $site['default_city']);
$to              = trim($_POST['to'] ?? 'Pune');
$pickup_date     = $_POST['pickup_date'] ?? date('Y-m-d', strtotime('+1 day'));
$pickup_time     = $_POST['pickup_time'] ?? '09:00';
$trip_route      = $_POST['trip_route'] ?? $from . ($service_key === 'one_way' || $service_key === 'round_trip' ? ' → ' . $to : '');
$estimated_total = (float) ($_POST['estimated_total'] ?? $vehicle['starting_fare']);

$page_title = 'Demo Booking Confirmation — ' . $site['business_name'];
include __DIR__ . '/includes/header.php';
?>

<section class="py-12 lg:py-16">
  <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="confirmation-card bg-white rounded-3xl border border-slate-200 p-6 sm:p-10 text-center space-y-6">
      <!-- Animated SVG Checkmark -->
      <div class="w-20 h-20 mx-auto">
        <svg viewBox="0 0 52 52" class="w-20 h-20" aria-hidden="true">
          <circle class="confirm-circle" cx="26" cy="26" r="24" fill="none" stroke-width="3"/>
          <path class="confirm-check" fill="none" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" d="M14 27l7 7 16-16"/>
        </svg>
      </div>

      <div class="space-y-2">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold">
          <i data-lucide="info" class="w-3.5 h-3.5"></i> Demonstration Mode Only — Not Stored
        </span>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Demo Booking Request Generated</h1>
        <p class="text-sm text-slate-600 max-w-xl mx-auto">This preview confirms how your customer confirmation screen will appear. No actual booking has been submitted, stored, or assigned to a driver.</p>
      </div>

      <div class="p-4 rounded-2xl bg-slate-900 text-white inline-block">
        <div class="text-[11px] uppercase tracking-wider text-slate-400">Demo Reference Number</div>
        <div class="text-xl font-extrabold text-amber-400 tracking-wide mt-0.5"><?php echo e($demo_ref); ?></div>
      </div>

      <!-- Summary Grid -->
      <div class="text-left bg-slate-50 rounded-2xl border border-slate-200 p-5 sm:p-6 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
        <div>
          <div class="text-xs text-slate-500">Customer Name</div>
          <div class="font-bold text-slate-900"><?php echo e($customer_name); ?></div>
        </div>
        <div>
          <div class="text-xs text-slate-500">Mobile Number</div>
          <div class="font-bold text-slate-900"><?php echo e($customer_phone); ?></div>
        </div>
        <div>
          <div class="text-xs text-slate-500">Service</div>
          <div class="font-bold text-slate-900"><?php echo e($selected_service['title']); ?></div>
        </div>
        <div>
          <div class="text-xs text-slate-500">Selected Vehicle</div>
          <div class="font-bold text-slate-900"><?php echo e($vehicle['name']); ?></div>
        </div>
        <div>
          <div class="text-xs text-slate-500">Trip Route</div>
          <div class="font-bold text-slate-900"><?php echo e($trip_route); ?></div>
        </div>
        <div>
          <div class="text-xs text-slate-500">Pickup Schedule</div>
          <div class="font-bold text-slate-900"><?php echo e($pickup_date . ' at ' . $pickup_time); ?></div>
        </div>
        <div class="sm:col-span-2">
          <div class="text-xs text-slate-500">Pickup Address</div>
          <div class="font-medium text-slate-800"><?php echo e($pickup_address); ?></div>
        </div>
        <?php if ($customer_email !== ''): ?>
        <div class="sm:col-span-2">
          <div class="text-xs text-slate-500">Email</div>
          <div class="font-medium text-slate-800"><?php echo e($customer_email); ?></div>
        </div>
        <?php endif; ?>
        <div class="sm:col-span-2 pt-3 border-t border-slate-200 flex items-center justify-between">
          <span class="font-semibold text-slate-700">Estimated Fare (Demo)</span>
          <span class="text-xl font-extrabold text-slate-900"><?php echo e(format_price($estimated_total)); ?></span>
        </div>
      </div>

      <!-- Actions -->
      <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
        <a href="<?php echo e(page_url('track-booking.php?ref=' . urlencode($demo_ref))); ?>" class="inline-flex items-center gap-2 btn-accent px-6 py-3 rounded-xl text-sm font-bold">
          <i data-lucide="route" class="w-4 h-4"></i> Preview Tracking Page
        </a>
        <a href="<?php echo e(page_url('index.php')); ?>" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-sm font-semibold text-slate-800">
          Return to Homepage
        </a>
        <a href="tel:<?php echo e($site['phone_raw']); ?>" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-sm font-semibold text-white">
          <i data-lucide="phone" class="w-4 h-4 text-amber-400"></i> Support
        </a>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
