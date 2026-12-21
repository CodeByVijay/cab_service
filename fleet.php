<?php
require_once __DIR__ . '/config/site.php';
$page_title       = 'Our Fleet — ' . $site['business_name'];
$page_description = 'Compare hatchbacks, sedans, SUVs, premium SUVs, luxury cabs, and Tempo Travellers with seating and luggage details.';
$active_nav       = 'fleet';
include __DIR__ . '/includes/header.php';
?>

<section class="page-hero text-white py-12 lg:py-16">
  <div class="site-shell relative z-10">
    <nav class="text-xs text-slate-300 mb-3 flex items-center gap-1.5" aria-label="Breadcrumb">
      <a href="<?php echo e(page_url('index.php')); ?>" class="hover:text-amber-400">Home</a>
      <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
      <span class="text-white">Our Fleet</span>
    </nav>
    <h1 class="text-3xl sm:text-4xl font-extrabold">Explore Our Fleet</h1>
    <p class="text-sm sm:text-base text-slate-300 mt-2 max-w-2xl">Compare passenger capacity, luggage room, AC comfort, and illustrative starting fares across all vehicle categories.</p>
  </div>
</section>

<section class="py-10 lg:py-14">
  <div class="site-shell">
    <!-- Filter Pills -->
    <div class="flex flex-wrap items-center gap-2 mb-8">
      <button type="button" data-filter="all" aria-pressed="true" class="fleet-filter-btn px-4 py-2 rounded-full text-xs font-semibold border bg-slate-900 text-white border-slate-900 transition-colors cursor-pointer">All Vehicles (<?php echo count($vehicles); ?>)</button>
      <button type="button" data-filter="compact" aria-pressed="false" class="fleet-filter-btn px-4 py-2 rounded-full text-xs font-semibold border bg-white text-slate-700 border-slate-200 hover:bg-slate-50 transition-colors cursor-pointer">Hatchback &amp; Sedan</button>
      <button type="button" data-filter="suv" aria-pressed="false" class="fleet-filter-btn px-4 py-2 rounded-full text-xs font-semibold border bg-white text-slate-700 border-slate-200 hover:bg-slate-50 transition-colors cursor-pointer">SUV &amp; Premium SUV</button>
      <button type="button" data-filter="luxury" aria-pressed="false" class="fleet-filter-btn px-4 py-2 rounded-full text-xs font-semibold border bg-white text-slate-700 border-slate-200 hover:bg-slate-50 transition-colors cursor-pointer">Luxury Cab</button>
      <button type="button" data-filter="group" aria-pressed="false" class="fleet-filter-btn px-4 py-2 rounded-full text-xs font-semibold border bg-white text-slate-700 border-slate-200 hover:bg-slate-50 transition-colors cursor-pointer">Group Travel (7+ Seats)</button>
    </div>

    <!-- Fleet Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-14">
      <?php foreach ($vehicles as $vehicle): ?>
        <div class="fleet-grid-item" data-id="<?php echo e($vehicle['id']); ?>" data-seats="<?php echo e((string) $vehicle['passengers']); ?>">
          <?php include __DIR__ . '/includes/vehicle-card.php'; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Quick Comparison Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
      <div class="p-5 sm:p-6 border-b border-slate-200">
        <h2 class="text-xl font-extrabold text-slate-900">Quick Fleet Comparison</h2>
        <p class="text-xs text-slate-500 mt-1">All fares shown are illustrative demonstration rates.<span class="mobile-copy"> Scroll the table to compare more details.</span></p>
      </div>
      <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Fleet comparison table">
        <table class="w-full text-left text-sm min-w-[640px]">
          <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
            <tr>
              <th class="px-5 py-3.5 font-semibold">Category</th>
              <th class="px-5 py-3.5 font-semibold">Example Models</th>
              <th class="px-5 py-3.5 font-semibold">Seats</th>
              <th class="px-5 py-3.5 font-semibold">Luggage</th>
              <th class="px-5 py-3.5 font-semibold">AC</th>
              <th class="px-5 py-3.5 font-semibold">From</th>
              <th class="px-5 py-3.5 font-semibold text-right">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php foreach ($vehicles as $v): ?>
              <tr class="hover:bg-slate-50/70">
                <td class="px-5 py-3.5 font-bold text-slate-900"><?php echo e($v['name']); ?></td>
                <td class="px-5 py-3.5 text-slate-600 text-xs"><?php echo e($v['models']); ?></td>
                <td class="px-5 py-3.5 text-slate-700"><?php echo e((string) $v['passengers']); ?></td>
                <td class="px-5 py-3.5 text-slate-700"><?php echo e((string) $v['luggage']); ?> bags</td>
                <td class="px-5 py-3.5 text-emerald-700 font-medium"><?php echo $v['ac'] ? 'Yes' : 'No'; ?></td>
                <td class="px-5 py-3.5 font-semibold text-slate-900"><?php echo e(format_price($v['starting_fare'])); ?></td>
                <td class="px-5 py-3.5 text-right">
                  <a href="<?php echo e(page_url('vehicle-details.php?id=' . urlencode($v['id']))); ?>" class="text-xs font-bold text-amber-700 hover:text-amber-800">Details &rarr;</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
