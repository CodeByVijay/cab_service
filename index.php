<?php
require_once __DIR__ . '/config/site.php';
$page_title       = $site['business_name'] . ' — Local, Airport & Outstation Cab Booking';
$page_description = $site['meta_description'];
$active_nav       = 'home';
$is_homepage      = true;
include __DIR__ . '/includes/header.php';

$service_summaries = [
    'one_way'       => 'Single-direction intercity drops with clear sample fares.',
    'round_trip'    => 'Keep one dedicated cab for multi-day return journeys.',
    'local_cab'     => 'Point-to-point AC city rides for offices and stations.',
    'hourly_rental' => 'Flexible 4h, 8h, and 12h packages for multiple stops.',
    'airport'       => 'Terminal pickups and drop-offs with luggage-ready cabs.',
];
?>

<!-- 1–3. Cinematic 2.5D Automotive Hero + Integrated Booking Console -->
<section class="hero-section" aria-labelledby="hero-title">
  <div class="hero-ambient" aria-hidden="true">
    <span class="hero-grid-lines"></span>
    <span class="hero-orb hero-orb-teal"></span>
    <span class="hero-orb hero-orb-copper"></span>
  </div>

  <div class="site-shell hero-shell">
    <div class="hero-copy">
      <p class="hero-eyebrow hero-animate">
        <span class="pulse-dot" aria-hidden="true"></span>
        <span>Local · Airport · Outstation Cabs</span>
      </p>
      <h1 id="hero-title" class="hero-animate">
        Crafted for the road.<br>
        <span class="hero-highlight">Built for every trip.</span>
      </h1>
      <p class="hero-intro hero-animate">
        <span class="desktop-copy">Compare sedans, SUVs, luxury cars, and group vans with clear illustrative fares across India. Check estimates and book in three straightforward steps.</span>
        <span class="mobile-copy">Compare cabs, check sample fares, and book your ride in seconds.</span>
      </p>
      <div class="hero-meta-row hero-animate">
        <a href="tel:<?php echo e($site['phone_raw']); ?>" class="hero-support">
          <i data-lucide="phone" aria-hidden="true"></i>
          <span><?php echo e($site['phone_display']); ?></span>
        </a>
        <a href="<?php echo e(whatsapp_url()); ?>" target="_blank" rel="noopener" class="hero-support">
          <img src="<?php echo e(asset_url('assets/images/icons/whatsapp.svg')); ?>" alt="" width="18" height="18" class="rounded-full">
          <span>WhatsApp Inquiry</span>
        </a>
      </div>
      <div class="hero-pills hero-animate" aria-label="Service highlights">
        <span class="hero-pill"><i data-lucide="check-circle-2" aria-hidden="true"></i> Upfront sample fares</span>
        <span class="hero-pill"><i data-lucide="check-circle-2" aria-hidden="true"></i> All-AC fleet options</span>
        <span class="hero-pill"><i data-lucide="check-circle-2" aria-hidden="true"></i> Direct phone &amp; WhatsApp support</span>
      </div>
    </div>

    <!-- Genuine 2.5D Layered Automotive Stage -->
    <div class="hero-stage" data-motion-zone aria-hidden="true">
      <img src="<?php echo e(asset_url($site['hero_image'])); ?>"
           <?php if (!empty($site['hero_image_small'])): ?>
           srcset="<?php echo e(asset_url($site['hero_image_small'])); ?> 720w, <?php echo e(asset_url($site['hero_image'])); ?> 1344w"
           sizes="(max-width: 1024px) 100vw, 55vw"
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
              <stop stop-color="#020809" stop-opacity=".9"/>
              <stop offset=".58" stop-color="#020809" stop-opacity=".65"/>
              <stop offset="1" stop-color="#020809" stop-opacity="0"/>
            </radialGradient>
            <pattern id="hero-lane-near" width="440" height="12" patternUnits="userSpaceOnUse">
              <path d="M68 2H265L250 10H54Z" fill="#d9d6cf" opacity=".56"/>
            </pattern>
            <pattern id="hero-lane-far" width="285" height="5" patternUnits="userSpaceOnUse">
              <path d="M45 1H174L168 4H38Z" fill="#d9d6cf" opacity=".46"/>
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
          <g transform="translate(574 242) scale(.5)">
            <path d="M794 568Q832 385 910 381Q960 382 975 551L949 598Z" fill="#101415"/>
            <path d="M1225 485Q1250 352 1293 346Q1321 345 1333 447L1307 491Z" fill="#101415"/>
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
      <div class="hero-stage-overlay"></div>
      <div class="hero-stage-badge">
        <i data-lucide="sparkles" aria-hidden="true"></i>
        <span>Intercity &amp; Airport Fleet</span>
      </div>
    </div>

    <div class="hero-booking">
      <?php include __DIR__ . '/includes/booking-form.php'; ?>
    </div>
  </div>
</section>

<!-- 4. Trust & Reassurance Highlights -->
<section class="reassurance-strip" aria-label="Booking assurances">
  <div class="site-shell">
    <ul class="reassurance-grid">
      <li class="reassurance-item">
        <span class="reassurance-icon"><i data-lucide="receipt" aria-hidden="true"></i></span>
        <span><strong>Clear Fare Details</strong><small>Inclusions &amp; exclusions listed</small></span>
      </li>
      <li class="reassurance-item">
        <span class="reassurance-icon"><i data-lucide="snowflake" aria-hidden="true"></i></span>
        <span><strong>AC Vehicles</strong><small>City &amp; highway ready</small></span>
      </li>
      <li class="reassurance-item">
        <span class="reassurance-icon"><i data-lucide="headphones" aria-hidden="true"></i></span>
        <span><strong>Direct Support</strong><small>Call or WhatsApp anytime</small></span>
      </li>
      <li class="reassurance-item">
        <span class="reassurance-icon"><i data-lucide="zap" aria-hidden="true"></i></span>
        <span><strong>No Sign-Up Needed</strong><small>Fast 3-step booking flow</small></span>
      </li>
    </ul>
  </div>
</section>

<!-- 5. Popular City-to-City Routes -->
<section class="home-section" aria-labelledby="routes-title">
  <div class="site-shell">
    <div class="section-heading">
      <div>
        <p class="section-kicker">Outstation travel</p>
        <h2 id="routes-title">Popular city-to-city routes</h2>
        <p>Tap any route to prefill your pickup and destination cities immediately.</p>
      </div>
      <a class="text-action" href="<?php echo e(page_url('routes.php')); ?>">All routes <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
    </div>
    <div class="route-grid">
      <?php $route_prefill = true; foreach ($popular_routes as $route): ?>
        <?php include __DIR__ . '/includes/route-card.php'; ?>
      <?php endforeach; ?>
    </div>
    <p class="section-note">Starting fares are illustrative INR demonstration rates. Distances and travel times are approximate; tolls, parking, and state taxes are listed separately.</p>
  </div>
</section>

<!-- 6. Vehicle Fleet & Categories -->
<section class="home-section home-section-alt" aria-labelledby="fleet-title">
  <div class="site-shell">
    <div class="section-heading">
      <div>
        <p class="section-kicker">The fleet</p>
        <h2 id="fleet-title">Find the right cab for your group</h2>
        <p>Compare seating capacity, luggage space, and illustrative starting fares.</p>
      </div>
      <div class="fleet-header-actions">
        <a class="text-action" href="<?php echo e(page_url('fleet.php')); ?>">View all vehicles <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
        <div class="fleet-controls">
          <button type="button" class="fleet-prev" aria-label="Previous vehicle"><i data-lucide="arrow-left" aria-hidden="true"></i></button>
          <button type="button" class="fleet-next" aria-label="Next vehicle"><i data-lucide="arrow-right" aria-hidden="true"></i></button>
        </div>
      </div>
    </div>
    <div class="swiper fleet-swiper" aria-label="Vehicle categories">
      <div class="swiper-wrapper">
        <?php foreach ($vehicles as $vehicle): ?>
          <div class="swiper-slide scroll-reveal">
            <?php include __DIR__ . '/includes/vehicle-card.php'; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="swiper-pagination"></div>
    </div>
  </div>
</section>

<!-- 7. Cab Services -->
<section class="home-section" aria-labelledby="services-title">
  <div class="site-shell">
    <div class="section-heading">
      <div>
        <p class="section-kicker">Our services</p>
        <h2 id="services-title">A cab for every kind of trip</h2>
        <p>Choose the trip format that fits your schedule, stops, and budget.</p>
      </div>
      <a class="text-action" href="<?php echo e(page_url('services.php')); ?>">All services <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
    </div>
    <div class="service-grid">
      <?php foreach ($services as $srv): ?>
        <?php if (!in_array($srv['key'], $site['enabled_services'], true)) continue; ?>
        <article class="service-card scroll-reveal" data-service="<?php echo e($srv['key']); ?>">
          <div class="service-icon-wrap"><i data-lucide="<?php echo e($srv['icon']); ?>" aria-hidden="true"></i></div>
          <h3><?php echo e($srv['title']); ?></h3>
          <p><span class="desktop-copy"><?php echo e($srv['short_desc']); ?></span><span class="mobile-copy"><?php echo e($service_summaries[$srv['key']] ?? $srv['short_desc']); ?></span></p>
          <div class="service-actions">
            <a class="text-action" href="<?php echo e(page_url('index.php?service=' . urlencode($srv['key']) . '#booking-widget')); ?>" data-select-service="<?php echo e($srv['key']); ?>">Book <i data-lucide="arrow-right" aria-hidden="true"></i></a>
            <a href="<?php echo e(page_url($srv['url'])); ?>">Details</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 8. Local Rental Packages -->
<section class="home-section home-section-mist" aria-labelledby="packages-title">
  <div class="site-shell">
    <div class="section-heading">
      <div>
        <p class="section-kicker">Hourly rentals</p>
        <h2 id="packages-title">Flexible local rental packages</h2>
        <p>Keep a cab at your disposal for meetings, shopping, errands, and city sightseeing.</p>
      </div>
      <a class="text-action" href="<?php echo e(page_url('local-rental.php')); ?>">Explore rentals <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
    </div>
    <div class="packages-grid">
      <?php foreach ($rental_packages as $pkg): $is_popular = ($pkg['id'] === '8h_80km'); ?>
        <article class="package-card<?php echo $is_popular ? ' is-popular' : ''; ?> scroll-reveal">
          <div>
            <span class="package-badge">
              <i data-lucide="clock" aria-hidden="true"></i>
              <?php echo $is_popular ? 'Most Flexible' : e($pkg['hours'] . ' Hours'); ?>
            </span>
            <h3><?php echo e($pkg['label']); ?></h3>
            <p><?php echo e($pkg['best_for']); ?></p>
          </div>
          <div>
            <div class="package-prices">
              <div>
                <span>Hatchback from</span>
                <strong><?php echo e(format_price($vehicles['hatchback']['hourly_rates'][$pkg['id']])); ?></strong>
              </div>
              <div>
                <span>Sedan from</span>
                <strong><?php echo e(format_price($vehicles['sedan']['hourly_rates'][$pkg['id']])); ?></strong>
              </div>
            </div>
            <a href="<?php echo e(page_url('search-results.php?service=hourly_rental&package=' . urlencode($pkg['id']) . '&city=' . urlencode($site['default_city']) . '&pickup_date=' . urlencode(date('Y-m-d', strtotime('+1 day'))))); ?>"
               class="<?php echo $is_popular ? 'btn-accent' : 'btn-primary'; ?> w-full">
              Check Package Fares <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i>
            </a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <p class="section-note">Extra hours, extra kilometers, parking, and toll charges are shown under exclusions and configured per operator in production.</p>
  </div>
</section>

<!-- 9. Why Choose Us -->
<section class="home-section benefits-section" aria-labelledby="benefits-title">
  <div class="site-shell benefits-grid">
    <div class="benefits-intro">
      <p class="section-kicker">Why ride with <?php echo e($site['business_name']); ?>?</p>
      <h2 id="benefits-title">Know what to expect before you book.</h2>
      <p>Every screen is built around clear fare breakdowns, practical cab categories, and easy access to direct support.</p>
      <a href="#booking-widget" class="btn-accent">Plan your trip <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i></a>
    </div>
    <div class="benefits-list">
      <?php foreach ($why_choose_us as $item): ?>
        <div class="benefit-row scroll-reveal">
          <div class="benefit-icon"><i data-lucide="<?php echo e($item['icon']); ?>" aria-hidden="true"></i></div>
          <h3><?php echo e($item['title']); ?></h3>
          <p><?php echo e($item['desc']); ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 10. Animated Booking Journey -->
<section class="home-section" aria-labelledby="journey-title">
  <div class="site-shell">
    <div class="section-heading">
      <div>
        <p class="section-kicker">How it works</p>
        <h2 id="journey-title">Your journey in three easy steps</h2>
      </div>
      <a href="#booking-widget" class="text-action">Start booking <i data-lucide="arrow-right" aria-hidden="true"></i></a>
    </div>
    <div class="booking-journey" data-motion-zone>
      <div class="journey-road" aria-hidden="true">
        <div class="journey-lanes"></div>
        <span class="journey-car">
          <img src="<?php echo e(asset_url('assets/images/icons/journey-sedan.webp')); ?>" alt="" width="224" height="94" loading="lazy" decoding="async">
        </span>
      </div>
      <ol class="journey-steps">
        <li class="journey-step">
          <div class="journey-marker"><i data-lucide="map-pin" aria-hidden="true"></i></div>
          <div>
            <p class="section-kicker">Step 1</p>
            <h3>Enter trip details</h3>
            <p>Choose your service type, pickup city or address, schedule, and return date if applicable.</p>
          </div>
        </li>
        <li class="journey-step">
          <div class="journey-marker"><i data-lucide="car-front" aria-hidden="true"></i></div>
          <div>
            <p class="section-kicker">Step 2</p>
            <h3>Compare &amp; select a cab</h3>
            <p>Review seating, luggage room, inclusions, and illustrative INR fares across available categories.</p>
          </div>
        </li>
        <li class="journey-step">
          <div class="journey-marker"><i data-lucide="clipboard-check" aria-hidden="true"></i></div>
          <div>
            <p class="section-kicker">Step 3</p>
            <h3>Confirm demo request</h3>
            <p>Enter your pickup address and contact details to receive an instant demonstration reference.</p>
          </div>
        </li>
      </ol>
    </div>
  </div>
</section>

<!-- 11. Travel Occasions -->
<section class="home-section home-section-alt" aria-labelledby="occasions-title">
  <div class="site-shell">
    <div class="section-heading">
      <div>
        <p class="section-kicker">Every occasion</p>
        <h2 id="occasions-title">Built for Indian travel needs</h2>
        <p>From family weekend escapes to corporate travel and group events.</p>
      </div>
    </div>
    <div class="occasions-grid">
      <?php
      $occasions = [
          ['icon' => 'palmtree',  'title' => 'Family Holidays',   'desc' => 'Spacious SUVs and Innova-class cabs for comfortable getaways.'],
          ['icon' => 'sparkles',  'title' => 'Pilgrimage Tours',  'desc' => 'Flexible round trips for Shirdi, Tirupati, and temple visits.'],
          ['icon' => 'briefcase', 'title' => 'Corporate Travel',  'desc' => 'Executive sedans and punctual terminal pickups for work trips.'],
          ['icon' => 'heart',     'title' => 'Weddings & Events', 'desc' => 'Luxury cars and guest shuttles coordinated via support.'],
          ['icon' => 'users',     'title' => 'Group Travel',      'desc' => '12-seater Tempo Travellers so everyone travels together.'],
      ];
      foreach ($occasions as $occ):
      ?>
        <article class="occasion-card scroll-reveal">
          <span class="occasion-icon"><i data-lucide="<?php echo e($occ['icon']); ?>" aria-hidden="true"></i></span>
          <h3><?php echo e($occ['title']); ?></h3>
          <p><?php echo e($occ['desc']); ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 12. Popular Travel Destinations & Service Stories -->
<section class="home-section" aria-labelledby="travel-title">
  <div class="site-shell">
    <div class="section-heading">
      <div>
        <p class="section-kicker">Explore</p>
        <h2 id="travel-title">Plan your next destination</h2>
      </div>
    </div>
    <div class="travel-grid">
      <?php if (in_array('one_way', $site['enabled_services'], true) || in_array('round_trip', $site['enabled_services'], true)): ?>
        <?php $outstation = $services[in_array('one_way', $site['enabled_services'], true) ? 'one_way' : 'round_trip']; ?>
        <article class="travel-feature scroll-reveal">
          <img src="<?php echo e(asset_url($outstation['image'])); ?>" alt="" width="1000" height="563" loading="lazy" decoding="async">
          <div class="travel-feature-body">
            <h3>Take the highway out of town</h3>
            <p>Book a one-way intercity drop or keep a dedicated cab for weekend getaways and multi-day road trips.</p>
            <div class="travel-feature-links">
              <?php foreach (['one_way', 'round_trip'] as $service_key): ?>
                <?php if (!in_array($service_key, $site['enabled_services'], true)) continue; ?>
                <a class="text-action" href="<?php echo e(page_url($services[$service_key]['url'])); ?>"><?php echo e($services[$service_key]['tab_label']); ?> <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
              <?php endforeach; ?>
            </div>
          </div>
        </article>
      <?php endif; ?>
      <div class="travel-aside">
        <?php foreach (['airport', 'local_cab', 'hourly_rental'] as $service_key): ?>
          <?php if (!in_array($service_key, $site['enabled_services'], true)) continue; ?>
          <?php $srv = $services[$service_key]; ?>
          <article class="travel-story scroll-reveal">
            <img src="<?php echo e(asset_url($srv['image'])); ?>" alt="" width="1000" height="563" loading="lazy" decoding="async">
            <div>
              <h3><?php echo e($srv['title']); ?></h3>
              <p><?php echo e($service_summaries[$srv['key']] ?? $srv['short_desc']); ?></p>
              <a class="text-action" href="<?php echo e(page_url($srv['url'])); ?>">Explore <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- 13. Genuine Customer Reviews (shown only when real testimonials are configured) -->
<?php if (!empty($testimonials)): ?>
<section class="home-section home-section-alt">
  <div class="site-shell">
    <div class="section-heading"><div><h2>What travellers say</h2></div></div>
    <div class="swiper testimonials-swiper">
      <div class="swiper-wrapper">
        <?php foreach ($testimonials as $review): ?>
          <blockquote class="swiper-slide p-6 rounded-2xl bg-white border border-slate-200">
            <p class="text-sm text-slate-700 leading-relaxed">“<?php echo e($review['quote']); ?>”</p>
            <footer class="mt-3 text-xs font-bold text-slate-900"><?php echo e($review['name']); ?><?php if (!empty($review['route'])): ?> · <?php echo e($review['route']); ?><?php endif; ?></footer>
          </blockquote>
        <?php endforeach; ?>
      </div>
      <div class="swiper-pagination"></div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- 14. Service Coverage & Available Cities -->
<section class="home-section home-section-mist" aria-labelledby="coverage-title">
  <div class="site-shell">
    <div class="section-heading">
      <div>
        <p class="section-kicker">Coverage</p>
        <h2 id="coverage-title">Cities available in this demo</h2>
        <p>Select any city below to prefill your local cab or outstation pickup.</p>
      </div>
    </div>
    <div class="coverage-chips">
      <?php foreach ($sample_cities as $city_name): ?>
        <a href="<?php echo e(page_url('index.php?service=one_way&from=' . urlencode($city_name) . '#booking-widget')); ?>" class="coverage-chip">
          <i data-lucide="map-pin" aria-hidden="true"></i>
          <span><?php echo e($city_name); ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 15. Frequently Asked Questions -->
<section class="home-section home-section-alt" aria-labelledby="faq-title">
  <div class="site-shell faq-layout">
    <div class="section-heading">
      <div>
        <p class="section-kicker">Help &amp; support</p>
        <h2 id="faq-title">Frequently asked questions</h2>
        <p>Clear answers on fares, tolls, luggage capacity, driver allowance, and demo cancellation terms.</p>
        <div class="faq-links">
          <a class="text-action" href="<?php echo e(page_url('faq.php')); ?>">View all FAQs <i data-lucide="arrow-right" aria-hidden="true"></i></a>
          <a class="text-action" href="<?php echo e(page_url('contact.php')); ?>">Contact support <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
        </div>
      </div>
    </div>
    <?php $faq_items = array_slice($faqs, 0, 6); include __DIR__ . '/includes/faq-list.php'; ?>
  </div>
</section>

<!-- 16. Final Booking & Support CTA -->
<section class="closing-cta" aria-labelledby="closing-title">
  <div class="site-shell closing-layout">
    <div>
      <h2 id="closing-title">Ready for your next ride?</h2>
      <p>Compare cabs and check illustrative fares, or speak directly with our support desk.</p>
    </div>
    <div class="closing-actions">
      <a href="#booking-widget" class="btn-accent">Book a cab <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i></a>
      <a href="tel:<?php echo e($site['phone_raw']); ?>" class="closing-secondary"><i data-lucide="phone" class="w-4 h-4" aria-hidden="true"></i> Call support</a>
      <a href="<?php echo e(whatsapp_url()); ?>" target="_blank" rel="noopener" class="closing-secondary">
        <img src="<?php echo e(asset_url('assets/images/icons/whatsapp.svg')); ?>" width="18" height="18" alt=""> WhatsApp
      </a>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
