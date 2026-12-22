<?php
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/config/demo-data.php';

$ref_input   = trim($_GET['ref'] ?? '');
$phone_input = trim($_GET['phone'] ?? '');
$show_result = ($ref_input !== '');

$page_title       = 'Track Booking — ' . $site['business_name'];
$page_description = 'Preview your cab booking status timeline using a demonstration booking reference.';
$active_nav       = 'track';
include __DIR__ . '/includes/header.php';
?>

<section class="page-hero text-white py-12 lg:py-16">
  <div class="site-shell relative z-10">
    <nav class="text-xs text-slate-300 mb-3 flex items-center gap-1.5" aria-label="Breadcrumb">
      <a href="<?php echo e(page_url('index.php')); ?>" class="hover:text-amber-400">Home</a>
      <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
      <span class="text-white">Track Booking</span>
    </nav>
    <h1 class="text-3xl sm:text-4xl font-extrabold">Track Your Booking</h1>
    <p class="text-sm sm:text-base text-slate-300 mt-2 max-w-2xl">Enter a reference number to preview the booking status timeline. Operates in frontend demonstration mode only.</p>
  </div>
</section>

<section class="py-10 lg:py-14">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
    <form id="track-booking-form" action="<?php echo e(page_url('track-booking.php')); ?>" method="GET" class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-4">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label for="tr-ref" class="block text-xs font-semibold text-slate-700 mb-1.5">Booking Reference</label>
          <input type="text" id="tr-ref" name="ref" autocomplete="off" value="<?php echo e($ref_input ?: $demo_tracking_sample['reference']); ?>" placeholder="e.g. DEMO-VC-2026-1042" required class="form-input">
        </div>
        <div>
          <label for="tr-phone" class="block text-xs font-semibold text-slate-700 mb-1.5">Mobile Number</label>
          <input type="tel" id="tr-phone" name="phone" autocomplete="tel" value="<?php echo e($phone_input); ?>" placeholder="+91 98000 00000" class="form-input">
        </div>
      </div>
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <p class="text-xs text-slate-500">Try sample reference: <strong class="text-slate-800"><?php echo e($demo_tracking_sample['reference']); ?></strong></p>
        <button type="submit" class="inline-flex items-center justify-center gap-2 btn-accent px-6 py-3 rounded-xl text-sm font-bold cursor-pointer">
          <i data-lucide="search" class="w-4 h-4"></i> Check Demo Status
        </button>
      </div>
    </form>

    <?php if ($show_result): ?>
      <div class="tracking-result bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
          <div>
            <div class="text-xs text-slate-500">Demo Reference</div>
            <div class="text-xl font-extrabold text-slate-900"><?php echo e($ref_input); ?></div>
          </div>
          <span class="px-3 py-1.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold">
            <?php echo e($demo_tracking_sample['status']); ?>
          </span>
        </div>

        <!-- Status Timeline -->
        <?php
        $timeline = [
            ['step' => 1, 'label' => 'Request Received', 'desc' => 'Booking details previewed in demo mode.'],
            ['step' => 2, 'label' => 'Dispatch Review', 'desc' => 'In production, operations reviews availability here.'],
            ['step' => 3, 'label' => 'Vehicle & Driver Assigned', 'desc' => 'Assigned driver contact & cab number appear here.'],
            ['step' => 4, 'label' => 'Trip Completed', 'desc' => 'Journey completed and final receipt generated.'],
        ];
        ?>
        <div class="tracking-timeline grid grid-cols-1 sm:grid-cols-4 gap-4">
          <?php foreach ($timeline as $t): $done = $t['step'] <= $demo_tracking_sample['step']; ?>
            <div class="p-4 rounded-xl border <?php echo $done ? 'bg-emerald-50/70 border-emerald-200' : 'bg-slate-50 border-slate-200'; ?>">
              <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold mb-2 <?php echo $done ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600'; ?>">
                <?php echo e((string) $t['step']); ?>
              </div>
              <div class="text-sm font-bold text-slate-900"><?php echo e($t['label']); ?></div>
              <p class="text-[11px] text-slate-600 mt-1"><?php echo e($t['desc']); ?></p>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Demo Trip Info -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-slate-50 rounded-xl border border-slate-200 p-5 text-sm">
          <div><span class="text-slate-500 text-xs block">Service</span><strong><?php echo e($demo_tracking_sample['service']); ?></strong></div>
          <div><span class="text-slate-500 text-xs block">Route</span><strong><?php echo e($demo_tracking_sample['from'] . ' → ' . $demo_tracking_sample['to']); ?></strong></div>
          <div><span class="text-slate-500 text-xs block">Schedule</span><strong><?php echo e($demo_tracking_sample['date'] . ' · ' . $demo_tracking_sample['time']); ?></strong></div>
          <div><span class="text-slate-500 text-xs block">Illustrative Vehicle</span><strong><?php echo e($demo_tracking_sample['vehicle']); ?></strong></div>
          <div><span class="text-slate-500 text-xs block">Driver Details</span><strong>Pending Assignment (Placeholder)</strong></div>
          <div><span class="text-slate-500 text-xs block">Estimated Fare</span><strong><?php echo e(format_price($demo_tracking_sample['fare'])); ?> (Demo)</strong></div>
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-2">
          <a href="tel:<?php echo e($site['phone_raw']); ?>" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl btn-primary text-xs font-semibold">
            <i data-lucide="phone" class="w-4 h-4 text-amber-400"></i> Call Support
          </a>
          <a href="<?php echo e(whatsapp_url('Hello, I need help regarding reference ' . $ref_input)); ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#25D366] hover:bg-[#1FB858] text-white text-xs font-bold">
            <img src="<?php echo e(asset_url('assets/images/icons/whatsapp.svg')); ?>" alt="WhatsApp" class="w-4 h-4 shrink-0"> WhatsApp Support
          </a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
