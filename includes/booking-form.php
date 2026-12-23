<?php
/**
 * Reusable Smart Cab Booking Console
 * Supports all 5 modes: one_way, round_trip, local_cab, hourly_rental, airport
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
$cities_json          = e(json_encode(array_values($sample_cities), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP));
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

      <div id="booking-error-banner" class="booking-error-banner hidden" role="alert">
        <i data-lucide="alert-circle" aria-hidden="true"></i>
        <span id="booking-error-text">Please check the highlighted fields and try again.</span>
      </div>

      <div class="booking-fields">
        <!-- Airport Mode Toggle -->
        <div class="booking-field<?php echo $default_service === 'airport' ? '' : ' hidden'; ?>" data-modes="airport">
          <div class="airport-switch">
            <label>
              <input type="radio" name="airport_mode" value="pickup" class="sr-only" <?php echo $prefill_airport_mode === 'pickup' ? 'checked' : ''; ?>>
              <span class="airport-switch-pill">
                <i data-lucide="plane-landing" aria-hidden="true"></i> Pickup from Airport
              </span>
            </label>
            <label>
              <input type="radio" name="airport_mode" value="drop" class="sr-only" <?php echo $prefill_airport_mode === 'drop' ? 'checked' : ''; ?>>
              <span class="airport-switch-pill">
                <i data-lucide="plane-takeoff" aria-hidden="true"></i> Drop to Airport
              </span>
            </label>
          </div>
        </div>

        <!-- Airport Selector -->
        <div class="booking-field<?php echo $default_service === 'airport' ? '' : ' hidden'; ?>" data-modes="airport">
          <label for="bf-airport" class="field-label">Airport Terminal</label>
          <div class="input-icon-wrap">
            <i data-lucide="plane" aria-hidden="true"></i>
            <select id="bf-airport" name="airport" class="form-input">
              <?php foreach ($sample_airports as $ap): ?>
                <option value="<?php echo e($ap); ?>" <?php echo $prefill_airport === $ap ? 'selected' : ''; ?>><?php echo e($ap); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- Service City (local_cab & hourly_rental) -->
        <div class="booking-field<?php echo in_array($default_service, ['local_cab', 'hourly_rental'], true) ? '' : ' hidden'; ?>" data-modes="local_cab hourly_rental">
          <label for="bf-city" class="field-label">Service City</label>
          <div class="input-icon-wrap location-combobox">
            <i data-lucide="building-2" aria-hidden="true"></i>
            <input type="text" id="bf-city" name="city" value="<?php echo e($prefill_city); ?>" placeholder="Select or type city" class="form-input" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="bf-city-list" data-city-options="<?php echo $cities_json; ?>">
          </div>
        </div>

        <!-- Outstation From / To with Swap Button -->
        <div class="booking-field booking-cities<?php echo in_array($default_service, ['one_way', 'round_trip'], true) ? '' : ' hidden'; ?>" data-modes="one_way round_trip">
          <div>
            <label for="bf-from" class="field-label">Pickup City</label>
            <div class="input-icon-wrap location-combobox">
              <i data-lucide="map-pin" class="is-origin" aria-hidden="true"></i>
              <input type="text" id="bf-from" name="from" value="<?php echo e($prefill_from); ?>" placeholder="Enter pickup city" class="form-input" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="bf-from-list" data-city-options="<?php echo $cities_json; ?>">
            </div>
            <p class="field-error hidden"></p>
          </div>

          <button type="button" id="swap-cities-btn" class="swap-cities" title="Swap pickup and destination" aria-label="Swap pickup and destination cities">
            <i data-lucide="arrow-left-right" aria-hidden="true"></i>
            <span>Swap cities</span>
          </button>

          <div>
            <label for="bf-to" class="field-label">Destination City</label>
            <div class="input-icon-wrap location-combobox">
              <i data-lucide="navigation" aria-hidden="true"></i>
              <input type="text" id="bf-to" name="to" value="<?php echo e($prefill_to); ?>" placeholder="Enter destination" class="form-input" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="bf-to-list" data-city-options="<?php echo $cities_json; ?>">
            </div>
            <p class="field-error hidden"></p>
          </div>
        </div>

        <!-- Local Cab Pickup & Drop -->
        <div class="booking-field booking-pair<?php echo $default_service === 'local_cab' ? '' : ' hidden'; ?>" data-modes="local_cab">
          <div>
            <label for="bf-local-pickup" class="field-label">Pickup Location</label>
            <div class="input-icon-wrap">
              <i data-lucide="map-pin" class="is-origin" aria-hidden="true"></i>
              <input type="text" id="bf-local-pickup" name="pickup_location" value="<?php echo e($_GET['pickup_location'] ?? ''); ?>" placeholder="Area, landmark or street" class="form-input">
            </div>
            <p class="field-error hidden"></p>
          </div>
          <div>
            <label for="bf-local-drop" class="field-label">Drop Location</label>
            <div class="input-icon-wrap">
              <i data-lucide="flag" aria-hidden="true"></i>
              <input type="text" id="bf-local-drop" name="drop_location" value="<?php echo e($_GET['drop_location'] ?? ''); ?>" placeholder="Area, office or station" class="form-input">
            </div>
            <p class="field-error hidden"></p>
          </div>
        </div>

        <!-- Hourly Rental Pickup & Package -->
        <div class="booking-field booking-pair<?php echo $default_service === 'hourly_rental' ? '' : ' hidden'; ?>" data-modes="hourly_rental">
          <div>
            <label for="bf-rental-pickup" class="field-label">Pickup Location</label>
            <div class="input-icon-wrap">
              <i data-lucide="map-pin" class="is-origin" aria-hidden="true"></i>
              <input type="text" id="bf-rental-pickup" name="rental_pickup" value="<?php echo e($_GET['rental_pickup'] ?? ''); ?>" placeholder="Pickup area or landmark" class="form-input">
            </div>
            <p class="field-error hidden"></p>
          </div>
          <div>
            <label for="bf-package" class="field-label">Rental Package</label>
            <div class="input-icon-wrap">
              <i data-lucide="clock" aria-hidden="true"></i>
              <select id="bf-package" name="package" class="form-input">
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
          <label for="bf-airport-address" id="bf-airport-address-label" class="field-label"><?php echo $prefill_airport_mode === 'drop' ? 'Pickup Location (Home, Hotel, or Office)' : 'Drop Location (Home, Hotel, or Office)'; ?></label>
          <div class="input-icon-wrap">
            <i data-lucide="map-pin" class="is-origin" aria-hidden="true"></i>
            <input type="text" id="bf-airport-address" name="airport_address" value="<?php echo e($_GET['airport_address'] ?? ''); ?>" placeholder="Home, hotel or office address" class="form-input">
          </div>
          <p class="field-error hidden"></p>
        </div>

        <!-- Dates & Times Row -->
        <div class="booking-pair booking-schedule">
          <div>
            <label for="bf-date" class="field-label">Pickup Date</label>
            <input type="date" id="bf-date" name="pickup_date" min="<?php echo e($today_iso); ?>" value="<?php echo e($prefill_date); ?>" class="form-input">
            <p class="field-error hidden"></p>
          </div>

          <div>
            <label for="bf-time" class="field-label">Pickup Time</label>
            <input type="time" id="bf-time" name="pickup_time" value="<?php echo e($prefill_time); ?>" class="form-input">
            <p class="field-error hidden"></p>
          </div>

          <div class="booking-field booking-return<?php echo $default_service === 'round_trip' ? '' : ' hidden'; ?>" data-modes="round_trip">
            <label for="bf-return-date" class="field-label">Return Date</label>
            <input type="date" id="bf-return-date" name="return_date" min="<?php echo e($today_iso); ?>" value="<?php echo e($prefill_return_date); ?>" class="form-input">
            <p class="field-error hidden"></p>
          </div>
        </div>

        <!-- Submit -->
        <div class="booking-submit-wrap">
          <button type="submit" id="booking-submit-btn" class="btn-accent w-full">
            <span class="btn-label">Find Cabs &amp; Check Fare</span>
            <i data-lucide="arrow-right" class="w-4 h-4 btn-icon" aria-hidden="true"></i>
          </button>
        </div>

        <?php if (!empty($site['demo_mode'])): ?>
        <p class="booking-demo">
          <i data-lucide="info" aria-hidden="true"></i>
          <span>Demo mode · Fares are illustrative.</span>
        </p>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>
