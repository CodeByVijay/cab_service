<?php
$route_query = http_build_query(['service' => 'one_way', 'from' => $route['from'], 'to' => $route['to']]);
$route_booking_url = !empty($route_prefill)
    ? page_url('index.php?' . $route_query . '#booking-widget')
    : page_url('search-results.php?' . $route_query . '&pickup_date=' . urlencode(date('Y-m-d', strtotime('+1 day'))));

$route_path_id = 'route-path-' . preg_replace('/[^a-z0-9_-]/i', '-', $route['slug']);
$route_path_d  = $route['illustration'] ?? 'M50 109C88 109 91 34 154 40S224 113 330 35';
$start_x = 50; $start_y = 109;
$end_x   = 330; $end_y  = 35;
if (preg_match('/^M\s*(-?\d+(?:\.\d+)?)[ ,](-?\d+(?:\.\d+)?)/i', $route_path_d, $start_m)) {
    $start_x = $start_m[1];
    $start_y = $start_m[2];
}
if (preg_match('/(-?\d+(?:\.\d+)?)[ ,](-?\d+(?:\.\d+)?)\s*$/', $route_path_d, $end_m)) {
    $end_x = $end_m[1];
    $end_y = $end_m[2];
}
?>
<article class="route-card scroll-stagger-item">
  <div class="route-visual" data-motion-zone>
    <?php if (!empty($route['image'])): ?>
      <img class="route-photo-motion" src="<?php echo e(asset_url($route['image'])); ?>" alt="" width="1000" height="563" loading="lazy" decoding="async">
    <?php else: ?>
      <svg class="route-map" aria-hidden="true" viewBox="0 0 380 142" preserveAspectRatio="xMidYMid slice" fill="none">
        <path class="map-roads" d="M-15 135 90 28 158 73 242-10M18 153 113 58 201 122 285 30 401 88M134 152l116-102 59 29 66-78M-10 55l91 4 36-64M275 148l30-33 80 19M185-10l-9 48 27 30"/>
        <path id="<?php echo e($route_path_id); ?>" class="map-route" d="<?php echo e($route_path_d); ?>"/>
        <!-- Pickup pulsing marker -->
        <circle class="route-pulse" cx="<?php echo e((string) $start_x); ?>" cy="<?php echo e((string) $start_y); ?>" r="5.5" fill="#4ADE80"/>
        <circle cx="<?php echo e((string) $start_x); ?>" cy="<?php echo e((string) $start_y); ?>" r="4.5" fill="#22C55E" stroke="#FFFFFF" stroke-width="1.8"/>
        <!-- Destination pulsing marker -->
        <circle class="route-pulse route-pulse-end" cx="<?php echo e((string) $end_x); ?>" cy="<?php echo e((string) $end_y); ?>" r="5.5" fill="#FDBA74"/>
        <circle cx="<?php echo e((string) $end_x); ?>" cy="<?php echo e((string) $end_y); ?>" r="4.5" fill="#E88446" stroke="#FFFFFF" stroke-width="1.8"/>
        <!-- Continuous moving route marker along the SVG path -->
        <g class="route-moving-marker">
          <circle r="6" fill="rgba(232,132,70,0.34)"/>
          <circle r="3.4" fill="#FFFFFF" stroke="#C85A17" stroke-width="1.6"/>
          <animateMotion dur="10s" repeatCount="indefinite" rotate="auto">
            <mpath href="#<?php echo e($route_path_id); ?>"/>
          </animateMotion>
        </g>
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
