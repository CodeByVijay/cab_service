<?php
/**
 * Reusable Smart Cab Booking Form (Phase 1.1 Enhanced)
 * Supports dynamic modes: one_way, round_trip, local_cab, hourly_rental, airport
 */

$default_service      = $default_service ?? ($_GET['service'] ?? 'one_way');
if (!in_array($default_service, $site['enabled_services'], true)) {
    $default_service = $site['enabled_services'][0] ?? 'one_way';
}
$tomorrow             = date('Y-m-d', strtotime('+1 day'));
$three_days           = date('Y-m-d', strtotime('+3 days'));

$prefill_from         = $prefill_from ?? ($_GET['from'] ?? '');
$prefill_to           = $prefill_to ?? ($_GET['to'] ?? '');
$prefill_city         = $prefill_city ?? ($_GET['city'] ?? $site['default_city']);
$prefill_date         = $prefill_date ?? ($_GET['pickup_date'] ?? $tomorrow);
$prefill_time         = $prefill_time ?? ($_GET['pickup_time'] ?? '09:00');
$prefill_return_date  = $prefill_return_date ?? ($_GET['return_date'] ?? $three_days);
$prefill_package      = $prefill_package ?? ($_GET['package'] ?? '8h_80km');
$prefill_airport_mode = $prefill_airport_mode ?? ($_GET['airport_mode'] ?? 'pickup');
$prefill_airport      = $prefill_airport ?? ($_GET['airport'] ?? ($sample_airports[0] ?? ''));
$today_iso            = date('Y-m-d');
$cities_json           = e(json_encode(array_values($sample_cities), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP));
?>

<div id="booking-widget" class="booking-widget" data-active-service="<?php echo e($default_service); ?>">
  <div class="booking-heading">
    <div>
      <h2>Book Your Ride</h2>
      <p>Choose a service to check illustrative fares.</p>
      <div class="booking-steps-hint" aria-label="Booking steps">
        <span><span class="step-dot" aria-hidden="true"></span> Trip</span>
        <span class="step-sep" aria-hidden="true"></span>
        <span><span class="step-dot" aria-hidden="true"></span> Compare</span>
        <span class="step-sep" aria-hidden="true"></span>
        <span><span class="step-dot" aria-hidden="true"></span> Book</span>
      </div>
    </div>
    <span class="booking-heading-icon"><i data-lucide="route" aria-hidden="true"></i></span>
  </div>
  <div class="booking-tabs" role="tablist" aria-label="Booking service type">
    <span class="booking-tab-indicator" aria-hidden="true"></span>
    <?php foreach ($services as $srv): ?>
      <?php if (!in_array($srv['key'], $site['enabled_services'], true)) continue; ?>
      <?php $is_tab_active = ($default_service === $srv['key']); ?>
      <button type="button" id="booking-tab-<?php echo e($srv['key']); ?>" role="tab"
              data-service-tab="<?php echo e($srv['key']); ?>" aria-controls="booking-panel"
              aria-selected="<?php echo $is_tab_active ? 'true' : 'false'; ?>"
              tabindex="<?php echo $is_tab_active ? '0' : '-1'; ?>"
              class="booking-tab<?php echo $is_tab_active ? ' is-active' : ''; ?>">
        <i data-lucide="<?php echo e($srv['icon']); ?>" aria-hidden="true"></i>
        <span><?php echo e($srv['tab_label']); ?></span>
      </button>
    <?php endforeach; ?>
  </div>

  <div id="booking-panel" role="tabpanel" aria-labelledby="booking-tab-<?php echo e($default_service); ?>">
  <form id="cab-booking-form" action="<?php echo e(page_url('search-results.php')); ?>" method="GET" novalidate>
    <input type="hidden" name="service" id="booking-service-input" value="<?php echo e($default_service); ?>">

    <!-- Error summary banner -->
    <div id="booking-error-banner" class="hidden mb-3 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium flex items-start gap-2" role="alert">
      <i data-lucide="alert-circle" class="w-4 h-4 mt-0.5 shrink-0"></i>
      <span id="booking-error-text">Please check the highlighted fields and try again.</span>
    </div>

    <div class="booking-fields">
      <!-- Airport Mode Toggle -->
      <div class="booking-field<?php echo $default_service === 'airport' ? '' : ' hidden'; ?>" data-modes="airport">
        <div class="airport-switch">
          <label class="cursor-pointer">
            <input type="radio" name="airport_mode" value="pickup" class="sr-only peer" <?php echo $prefill_airport_mode === 'pickup' ? 'checked' : ''; ?>>
            <span class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-bold text-slate-600 peer-checked:bg-white peer-checked:text-slate-900 peer-checked:shadow-xs transition-all">
              <i data-lucide="plane-landing" class="w-4 h-4"></i> Pickup from Airport
            </span>
          </label>
          <label class="cursor-pointer">
            <input type="radio" name="airport_mode" value="drop" class="sr-only peer" <?php echo $prefill_airport_mode === 'drop' ? 'checked' : ''; ?>>
            <span class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-bold text-slate-600 peer-checked:bg-white peer-checked:text-slate-900 peer-checked:shadow-xs transition-all">
              <i data-lucide="plane-takeoff" class="w-4 h-4"></i> Drop to Airport
            </span>
          </label>
        </div>
      </div>

      <!-- Airport Selector -->
      <div class="booking-field<?php echo $default_service === 'airport' ? '' : ' hidden'; ?>" data-modes="airport">
        <label for="bf-airport" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1.5">Airport Terminal</label>
        <div class="relative">
          <i data-lucide="plane" class="w-4 h-4 text-amber-600 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
          <select id="bf-airport" name="airport" class="form-input pl-10">
            <?php foreach ($sample_airports as $ap): ?>
              <option value="<?php echo e($ap); ?>" <?php echo $prefill_airport === $ap ? 'selected' : ''; ?>><?php echo e($ap); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <!-- Service City (local_cab & hourly_rental) -->
      <div class="booking-field<?php echo in_array($default_service, ['local_cab', 'hourly_rental'], true) ? '' : ' hidden'; ?>" data-modes="local_cab hourly_rental">
        <label for="bf-city" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1.5">Service City</label>
        <div class="relative location-combobox">
          <i data-lucide="building-2" class="w-4 h-4 text-amber-600 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
          <input type="text" id="bf-city" name="city" value="<?php echo e($prefill_city); ?>" placeholder="Select or type city" class="form-input pl-10" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="bf-city-list" data-city-options="<?php echo $cities_json; ?>">
        </div>
      </div>

      <!-- Outstation From / To with Swap Button -->
      <div class="booking-field booking-cities<?php echo in_array($default_service, ['one_way', 'round_trip'], true) ? '' : ' hidden'; ?>" data-modes="one_way round_trip">
        <div>
          <label for="bf-from" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1.5">Pickup City</label>
          <div class="relative location-combobox">
            <i data-lucide="map-pin" class="w-4 h-4 text-emerald-600 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="text" id="bf-from" name="from" value="<?php echo e($prefill_from); ?>" placeholder="Enter pickup city" class="form-input pl-10" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="bf-from-list" data-city-options="<?php echo $cities_json; ?>">
          </div>
          <p class="field-error hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <button type="button" id="swap-cities-btn" class="swap-cities" title="Swap pickup and destination" aria-label="Swap pickup and destination cities">
          <i data-lucide="arrow-left-right" class="w-4 h-4"></i>
          <span>Swap cities</span>
        </button>

        <div>
          <label for="bf-to" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1.5">Destination City</label>
          <div class="relative location-combobox">
            <i data-lucide="navigation" class="w-4 h-4 text-amber-600 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="text" id="bf-to" name="to" value="<?php echo e($prefill_to); ?>" placeholder="Enter destination" class="form-input pl-10" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="bf-to-list" data-city-options="<?php echo $cities_json; ?>">
          </div>
          <p class="field-error hidden text-xs text-rose-600 mt-1"></p>
        </div>
      </div>

      <!-- Local Cab Pickup & Drop -->
      <div class="booking-field booking-pair<?php echo $default_service === 'local_cab' ? '' : ' hidden'; ?>" data-modes="local_cab">
        <div>
          <label for="bf-local-pickup" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1.5">Pickup Location</label>
          <div class="relative">
            <i data-lucide="map-pin" class="w-4 h-4 text-emerald-600 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="text" id="bf-local-pickup" name="pickup_location" value="<?php echo e($_GET['pickup_location'] ?? ''); ?>" placeholder="Area, landmark or street" class="form-input pl-10">
          </div>
          <p class="field-error hidden text-xs text-rose-600 mt-1"></p>
        </div>
        <div>
          <label for="bf-local-drop" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1.5">Drop Location</label>
          <div class="relative">
            <i data-lucide="flag" class="w-4 h-4 text-amber-600 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="text" id="bf-local-drop" name="drop_location" value="<?php echo e($_GET['drop_location'] ?? ''); ?>" placeholder="Area, office or station" class="form-input pl-10">
          </div>
          <p class="field-error hidden text-xs text-rose-600 mt-1"></p>
        </div>
      </div>

      <!-- Hourly Rental Pickup & Package -->
      <div class="booking-field booking-pair<?php echo $default_service === 'hourly_rental' ? '' : ' hidden'; ?>" data-modes="hourly_rental">
        <div>
          <label for="bf-rental-pickup" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1.5">Pickup Location</label>
          <div class="relative">
            <i data-lucide="map-pin" class="w-4 h-4 text-emerald-600 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="text" id="bf-rental-pickup" name="rental_pickup" value="<?php echo e($_GET['rental_pickup'] ?? ''); ?>" placeholder="Pickup area or landmark" class="form-input pl-10">
          </div>
          <p class="field-error hidden text-xs text-rose-600 mt-1"></p>
        </div>
        <div>
          <label for="bf-package" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1.5">Rental Package</label>
          <div class="relative">
            <i data-lucide="clock" class="w-4 h-4 text-amber-600 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <select id="bf-package" name="package" class="form-input pl-10">
              <?php foreach ($rental_packages as $pkg): ?>
                <option value="<?php echo e($pkg['id']); ?>" <?php echo $prefill_package === $pkg['id'] ? 'selected' : ''; ?>>
                  <?php echo e($pkg['label']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>

      <!-- Airport Address -->
      <div class="booking-field<?php echo $default_service === 'airport' ? '' : ' hidden'; ?>" data-modes="airport">
        <label for="bf-airport-address" id="bf-airport-address-label" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1.5"><?php echo $prefill_airport_mode === 'drop' ? 'Pickup Location (Home, Hotel, or Office)' : 'Drop Location (Home, Hotel, or Office)'; ?></label>
        <div class="relative">
          <i data-lucide="map-pin" class="w-4 h-4 text-emerald-600 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
          <input type="text" id="bf-airport-address" name="airport_address" value="<?php echo e($_GET['airport_address'] ?? ''); ?>" placeholder="Home, hotel or office address" class="form-input pl-10">
        </div>
        <p class="field-error hidden text-xs text-rose-600 mt-1"></p>
      </div>

      <!-- Dates & Times Row -->
      <div class="booking-pair booking-schedule">
        <div>
          <label for="bf-date" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1.5">Pickup Date</label>
          <input type="date" id="bf-date" name="pickup_date" min="<?php echo e($today_iso); ?>" value="<?php echo e($prefill_date); ?>" class="form-input">
          <p class="field-error hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div>
          <label for="bf-time" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1.5">Pickup Time</label>
          <input type="time" id="bf-time" name="pickup_time" value="<?php echo e($prefill_time); ?>" class="form-input">
          <p class="field-error hidden text-xs text-rose-600 mt-1"></p>
        </div>

        <div class="booking-field booking-return<?php echo $default_service === 'round_trip' ? '' : ' hidden'; ?>" data-modes="round_trip">
          <label for="bf-return-date" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1.5">Return Date</label>
          <input type="date" id="bf-return-date" name="return_date" min="<?php echo e($today_iso); ?>" value="<?php echo e($prefill_return_date); ?>" class="form-input">
          <p class="field-error hidden text-xs text-rose-600 mt-1"></p>
        </div>
      </div>

      <!-- Primary Submit Button -->
      <div class="pt-0.5">
        <button type="submit" id="booking-submit-btn" class="w-full h-12 inline-flex items-center justify-center gap-2 btn-accent px-6 rounded-xl text-sm sm:text-[15px] font-bold shadow-md cursor-pointer">
          <span class="btn-label">Find Cabs &amp; Check Fare</span>
          <i data-lucide="arrow-right" class="w-4 h-4 btn-icon"></i>
        </button>
      </div>

      <?php if (!empty($site['demo_mode'])): ?>
      <p class="booking-demo">
        <i data-lucide="info" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
        <span>Demo mode · Fares are illustrative.</span>
      </p>
      <?php endif; ?>
    </div>

  </form>
  </div>
</div>
