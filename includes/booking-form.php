<?php
/**
 * Reusable Smart Cab Booking Console
 * Supports all 5 modes: one_way, round_trip, local_cab, hourly_rental, airport
 */

require_once __DIR__ . '/../app/public-booking.php';

$default_service = $default_service ?? ($_GET['service'] ?? 'one_way');
if (!is_string($default_service) || !in_array($default_service, $site['enabled_services'], true)) {
    $default_service = $site['enabled_services'][0] ?? 'one_way';
}
try {
    $widgetDb = cab_pdo();
    $widgetMasters = booking_options($widgetDb);
    $widgetBookingSettings = settings_load($widgetDb, 'booking-settings', settings_booking_defaults());
} catch (Throwable $failure) {
    $widgetMasters = ['locations'=>[], 'airports'=>[], 'terminals'=>[], 'areas'=>[], 'packages'=>[]];
    $widgetBookingSettings = settings_booking_defaults();
}
$today = new DateTimeImmutable('today', cab_business_timezone());
$timeRules = $widgetBookingSettings['time_rules'] ?? [];
$sameDayAllowed = !array_key_exists('same_day_enabled', $timeRules) || !empty($timeRules['same_day_enabled']);
$maxFutureDays = max(1, (int) ($timeRules['max_future_days'] ?? 90));
$min_date_iso = $sameDayAllowed ? $today->format('Y-m-d') : $today->modify('+1 day')->format('Y-m-d');
$max_date_iso = $today->modify('+' . $maxFutureDays . ' days')->format('Y-m-d');
$tomorrow = $today->modify('+1 day')->format('Y-m-d');
$three_days = $today->modify('+3 days')->format('Y-m-d');
$prefill_from = pricing_text($prefill_from ?? $_GET['from'] ?? null);
$prefill_to = pricing_text($prefill_to ?? $_GET['to'] ?? null);
$prefill_from = booking_public_location($widgetMasters,$prefill_from) ? $prefill_from : '';
$prefill_to = booking_public_location($widgetMasters,$prefill_to) ? $prefill_to : '';
$prefill_city_id=booking_public_location($widgetMasters,pricing_text($_GET['city'] ?? null));
$prefill_location=array_column($widgetMasters['locations'],null,'id')[$prefill_city_id ?? 0] ?? null;
$prefill_city=$prefill_location ? booking_location_label($prefill_location) : '';
$prefill_date = $tomorrow;
$prefill_time = '09:00';
$prefill_return_date = $three_days;
$prefill_airport_mode = 'pickup';
$today_iso = $today->format('Y-m-d');
$cities_json = e(json_encode(array_map('booking_location_label', $widgetMasters['locations']), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP));
$widgetAreas = array_column($widgetMasters['areas'], null, 'location_id');
$serviceLocations = ['one_way'=>[], 'round_trip'=>[], 'local_cab'=>[], 'hourly_rental'=>[]];
foreach ($widgetMasters['locations'] as $location) {
    $area = $widgetAreas[$location['id']] ?? [];
    foreach (array_keys($serviceLocations) as $mode) {
        $outstation = $mode==='one_way' || $mode==='round_trip';
        $coverage = $outstation && !$area ? ($widgetAreas[$location['parent_city_id'] ?? 0] ?? []) : $area;
        if (!empty($coverage[$mode]) && (!$outstation || $location['coverage']==='origin-drop')) {
            $serviceLocations[$mode][]=booking_location_label($location);
        }
    }
}
$service_locations_json=e(json_encode($serviceLocations, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP));
$location_id_map = [];
$location_name_counts = [];
foreach ($widgetMasters['locations'] as $location) {
    $lowerName = strtolower($location['name']);
    $location_name_counts[$lowerName] = ($location_name_counts[$lowerName] ?? 0) + 1;
}
foreach ($widgetMasters['locations'] as $location) {
    $lid = (string)(int)$location['id'];
    $location_id_map[strtolower(booking_location_label($location))] = $lid;
    $lowerName = strtolower($location['name']);
    if (($location_name_counts[$lowerName] ?? 0) === 1) {
        $location_id_map[$lowerName] = $lid;
    }
}
$location_id_map_json = e(json_encode($location_id_map, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP));
$prefill_from_id = booking_public_location($widgetMasters, $prefill_from);
$prefill_to_id = booking_public_location($widgetMasters, $prefill_to);
?>

<div id="booking-widget" class="booking-widget" data-active-service="<?php echo e($default_service); ?>">
  <div class="booking-heading">
    <div>
      <h2>Book Your Ride</h2>
      <p>Choose a service to check configured fares.</p>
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
    <form id="cab-booking-form" action="<?php echo e(page_url('search-results.php')); ?>" method="POST" data-service-locations="<?php echo $service_locations_json; ?>" data-location-map="<?php echo $location_id_map_json; ?>" novalidate>
      <input type="hidden" name="service" id="booking-service-input" value="<?php echo e($default_service); ?>">
      <input type="hidden" name="from_id" id="bf-from-id" value="<?php echo $prefill_from_id ? (int)$prefill_from_id : ''; ?>">
      <input type="hidden" name="to_id" id="bf-to-id" value="<?php echo $prefill_to_id ? (int)$prefill_to_id : ''; ?>">
      <input type="hidden" name="city_id" id="bf-city-id" value="<?php echo $prefill_city_id ? (int)$prefill_city_id : ''; ?>">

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
          <label for="bf-airport" class="field-label">Airport</label>
          <div class="input-icon-wrap">
            <i data-lucide="plane" aria-hidden="true"></i>
            <select id="bf-airport" name="airport" class="form-input">
              <option value="">Select airport</option>
              <?php foreach ($widgetMasters['airports'] as $ap): if (empty($widgetAreas[$ap['city_id']]['airport'])) {continue;} ?>
                <option value="<?php echo (int)$ap['id']; ?>"><?php echo e($ap['code'].' · '.$ap['name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="booking-field hidden" data-modes="airport">
          <label for="bf-terminal" class="field-label">Terminal</label>
          <select id="bf-terminal" name="terminal" class="form-input">
            <option value="">Use airport-level fare if available</option>
            <?php foreach ($widgetMasters['terminals'] as $terminal): ?>
              <option value="<?php echo (int)$terminal['id']; ?>" data-airport="<?php echo (int)$terminal['airport_id']; ?>" data-transfers="<?php echo e($terminal['transfers']); ?>"><?php echo e($terminal['name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <!-- Service City (local_cab & hourly_rental) -->
        <div class="booking-field<?php echo in_array($default_service, ['local_cab', 'hourly_rental', 'airport'], true) ? '' : ' hidden'; ?>" data-modes="local_cab hourly_rental airport">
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
              <input type="text" id="bf-local-pickup" name="pickup_location" value="" placeholder="Area, landmark or street" class="form-input">
            </div>
            <p class="field-error hidden"></p>
          </div>
          <div>
            <label for="bf-local-drop" class="field-label">Drop Location</label>
            <div class="input-icon-wrap">
              <i data-lucide="flag" aria-hidden="true"></i>
              <input type="text" id="bf-local-drop" name="drop_location" value="" placeholder="Area, office or station" class="form-input">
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
              <input type="text" id="bf-rental-pickup" name="rental_pickup" value="" placeholder="Pickup area or landmark" class="form-input">
            </div>
            <p class="field-error hidden"></p>
          </div>
          <div>
            <label for="bf-package" class="field-label">Rental Package</label>
            <div class="input-icon-wrap">
              <i data-lucide="clock" aria-hidden="true"></i>
              <select id="bf-package" name="package" class="form-input">
                <option value="">Select package</option>
                <?php $widgetLocations = array_column($widgetMasters['locations'], null, 'id'); $packageAreas = array_column($widgetMasters['areas'], null, 'id'); ?>
                <?php foreach ($widgetMasters['packages'] as $pkg): $location = $widgetLocations[$pkg['location_id'] ?? ($packageAreas[$pkg['area_id']]['location_id'] ?? '')] ?? null; ?>
                  <option value="<?php echo (int)$pkg['id']; ?>" data-location="<?php echo e($location ? booking_location_label($location) : ''); ?>" data-location-id="<?php echo $location ? (int)$location['id'] : ''; ?>"
                          data-starts="<?php echo e($pkg['starts_on']); ?>" data-ends="<?php echo e($pkg['ends_on'] ?? ''); ?>">
                    <?php echo e($pkg['name'].' · '.$pkg['included_minutes'].' min / '.$pkg['included_km'].' km'); ?>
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
            <input type="text" id="bf-airport-address" name="airport_address" value="" placeholder="Home, hotel or office address" class="form-input">
          </div>
          <p class="field-error hidden"></p>
        </div>

        <!-- Dates & Times Row -->
        <div class="booking-pair booking-schedule">
          <div>
            <label for="bf-date" class="field-label">Pickup Date</label>
            <input type="date" id="bf-date" name="pickup_date" min="<?php echo e($min_date_iso); ?>" max="<?php echo e($max_date_iso); ?>" value="<?php echo e($prefill_date); ?>" class="form-input">
            <p class="field-error hidden"></p>
          </div>

          <div>
            <label for="bf-time" class="field-label">Pickup Time</label>
            <input type="time" id="bf-time" name="pickup_time" value="<?php echo e($prefill_time); ?>" class="form-input">
            <p class="field-error hidden"></p>
          </div>

          <div class="booking-field booking-return<?php echo $default_service === 'round_trip' ? '' : ' hidden'; ?>" data-modes="round_trip">
            <label for="bf-return-date" class="field-label">Return Date</label>
            <input type="date" id="bf-return-date" name="return_date" min="<?php echo e($min_date_iso); ?>" max="<?php echo e($max_date_iso); ?>" value="<?php echo e($prefill_return_date); ?>" class="form-input">
            <p class="field-error hidden"></p>
          </div>
        </div>

        <div class="booking-field hidden" data-modes="round_trip">
          <label for="bf-return-time" class="field-label">Return Time</label>
          <input type="time" id="bf-return-time" name="return_time" value="09:00" class="form-input">
        </div>
        <div class="booking-field" data-modes="one_way round_trip local_cab hourly_rental airport">
          <label for="bf-coupon" class="field-label">Coupon Code</label>
          <input id="bf-coupon" type="text" name="coupon" maxlength="40" class="form-input">
        </div>

        <!-- Submit -->
        <div class="booking-submit-wrap">
          <button type="submit" id="booking-submit-btn" class="btn-accent w-full">
            <span class="btn-label">Find Cabs &amp; Check Fare</span>
            <i data-lucide="arrow-right" class="w-4 h-4 btn-icon" aria-hidden="true"></i>
          </button>
        </div>


      </div>
    </form>
  </div>
</div>

<script defer src="<?php echo e(asset_url('assets/js/booking-options.js')); ?>"></script>
