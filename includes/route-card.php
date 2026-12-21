<?php
$route_query = http_build_query(['service' => 'one_way', 'from' => $route['from'], 'to' => $route['to']]);
$route_booking_url = !empty($route_prefill)
    ? page_url('index.php?' . $route_query . '#booking-widget')
    : page_url('search-results.php?' . $route_query . '&pickup_date=' . urlencode(date('Y-m-d', strtotime('+1 day'))));
?>
<article class="route-card scroll-stagger-item">
  <div class="route-visual">
    <?php if (!empty($route['image'])): ?>
      <img src="<?php echo e(asset_url($route['image'])); ?>" alt="" width="1000" height="563" loading="lazy" decoding="async">
    <?php else: ?>
      <svg class="route-map" aria-hidden="true" viewBox="0 0 380 142" preserveAspectRatio="xMidYMid slice" fill="none">
        <path class="map-roads" d="M-15 135 90 28 158 73 242-10M18 153 113 58 201 122 285 30 401 88M134 152l116-102 59 29 66-78M-10 55l91 4 36-64M275 148l30-33 80 19M185-10l-9 48 27 30"/>
        <path class="map-route" d="<?php echo e($route['illustration'] ?? 'M50 109C88 109 91 34 154 40S224 113 330 35'); ?>"/>
      </svg>
    <?php endif; ?>
    <span class="route-fare">From <?php echo e(format_price($route['starting'])); ?></span>
  </div>
  <div class="route-content">
    <h3 class="route-cities">
      <span class="route-city route-origin"><?php echo e($route['from']); ?></span>
      <span class="route-connector" aria-hidden="true"></span>
      <span class="sr-only">to</span>
      <span class="route-city route-destination"><?php echo e($route['to']); ?></span>
    </h3>
    <p class="route-meta">
      <span><i data-lucide="signpost"></i> <?php echo e((string) $route['distance_km']); ?> km</span>
      <span><i data-lucide="clock"></i> <?php echo e($route['duration']); ?></span>
    </p>
    <?php if (empty($route_prefill)): ?><p class="route-overview"><?php echo e($route['overview']); ?></p><?php endif; ?>
    <?php if (in_array('one_way', $site['enabled_services'], true)): ?>
      <a class="btn-primary" href="<?php echo e($route_booking_url); ?>"
         <?php if (!empty($route_prefill)): ?>data-route-from="<?php echo e($route['from']); ?>" data-route-to="<?php echo e($route['to']); ?>"<?php endif; ?>>Book now <i data-lucide="arrow-right"></i></a>
    <?php endif; ?>
    <a class="text-action" href="<?php echo e(page_url('route-details.php?route=' . urlencode($route['slug']))); ?>">Route details</a>
  </div>
</article>
