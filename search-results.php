<?php
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/config/demo-data.php';

$service_key = $_GET['service'] ?? 'one_way';
if (!isset($services[$service_key])) {
    $service_key = 'one_way';
}
$current_service = $services[$service_key];

$from             = trim($_GET['from'] ?? $site['default_city']);
$to               = trim($_GET['to'] ?? 'Pune');
$city             = trim($_GET['city'] ?? $site['default_city']);
$pickup_location  = trim($_GET['pickup_location'] ?? 'City Center');
$drop_location    = trim($_GET['drop_location'] ?? 'Railway Station');
$rental_pickup    = trim($_GET['rental_pickup'] ?? 'City Center');
$package_id       = $_GET['package'] ?? '8h_80km';
if (!isset($rental_packages[$package_id])) {
    $package_id = '8h_80km';
}
$airport_mode     = $_GET['airport_mode'] ?? 'pickup';
$airport_name     = trim($_GET['airport'] ?? ($sample_airports[0] ?? 'Airport'));
$airport_address  = trim($_GET['airport_address'] ?? 'City Center');
$pickup_date      = $_GET['pickup_date'] ?? date('Y-m-d', strtotime('+1 day'));
$pickup_time      = $_GET['pickup_time'] ?? '09:00';
$return_date      = $_GET['return_date'] ?? date('Y-m-d', strtotime('+3 days'));
$preset_category  = $_GET['category'] ?? 'all';

// Compute illustrative distance (match sample routes when available)
$est_distance_km = 150;
foreach ($popular_routes as $r) {
    if (strcasecmp($r['from'], $from) === 0 && strcasecmp($r['to'], $to) === 0) {
        $est_distance_km = $r['distance_km'];
        break;
    }
    if (strcasecmp($r['from'], $to) === 0 && strcasecmp($r['to'], $from) === 0) {
        $est_distance_km = $r['distance_km'];
        break;
    }
}

// Compute round-trip days
$trip_days = 1;
if ($service_key === 'round_trip') {
    $d1 = strtotime($pickup_date) ?: time();
    $d2 = strtotime($return_date) ?: ($d1 + 86400);
    $trip_days = max(1, (int) round(($d2 - $d1) / 86400) + 1);
}

switch ($service_key) {
    case 'one_way':
        $trip_summary_title = $from . ' → ' . $to;
        break;
    case 'round_trip':
        $trip_summary_title = $from . ' ↔ ' . $to . ' (' . $trip_days . ' Days)';
        break;
    case 'local_cab':
        $trip_summary_title = $city . ' · ' . $pickup_location . ' → ' . $drop_location;
        break;
    case 'hourly_rental':
        $trip_summary_title = $city . ' · ' . $rental_packages[$package_id]['label'];
        break;
    case 'airport':
        $trip_summary_title = ($airport_mode === 'pickup' ? 'Airport Pickup' : 'Airport Drop') . ' · ' . $airport_name;
        break;
    default:
        $trip_summary_title = $from . ' → ' . $to;
        break;
}

$trip_query = [
    'service'         => $service_key,
    'from'            => $from,
    'to'              => $to,
    'city'            => $city,
    'pickup_location' => $pickup_location,
    'drop_location'   => $drop_location,
    'rental_pickup'   => $rental_pickup,
    'package'         => $package_id,
    'airport_mode'    => $airport_mode,
    'airport'         => $airport_name,
    'airport_address' => $airport_address,
    'pickup_date'     => $pickup_date,
    'pickup_time'     => $pickup_time,
    'return_date'     => $return_date,
];
$edit_query = array_intersect_key($trip_query, $_GET);
$edit_query['service'] = $service_key;
$visible_count = $preset_category === 'all' ? count($vehicles) : (isset($vehicles[$preset_category]) ? 1 : 0);

$page_title = 'Cab Search Results — ' . $site['business_name'];
include __DIR__ . '/includes/header.php';
?>

<!-- Trip Summary Bar -->
<section class="page-hero text-white py-8">
  <div class="site-shell relative z-10">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div>
        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-300 mb-1">
          <i data-lucide="<?php echo e($current_service['icon']); ?>" class="w-3.5 h-3.5"></i>
          <?php echo e($current_service['title']); ?> · Demo Results
        </span>
        <h1 class="text-2xl sm:text-3xl font-extrabold"><?php echo e($trip_summary_title); ?></h1>
        <p class="text-xs sm:text-sm text-slate-300 mt-1">
          Pickup: <?php echo e($pickup_date); ?> at <?php echo e($pickup_time); ?>
          <?php if ($service_key === 'round_trip'): ?> · Return: <?php echo e($return_date); ?><?php endif; ?>
        </p>
      </div>
      <a href="<?php echo e(page_url('index.php?' . http_build_query($edit_query) . '#booking-widget')); ?>"
         class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-xs sm:text-sm font-semibold text-white shrink-0">
        <i data-lucide="pencil" class="w-4 h-4"></i> Modify Search
      </a>
    </div>
  </div>
</section>

<section class="py-8 lg:py-12">
  <div class="site-shell conversion-shell">
    <!-- Filter & Sort Bar -->
    <div class="results-filters bg-white rounded-2xl border border-slate-200 p-4 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xs">
      <div class="text-sm font-semibold text-slate-800" aria-live="polite">
        Showing <span id="results-count-num" class="text-amber-700 font-bold"><?php echo $visible_count; ?></span> sample cab options
      </div>
      <div class="results-filter-fields grid grid-cols-1 sm:grid-cols-3 gap-2.5 w-full sm:w-auto">
        <select id="filter-category" class="form-input h-10 text-xs" aria-label="Filter by vehicle category">
          <option value="all" <?php echo $preset_category === 'all' ? 'selected' : ''; ?>>All Categories</option>
          <?php foreach ($vehicles as $v): ?>
            <option value="<?php echo e($v['id']); ?>" <?php echo $preset_category === $v['id'] ? 'selected' : ''; ?>><?php echo e($v['name']); ?></option>
          <?php endforeach; ?>
        </select>
        <select id="filter-seats" class="form-input h-10 text-xs" aria-label="Filter by minimum seats">
          <option value="0">Any Seating</option>
          <option value="4">4+ Seats</option>
          <option value="6">6+ Seats</option>
          <option value="7">7+ Seats</option>
          <option value="12">12+ Seats</option>
        </select>
        <select id="sort-results" class="form-input h-10 text-xs" aria-label="Sort results">
          <option value="price_asc">Price: Low to High</option>
          <option value="price_desc">Price: High to Low</option>
          <option value="seats_desc">Seats: Largest First</option>
        </select>
      </div>
    </div>

    <!-- Results List -->
    <div id="search-results-list" class="space-y-4">
      <?php
      $sorted_results = [];
      foreach ($vehicles as $v) {
          switch ($service_key) {
              case 'one_way':
                  $fare = max($v['starting_fare'], $est_distance_km * $v['per_km_rate']);
                  break;
              case 'round_trip':
                  $fare = ($est_distance_km * 2 * $v['per_km_rate']) + ($trip_days * $v['driver_allowance']);
                  break;
              case 'local_cab':
                  $fare = $v['base_local_fare'];
                  break;
              case 'hourly_rental':
                  $fare = $v['hourly_rates'][$package_id];
                  break;
              case 'airport':
                  $fare = $v['airport_fare'];
                  break;
              default:
                  $fare = $v['starting_fare'];
                  break;
          }
          $sorted_results[] = ['vehicle' => $v, 'fare' => $fare];
      }
      usort($sorted_results, function ($a, $b) {
          return $a['fare'] <=> $b['fare'];
      });

      foreach ($sorted_results as $item):
        $v    = $item['vehicle'];
        $fare = $item['fare'];
        $booking_query = http_build_query($trip_query + [
            'vehicle' => $v['id'],
            'fare'    => $fare,
        ]);
        $hidden_initial = ($preset_category !== 'all' && $preset_category !== $v['id']) ? 'hidden' : '';
      ?>
        <article class="result-card <?php echo $hidden_initial; ?> bg-white rounded-2xl border border-slate-200 hover:border-amber-300 shadow-xs hover:shadow-md transition-all p-4 sm:p-5 grid grid-cols-1 md:grid-cols-12 gap-5 items-center"
                 data-category="<?php echo e($v['id']); ?>"
                 data-seats="<?php echo e((string) $v['passengers']); ?>"
                 data-price="<?php echo e((string) $fare); ?>">
          <!-- Image -->
          <div class="result-photo md:col-span-3 rounded-xl">
            <img src="<?php echo e(asset_url($v['image'])); ?>" alt="<?php echo e($v['name']); ?>" loading="lazy" decoding="async">
          </div>

          <!-- Details -->
          <div class="md:col-span-6 space-y-2.5">
            <div class="flex flex-wrap items-center gap-2">
              <h2 class="text-lg font-extrabold text-slate-900"><?php echo e($v['name']); ?></h2>
              <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-[11px] font-semibold"><?php echo !empty($v['ac']) ? 'AC' : 'Non-AC'; ?></span>
              <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[11px] font-medium"><?php echo e($v['fuel_type']); ?></span>
            </div>
            <p class="text-xs text-slate-500"><?php echo e($v['models']); ?></p>
            <div class="flex flex-wrap items-center gap-4 text-xs text-slate-700">
              <span class="inline-flex items-center gap-1"><i data-lucide="users" class="w-3.5 h-3.5 text-amber-600"></i> <?php echo e((string) $v['passengers']); ?> Passengers</span>
              <span class="inline-flex items-center gap-1"><i data-lucide="briefcase" class="w-3.5 h-3.5 text-amber-600"></i> <?php echo e((string) $v['luggage']); ?> Bags</span>
            </div>
            <div class="flex flex-wrap gap-x-4 gap-y-1 pt-1 text-[11px] text-slate-500">
              <span class="text-emerald-700 font-medium">✓ <?php echo e(implode(' · ', array_slice($v['inclusions'], 0, 2))); ?></span>
              <span>Excl: Tolls &amp; parking</span>
            </div>
          </div>

          <!-- Fare & CTA -->
          <div class="result-cta md:col-span-3 md:text-right border-t md:border-t-0 md:border-l border-slate-100 pt-4 md:pt-0 md:pl-5 flex md:flex-col items-center md:items-end justify-between gap-2">
            <div>
              <div class="text-[11px] text-slate-500">Illustrative Estimate</div>
              <div class="text-2xl font-extrabold text-slate-900"><?php echo e(format_price($fare)); ?></div>
            </div>
            <a href="<?php echo e(page_url('booking.php?' . $booking_query)); ?>" class="inline-flex items-center justify-center gap-1.5 btn-accent px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold whitespace-nowrap">
              Select Cab <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <!-- Empty Filter State -->
    <div id="results-empty-state" class="<?php echo $visible_count > 0 ? 'hidden ' : ''; ?>bg-white rounded-2xl border border-slate-200 p-10 text-center space-y-3">
      <div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center mx-auto text-slate-500">
        <i data-lucide="search-x" class="w-6 h-6"></i>
      </div>
      <h3 class="text-lg font-bold text-slate-900">No vehicles match your filters</h3>
      <p class="text-sm text-slate-600 max-w-md mx-auto">Reset your filters to view all cab categories or contact support to request a custom quote.</p>
      <div class="flex justify-center gap-3 pt-2">
        <button type="button" id="reset-filters-btn" class="px-4 py-2 rounded-xl btn-primary text-xs font-semibold cursor-pointer">Reset Filters</button>
        <a href="<?php echo e(page_url('contact.php')); ?>" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50">Request a Quote</a>
      </div>
    </div>

    <!-- Custom Quote Banner -->
    <div class="mt-8 bg-slate-900 text-white rounded-2xl p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h3 class="text-base font-bold">Need a custom itinerary or multiple vehicles?</h3>
        <p class="text-xs text-slate-300 mt-1">Reach out directly for corporate bookings, weddings, or bespoke routes.</p>
      </div>
      <a href="<?php echo e(page_url('contact.php')); ?>" class="inline-flex items-center justify-center gap-2 btn-accent px-5 py-2.5 rounded-xl text-xs font-bold shrink-0">
        Request a Quote <i data-lucide="message-square" class="w-4 h-4"></i>
      </a>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
