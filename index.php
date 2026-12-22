<?php
require_once __DIR__ . '/config/site.php';
$page_title       = $site['business_name'] . ' — Local, Airport & Outstation Cab Booking';
$page_description = $site['meta_description'];
$active_nav       = 'home';
$is_homepage      = true;
include __DIR__ . '/includes/header.php';
?>

<section class="hero-section text-white" aria-labelledby="hero-title">
  <div class="hero-ambient" aria-hidden="true">
    <span class="hero-grid-lines"></span>
    <span class="hero-orb hero-orb-blue"></span>
    <span class="hero-orb hero-orb-amber"></span>
  </div>
  <div class="site-shell hero-grid">
  <div class="hero-scene" data-motion-zone aria-hidden="true">
    <img src="<?php echo e(asset_url($site['hero_image'])); ?>"
         <?php if (!empty($site['hero_image_small'])): ?>
         srcset="<?php echo e(asset_url($site['hero_image_small'])); ?> 720w, <?php echo e(asset_url($site['hero_image'])); ?> 1344w"
         sizes="(max-width: 1024px) 100vw, 65vw"
         <?php endif; ?>
         width="1344" height="756" alt="" class="hero-bg-image" fetchpriority="high">
    <?php if ($site['hero_image'] === 'assets/images/banners/hero-bg.webp'): ?>
    <template id="hero-motion-template">
      <svg class="hero-motion" viewBox="0 100 1344 656" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
        <defs>
          <image id="hero-bridge-plate" href="<?php echo e(asset_url('assets/images/banners/hero-bridge.webp')); ?>" width="1344" height="756"/>
          <linearGradient id="hero-scenery-fade" gradientUnits="userSpaceOnUse" x1="0" x2="0" y1="220" y2="515">
            <stop stop-color="white" stop-opacity="0"/>
            <stop offset=".36" stop-color="white"/>
            <stop offset=".74" stop-color="white"/>
            <stop offset="1" stop-color="white" stop-opacity="0"/>
          </linearGradient>
          <mask id="hero-scenery-mask" maskUnits="userSpaceOnUse" x="0" y="0" width="1344" height="756">
            <rect width="1344" height="756" fill="url(#hero-scenery-fade)"/>
          </mask>
          <linearGradient id="hero-road-fade" x2="0" y2="1">
            <stop offset=".04" stop-color="white" stop-opacity="0"/>
            <stop offset="1" stop-color="white"/>
          </linearGradient>
          <mask id="hero-road-mask" maskUnits="userSpaceOnUse" x="0" y="490" width="1344" height="266">
            <path d="M0 498L1344 490V756H0Z" fill="url(#hero-road-fade)"/>
          </mask>
          <pattern id="hero-asphalt" width="360" height="210" patternUnits="userSpaceOnUse">
            <image href="<?php echo e(asset_url('assets/images/banners/hero-asphalt.webp')); ?>" width="360" height="210"/>
          </pattern>
          <radialGradient id="hero-contact-shadow">
            <stop stop-color="#020508" stop-opacity=".9"/>
            <stop offset=".58" stop-color="#020508" stop-opacity=".65"/>
            <stop offset="1" stop-color="#020508" stop-opacity="0"/>
          </radialGradient>
          <pattern id="hero-lane-near" width="440" height="12" patternUnits="userSpaceOnUse">
            <path d="M68 2H265L250 10H54Z" fill="#d3d1cc" opacity=".56"/>
          </pattern>
          <pattern id="hero-lane-far" width="285" height="5" patternUnits="userSpaceOnUse">
            <path d="M45 1H174L168 4H38Z" fill="#d3d1cc" opacity=".46"/>
          </pattern>
        </defs>
        <use class="hero-backdrop" href="#hero-bridge-plate"/>
        <g mask="url(#hero-scenery-mask)">
          <use class="hero-scenery" href="#hero-bridge-plate"/>
        </g>
        <g mask="url(#hero-road-mask)" opacity=".36">
          <g transform="matrix(1 -.12 0 1 0 0)">
            <rect class="hero-asphalt" x="-360" y="475" width="1704" height="445" fill="url(#hero-asphalt)"/>
          </g>
        </g>
        <g transform="matrix(1 -.38 0 1 0 1045)">
          <rect class="hero-lane-near" x="-440" width="1784" height="12" fill="url(#hero-lane-near)"/>
        </g>
        <g transform="matrix(1 -.065 0 1 0 545)">
          <rect class="hero-lane-far" x="-285" width="1629" height="5" fill="url(#hero-lane-far)"/>
        </g>
        <ellipse cx="912" cy="607" rx="348" ry="62" transform="rotate(-8 912 607)" fill="url(#hero-contact-shadow)"/>
        <g fill="url(#hero-contact-shadow)">
          <ellipse cx="1014" cy="629" rx="58" ry="16" transform="rotate(-8 1014 629)"/>
          <ellipse cx="1208" cy="565" rx="43" ry="12" transform="rotate(-8 1208 565)"/>
          <ellipse cx="655" cy="603" rx="58" ry="13" transform="rotate(-8 655 603)"/>
        </g>
        <!-- All vehicle layers share the source photo coordinates. Each matrix projects a round wheel face into the camera angle. -->
        <g transform="translate(574 242) scale(.5)">
          <path d="M794 568Q832 385 910 381Q960 382 975 551L949 598Z" fill="#101011"/>
          <path d="M1225 485Q1250 352 1293 346Q1321 345 1333 447L1307 491Z" fill="#101011"/>
          <image href="<?php echo e(asset_url('assets/images/banners/hero-rear-tire.webp')); ?>" x="1166" y="375" width="173" height="284"/>
          <g transform="matrix(.387 .015 -.05 1.19 1288 514)">
            <image class="hero-wheel" href="<?php echo e(asset_url('assets/images/banners/hero-rear-rim.webp')); ?>" x="-96" y="-96" width="192" height="192"/>
          </g>
          <image href="<?php echo e(asset_url('assets/images/banners/hero-front-tire.webp')); ?>" x="768" y="401" width="208" height="386"/>
          <g transform="matrix(.62 .05 -.075 1.61 900 603)">
            <image class="hero-wheel" href="<?php echo e(asset_url('assets/images/banners/hero-front-rim.webp')); ?>" x="-96" y="-96" width="192" height="192"/>
          </g>
          <image class="hero-body" href="<?php echo e(asset_url('assets/images/banners/hero-suv-body.webp')); ?>" x="23" y="11" width="1310" height="728"/>
        </g>
      </svg>
    </template>
    <?php endif; ?>
    <div class="hero-overlay"></div>
  </div>

    <div class="hero-copy">
      <p class="section-kicker hero-animate">Local rides · Airport transfers · Outstation cabs</p>
      <h1 id="hero-title" class="hero-animate">A better ride.<br><span class="hero-highlight">For every trip.</span></h1>
      <p class="hero-intro hero-animate"><span class="desktop-copy">Plan a cab for your next trip. Compare vehicles, see sample fares, and book in three simple steps.</span><span class="mobile-copy">Compare cabs and check fares for your next ride.</span></p>
      <a href="tel:<?php echo e($site['phone_raw']); ?>" class="hero-support">
        <i data-lucide="phone" class="w-4 h-4" aria-hidden="true"></i>
        <span>Need help? <?php echo e($site['phone_display']); ?></span>
      </a>
    </div>

    <div class="hero-booking">
      <?php include __DIR__ . '/includes/booking-form.php'; ?>
    </div>
  </div>
</section>

<section class="mobile-reassurance" aria-label="Booking assurances">
  <div class="site-shell">
    <ul class="reassurance-grid">
      <li class="reassurance-item">
        <span class="reassurance-icon"><i data-lucide="receipt" aria-hidden="true"></i></span>
        <span><strong>Clear Fares</strong><small>Upfront estimates</small></span>
      </li>
      <li class="reassurance-item">
        <span class="reassurance-icon"><i data-lucide="snowflake" aria-hidden="true"></i></span>
        <span><strong>AC Vehicles</strong><small>City &amp; highway ready</small></span>
      </li>
      <li class="reassurance-item">
        <span class="reassurance-icon"><i data-lucide="headphones" aria-hidden="true"></i></span>
        <span><strong>Direct Support</strong><small>Call or WhatsApp</small></span>
      </li>
      <li class="reassurance-item">
        <span class="reassurance-icon"><i data-lucide="zap" aria-hidden="true"></i></span>
        <span><strong>No Sign-Up</strong><small>Fast 3-step flow</small></span>
      </li>
    </ul>
  </div>
</section>

<section class="home-section home-services" aria-labelledby="services-title">
  <div class="site-shell">
    <div class="section-heading">
      <div>
        <h2 id="services-title">A cab for every kind of trip</h2>
        <p>From a quick city ride to a weekend away.</p>
      </div>
      <a class="text-action" href="<?php echo e(page_url('services.php')); ?>">All services <i data-lucide="arrow-up-right"></i></a>
    </div>
    <div class="service-grid scroll-stagger-group">
      <?php
      $service_summaries = [
          'one_way' => 'Travel to another city without booking a return.',
          'round_trip' => 'Keep the same cab for your outward and return journeys.',
          'local_cab' => 'Get picked up and dropped off anywhere in the city.',
          'hourly_rental' => 'Keep a cab on hand for errands and multiple stops.',
          'airport' => 'Book a pickup or drop-off at your terminal.',
      ];
      foreach ($services as $srv):
      ?>
        <?php if (!in_array($srv['key'], $site['enabled_services'], true)) continue; ?>
        <article class="service-card scroll-stagger-item" data-service="<?php echo e($srv['key']); ?>">
          <div class="service-icon-wrap"><i data-lucide="<?php echo e($srv['icon']); ?>" aria-hidden="true"></i></div>
          <h3><?php echo e($srv['title']); ?></h3>
          <p><span class="desktop-copy"><?php echo e($srv['short_desc']); ?></span><span class="mobile-copy"><?php echo e($service_summaries[$srv['key']] ?? $srv['short_desc']); ?></span></p>
          <div class="service-actions">
            <a class="text-action" href="<?php echo e(page_url('index.php?service=' . urlencode($srv['key']) . '#booking-widget')); ?>" data-select-service="<?php echo e($srv['key']); ?>">Book <i data-lucide="arrow-right"></i></a>
            <a href="<?php echo e(page_url($srv['url'])); ?>">Details</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="home-section home-fleet" aria-labelledby="fleet-title">
  <div class="site-shell">
    <div class="section-heading">
      <div>
        <p class="section-kicker">The fleet</p>
        <h2 id="fleet-title">Find your kind of cab</h2>
        <p>Compare seats, luggage space, and illustrative starting fares.</p>
      </div>
      <div class="fleet-actions">
        <a class="text-action" href="<?php echo e(page_url('fleet.php')); ?>">View all vehicles <i data-lucide="arrow-up-right"></i></a>
        <div class="fleet-controls">
          <button type="button" class="fleet-prev" aria-label="Previous vehicle"><i data-lucide="arrow-left"></i></button>
          <button type="button" class="fleet-next" aria-label="Next vehicle"><i data-lucide="arrow-right"></i></button>
        </div>
      </div>
    </div>
    <div class="swiper fleet-swiper" aria-label="Vehicle categories">
      <div class="swiper-wrapper">
        <?php foreach ($vehicles as $vehicle): ?>
          <div class="swiper-slide h-auto scroll-reveal">
            <?php include __DIR__ . '/includes/vehicle-card.php'; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="swiper-pagination"></div>
    </div>
  </div>
</section>

<section class="home-section home-routes" aria-labelledby="routes-title">
  <div class="site-shell">
    <div class="section-heading">
      <div>
        <p class="section-kicker">Outstation travel</p>
        <h2 id="routes-title">Popular routes</h2>
        <p>Pick a route to prefill your trip details.</p>
      </div>
      <a class="text-action" href="<?php echo e(page_url('routes.php')); ?>">All routes <i data-lucide="arrow-up-right"></i></a>
    </div>
    <div class="route-grid scroll-stagger-group">
      <?php $route_prefill = true; foreach ($popular_routes as $route): ?>
        <?php include __DIR__ . '/includes/route-card.php'; ?>
      <?php endforeach; ?>
    </div>
    <p class="section-note">Starting fares are illustrative. Distances and travel times are approximate.</p>
  </div>
</section>

<section class="home-section benefits-section text-white" aria-labelledby="benefits-title">
  <div class="site-shell benefits-grid">
    <div class="benefits-intro">
      <p class="section-kicker">Why ride with <?php echo e($site['business_name']); ?>?</p>
      <h2 id="benefits-title">Know what to expect before you go.</h2>
      <a href="#booking-widget" class="text-action">Plan your trip <i data-lucide="arrow-right"></i></a>
    </div>
    <div class="benefits-list">
      <?php foreach ($why_choose_us as $item): ?>
        <div class="benefit-row">
          <div class="benefit-icon"><i data-lucide="<?php echo e($item['icon']); ?>" aria-hidden="true"></i></div>
          <div>
            <h3><?php echo e($item['title']); ?></h3>
            <p><?php echo e($item['desc']); ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="home-section journey-section" aria-labelledby="journey-title">
  <div class="site-shell">
    <div class="section-heading">
      <div><h2 id="journey-title">Your journey in three easy steps</h2></div>
      <a href="#booking-widget" class="text-action">Start booking <i data-lucide="arrow-right"></i></a>
    </div>
    <div class="booking-journey" data-motion-zone>
      <div class="journey-road" aria-hidden="true">
        <div class="journey-lanes"></div>
        <span class="journey-car"><img src="<?php echo e(asset_url('assets/images/icons/journey-sedan.webp')); ?>" alt="" width="224" height="94" loading="lazy" decoding="async"></span>
      </div>
      <ol class="journey-steps">
        <?php
        $steps = [
            ['icon' => 'map-pin', 'title' => 'Enter trip details', 'desc' => 'Choose your service, pickup, destination or package, and when you want to leave.', 'mobile_desc' => 'Choose a service, location and pickup time.'],
            ['icon' => 'car-front', 'title' => 'Select your cab', 'desc' => 'Compare seats, luggage room, and illustrative fares to pick the right vehicle.', 'mobile_desc' => 'Compare seats, bags and sample fares.'],
            ['icon' => 'clipboard-check', 'title' => 'Submit booking details', 'desc' => 'Add your pickup address and contact details to receive a demo booking reference.', 'mobile_desc' => 'Enter your details to get a demo reference.'],
        ];
        foreach ($steps as $index => $step):
        ?>
          <li class="journey-step">
            <div class="journey-marker"><i data-lucide="<?php echo e($step['icon']); ?>" aria-hidden="true"></i></div>
            <div>
              <p class="section-kicker">Step <?php echo $index + 1; ?></p>
              <h3><?php echo e($step['title']); ?></h3>
              <p><span class="desktop-copy"><?php echo e($step['desc']); ?></span><span class="mobile-copy"><?php echo e($step['mobile_desc']); ?></span></p>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
  </div>
</section>

<section class="home-section travel-section" aria-labelledby="travel-title">
  <div class="site-shell">
    <div class="section-heading"><div><h2 id="travel-title">Plan your next trip</h2></div></div>
    <div class="travel-grid">
      <?php if (in_array('one_way', $site['enabled_services'], true) || in_array('round_trip', $site['enabled_services'], true)): ?>
        <?php $outstation = $services[in_array('one_way', $site['enabled_services'], true) ? 'one_way' : 'round_trip']; ?>
        <article class="travel-feature scroll-reveal">
          <img src="<?php echo e(asset_url($outstation['image'])); ?>" alt="" width="1000" height="563" loading="lazy" decoding="async">
          <div>
            <h3>Take the road out of town</h3>
            <p>Plan a one-way drop or choose a round trip with time for stops along the way.</p>
            <?php foreach (['one_way', 'round_trip'] as $service_key): ?>
              <?php if (!in_array($service_key, $site['enabled_services'], true)) continue; ?>
              <a class="text-action" href="<?php echo e(page_url($services[$service_key]['url'])); ?>"><?php echo e($services[$service_key]['tab_label']); ?> <i data-lucide="arrow-up-right"></i></a>
            <?php endforeach; ?>
          </div>
        </article>
      <?php endif; ?>
      <div class="travel-aside">
        <?php foreach (['airport', 'local_cab', 'hourly_rental'] as $service_key): ?>
          <?php if (!in_array($service_key, $site['enabled_services'], true)) continue; ?>
          <?php $srv = $services[$service_key]; ?>
          <article class="travel-story scroll-reveal" data-service="<?php echo e($srv['key']); ?>">
            <img src="<?php echo e(asset_url($srv['image'])); ?>" alt="" width="1000" height="563" loading="lazy" decoding="async">
            <div>
              <h3><?php echo e($srv['title']); ?></h3>
              <p><span class="desktop-copy"><?php echo e($srv['short_desc']); ?></span><span class="mobile-copy"><?php echo e($service_summaries[$srv['key']] ?? $srv['short_desc']); ?></span></p>
              <a class="text-action" href="<?php echo e(page_url($srv['url'])); ?>">Explore <i data-lucide="arrow-up-right"></i></a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<?php if (!empty($testimonials)): ?>
<section class="home-section">
  <div class="site-shell">
    <div class="section-heading"><div><h2>What travellers say</h2></div></div>
    <div class="swiper testimonials-swiper">
      <div class="swiper-wrapper">
        <?php foreach ($testimonials as $review): ?>
          <blockquote class="swiper-slide testimonial">
            <p>“<?php echo e($review['quote']); ?>”</p>
            <footer><?php echo e($review['name']); ?><?php if (!empty($review['route'])): ?> · <?php echo e($review['route']); ?><?php endif; ?></footer>
          </blockquote>
        <?php endforeach; ?>
      </div>
      <div class="swiper-pagination"></div>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="home-section home-faq" aria-labelledby="faq-title">
  <div class="site-shell faq-layout">
    <div class="section-heading">
      <div>
        <p class="section-kicker">Help &amp; support</p>
        <h2 id="faq-title">Frequently asked questions</h2>
        <p>Find answers about fares, luggage, and booking policies.</p>
        <div class="faq-links">
          <a class="text-action" href="<?php echo e(page_url('faq.php')); ?>">View all FAQs <i data-lucide="arrow-right"></i></a>
          <a class="text-action" href="<?php echo e(page_url('contact.php')); ?>">Contact support <i data-lucide="arrow-up-right"></i></a>
        </div>
      </div>
    </div>
    <?php $faq_items = array_slice($faqs, 0, 6); include __DIR__ . '/includes/faq-list.php'; ?>
  </div>
</section>

<section class="closing-cta text-white" data-motion-zone aria-labelledby="closing-title">
  <div class="site-shell closing-layout">
    <div>
      <h2 id="closing-title">Where to next?</h2>
      <p>Compare cabs for your trip or talk to us about your route.</p>
    </div>
    <div class="closing-actions">
      <a href="#booking-widget" class="btn-accent">Book a cab <i data-lucide="arrow-right"></i></a>
      <a href="tel:<?php echo e($site['phone_raw']); ?>"><i data-lucide="phone"></i> Call support</a>
      <a href="<?php echo e(whatsapp_url()); ?>" target="_blank" rel="noopener">
        <img src="<?php echo e(asset_url('assets/images/icons/whatsapp.svg')); ?>" width="20" height="20" alt=""> WhatsApp
      </a>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
