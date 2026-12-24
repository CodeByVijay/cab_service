<?php
require_once __DIR__ . '/config/site.php';
$page_title       = $site['business_name'] . ' — Local, Airport & Outstation Cab Booking';
$page_description = $site['meta_description'];
$active_nav       = 'home';
$is_homepage      = true;
include __DIR__ . '/includes/header.php';

$sections = $websiteContent['section'] ?? [];
$sectionHtml = [];
$hero = [];
$now = gmdate('Y-m-d H:i:s');
foreach ($websiteContent['hero'] ?? [] as $banner) {
    if ((!empty($banner['starts']) && $banner['starts']>$now) || (!empty($banner['ends']) && $banner['ends']<=$now)) {continue;}
    $hero = $banner;
    break;
}
$heroDesktop = website_image($websiteDb,$hero['image_id'] ?? null,$site['hero_image']);
$heroMobile = website_image($websiteDb,$hero['mobile_id'] ?? null,$heroDesktop===$site['hero_image'] ? $site['hero_image_small'] : $heroDesktop);
$destinations = website_destinations($websiteDb);
$why_choose_us = $websiteContent['benefit'] ?? [];
$testimonials = $websiteContent['review'] ?? [];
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
        <span><?php echo e($hero['kicker'] ?? $site['tagline']); ?></span>
      </p>
      <h1 id="hero-title" class="hero-animate">
        <?php echo e($hero['title'] ?? $site['business_name']); ?>
        <?php if (!empty($hero['highlight'])): ?><br><span class="hero-highlight"><?php echo e($hero['highlight']); ?></span><?php endif; ?>
      </h1>
      <p class="hero-intro hero-animate">
        <span class="desktop-copy"><?php echo e($hero['description'] ?? 'Check availability and request a cab.'); ?></span>
        <span class="mobile-copy"><?php echo e(($hero['mobile_description'] ?? '') ?: ($hero['description'] ?? 'Check availability and request a cab.')); ?></span>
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
      <?php if (!empty($hero['badges'])): ?><div class="hero-pills hero-animate" aria-label="Service highlights">
        <?php foreach (preg_split('/\R/u',$hero['badges'],-1,PREG_SPLIT_NO_EMPTY) as $badge): ?>
          <span class="hero-pill"><i data-lucide="check-circle-2" aria-hidden="true"></i> <?php echo e($badge); ?></span>
        <?php endforeach; ?>
      </div><?php endif; ?>
    </div>

    <!-- Genuine 2.5D Layered Automotive Stage -->
    <div class="hero-stage" data-motion-zone aria-hidden="true">
      <picture>
        <?php if (!empty($heroMobile)): ?><source media="(max-width: 767px)" srcset="<?php echo e(asset_url($heroMobile)); ?>"><?php endif; ?>
        <img src="<?php echo e(asset_url($heroDesktop)); ?>" width="1344" height="756" alt="" class="hero-bg-image" fetchpriority="high">
      </picture>
      <?php if ($heroDesktop === 'assets/images/banners/hero-bg.webp'): ?>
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
        <span><?php echo e($hero['kicker'] ?? $site['business_name']); ?></span>
      </div>
    </div>

    <div class="hero-booking">
      <?php include __DIR__ . '/includes/booking-form.php'; ?>
    </div>
  </div>
</section>

<?php if (isset($sections['reassurance'])): $section=$sections['reassurance']; ob_start(); ?>
<section class="reassurance-strip" aria-label="<?php echo e($section['title']); ?>">
  <div class="site-shell">
    <ul class="reassurance-grid">
      <?php foreach (preg_split('/\R/u',$section['items'] ?? '',-1,PREG_SPLIT_NO_EMPTY) as $entry):
          [$title,$description,$icon]=array_pad(array_map('trim',explode('|',$entry)),3,''); ?>
        <li class="reassurance-item">
          <span class="reassurance-icon"><i data-lucide="<?php echo e($icon ?: 'info'); ?>" aria-hidden="true"></i></span>
          <span><strong><?php echo e($title); ?></strong><small><?php echo e($description); ?></small></span>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<?php $sectionHtml['reassurance']=ob_get_clean(); endif; ?>
<?php if (isset($sections['routes']) && $popular_routes): $section=$sections['routes']; ob_start(); ?>
<section class="home-section" aria-labelledby="routes-title">
  <div class="site-shell">
    <div class="section-heading">
      <div>
        <p class="section-kicker"><?php echo e($section['kicker'] ?? ''); ?></p>
        <h2 id="routes-title"><?php echo e($section['title']); ?></h2>
        <?php if (!empty($section['image_id'])): ?><img class="cms-section-image" src="<?php echo e(asset_url(website_image($websiteDb,$section['image_id']))); ?>" alt="" loading="lazy"><?php endif; ?>
        <?php if (!empty($section['description'])): ?><p><?php echo e($section['description']); ?></p><?php endif; ?>
      </div>
      <a class="text-action" href="<?php echo e(website_link($section['url'] ?? '','routes.php')); ?>"><?php echo e(($section['cta'] ?? '') ?: 'All routes'); ?> <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
    </div>
    <div class="route-grid">
      <?php $route_prefill = true; foreach ($popular_routes as $route): ?>
        <?php include __DIR__ . '/includes/route-card.php'; ?>
      <?php endforeach; ?>
    </div>

  </div>
</section>

<?php $sectionHtml['routes']=ob_get_clean(); endif; ?>
<?php if (isset($sections['fleet']) && $vehicles): $section=$sections['fleet']; ob_start(); ?>
<section class="home-section home-section-alt" aria-labelledby="fleet-title">
  <div class="site-shell">
    <div class="section-heading">
      <div>
        <p class="section-kicker"><?php echo e($section['kicker'] ?? ''); ?></p>
        <h2 id="fleet-title"><?php echo e($section['title']); ?></h2>
        <?php if (!empty($section['image_id'])): ?><img class="cms-section-image" src="<?php echo e(asset_url(website_image($websiteDb,$section['image_id']))); ?>" alt="" loading="lazy"><?php endif; ?>
        <?php if (!empty($section['description'])): ?><p><?php echo e($section['description']); ?></p><?php endif; ?>
      </div>
      <div class="fleet-header-actions">
        <a class="text-action" href="<?php echo e(website_link($section['url'] ?? '','fleet.php')); ?>"><?php echo e(($section['cta'] ?? '') ?: 'View all vehicles'); ?> <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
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

<?php $sectionHtml['fleet']=ob_get_clean(); endif; ?>
<?php if (isset($sections['services'])): $section=$sections['services']; ob_start(); ?>
<section class="home-section" aria-labelledby="services-title">
  <div class="site-shell">
    <div class="section-heading">
      <div>
        <p class="section-kicker"><?php echo e($section['kicker'] ?? ''); ?></p>
        <h2 id="services-title"><?php echo e($section['title']); ?></h2>
        <?php if (!empty($section['image_id'])): ?><img class="cms-section-image" src="<?php echo e(asset_url(website_image($websiteDb,$section['image_id']))); ?>" alt="" loading="lazy"><?php endif; ?>
        <?php if (!empty($section['description'])): ?><p><?php echo e($section['description']); ?></p><?php endif; ?>
      </div>
      <a class="text-action" href="<?php echo e(website_link($section['url'] ?? '','services.php')); ?>"><?php echo e(($section['cta'] ?? '') ?: 'All services'); ?> <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
    </div>
    <div class="service-grid">
      <?php foreach ($services as $srv): ?>
        <?php if (!in_array($srv['key'], $site['enabled_services'], true)) continue; ?>
        <article class="service-card scroll-reveal" data-service="<?php echo e($srv['key']); ?>">
          <div class="service-icon-wrap"><i data-lucide="<?php echo e($srv['icon']); ?>" aria-hidden="true"></i></div>
          <h3><?php echo e($srv['title']); ?></h3>
          <p><span class="desktop-copy"><?php echo e($srv['short_desc']); ?></span><span class="mobile-copy"><?php echo e($srv['short_desc']); ?></span></p>
          <div class="service-actions">
            <a class="text-action" href="<?php echo e(page_url('index.php?service=' . urlencode($srv['key']) . '#booking-widget')); ?>" data-select-service="<?php echo e($srv['key']); ?>"><?php echo e($srv['cta'] ?: 'Book'); ?> <i data-lucide="arrow-right" aria-hidden="true"></i></a>
            <a href="<?php echo e(page_url($srv['url'])); ?>">Details</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php $sectionHtml['services']=ob_get_clean(); endif; ?>
<?php if (isset($sections['packages']) && $rental_packages && in_array('hourly_rental',$site['enabled_services'],true)): $section=$sections['packages']; ob_start(); ?>
<section class="home-section home-section-mist" aria-labelledby="packages-title">
  <div class="site-shell">
    <div class="section-heading">
      <div>
        <p class="section-kicker"><?php echo e($section['kicker'] ?? ''); ?></p>
        <h2 id="packages-title"><?php echo e($section['title']); ?></h2>
        <?php if (!empty($section['image_id'])): ?><img class="cms-section-image" src="<?php echo e(asset_url(website_image($websiteDb,$section['image_id']))); ?>" alt="" loading="lazy"><?php endif; ?>
        <?php if (!empty($section['description'])): ?><p><?php echo e($section['description']); ?></p><?php endif; ?>
      </div>
      <a class="text-action" href="<?php echo e(website_link($section['url'] ?? '','local-rental.php')); ?>"><?php echo e(($section['cta'] ?? '') ?: 'Explore rentals'); ?> <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
    </div>
    <div class="packages-grid">
      <?php foreach ($rental_packages as $pkg):
        $pkg_hours = (string)($pkg['included_minutes'] / 60);
        if (strpos($pkg_hours, '.') !== false) {
            $pkg_hours = rtrim(rtrim($pkg_hours, '0'), '.');
        }
        $pkg_km = (string)$pkg['included_km'];
        if (strpos($pkg_km, '.') !== false) {
            $pkg_km = rtrim(rtrim($pkg_km, '0'), '.');
        }
        $pkg_fare = (float)($pkg['starting_fare'] ?? 0);
        $pkg_extra_km = (float)($pkg['extra_km_rate'] ?? 0);
        $pkg_extra_hr = (float)($pkg['extra_hour_rate'] ?? 0);
        $pkg_inclusions = !empty($pkg['inclusions']) ? array_slice($pkg['inclusions'], 0, 3) : [];
        $pkg_exclusions = !empty($pkg['exclusions']) ? array_slice($pkg['exclusions'], 0, 3) : [];
        $pkg_currency = $site['currency_symbol'] ?? ($site['currency_code'] ?? 'INR') . ' ';
        $pkg_fmt = function (float $val) use ($pkg_currency): string {
            $num = fmod($val, 1.0) == 0.0 ? number_format($val, 0) : number_format($val, 2);
            return $pkg_currency . $num;
        };
      ?>
        <article class="package-card scroll-reveal">
          <div>
            <span class="package-badge">
              <i data-lucide="clock" aria-hidden="true"></i>
              <?php echo e($pkg_hours . ' Hours'); ?>
            </span>
            <h3><?php echo e($pkg['name']); ?></h3>
            <?php if (!empty($pkg['city_name']) || !empty($pkg['category_name'])): ?>
              <div class="package-meta">
                <?php if (!empty($pkg['city_name'])): ?>
                  <span><i data-lucide="map-pin" aria-hidden="true"></i><?php echo e($pkg['city_name']); ?></span>
                <?php endif; ?>
                <?php if (!empty($pkg['category_name'])): ?>
                  <span><i data-lucide="car" aria-hidden="true"></i><?php echo e($pkg['category_name']); ?></span>
                <?php endif; ?>
              </div>
            <?php endif; ?>
            <?php if ($pkg_fare > 0): ?>
              <div class="package-fare">
                <small>Starting fare</small>
                <strong><?php echo e($pkg_fmt($pkg_fare)); ?></strong>
              </div>
            <?php endif; ?>
            <div class="package-specs">
              <span><i data-lucide="clock" aria-hidden="true"></i><?php echo e($pkg_hours . ' Hours included'); ?></span>
              <span><i data-lucide="route" aria-hidden="true"></i><?php echo e($pkg_km . ' km included'); ?></span>
            </div>
            <?php if ($pkg_extra_km > 0 || $pkg_extra_hr > 0): ?>
              <div class="package-prices">
                <?php if ($pkg_extra_km > 0): ?>
                  <div><span>Extra km</span><strong><?php echo e($pkg_fmt($pkg_extra_km) . '/km'); ?></strong></div>
                <?php endif; ?>
                <?php if ($pkg_extra_hr > 0): ?>
                  <div><span>Extra hour</span><strong><?php echo e($pkg_fmt($pkg_extra_hr) . '/hr'); ?></strong></div>
                <?php endif; ?>
              </div>
            <?php endif; ?>
            <?php if ($pkg_inclusions || $pkg_exclusions): ?>
              <div class="package-terms">
                <?php if ($pkg_inclusions): ?>
                  <span><strong>Included:</strong> <?php echo e(implode(', ', $pkg_inclusions)); ?></span>
                <?php endif; ?>
                <?php if ($pkg_exclusions): ?>
                  <span><strong>Excluded:</strong> <?php echo e(implode(', ', $pkg_exclusions)); ?></span>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>
          <div>
            <a href="<?php echo e(page_url('local-rental.php#booking-widget')); ?>" class="btn-primary w-full">
              Check Package Fares <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i>
            </a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <p class="section-note">Extra hours, extra kilometers, parking, and toll charges are billed separately as applicable and shown in your fare breakdown before booking.</p>
  </div>
</section>

<?php $sectionHtml['packages']=ob_get_clean(); endif; ?>
<?php if (isset($sections['benefits']) && $why_choose_us): $section=$sections['benefits']; ob_start(); ?>
<section class="home-section benefits-section" aria-labelledby="benefits-title">
  <div class="site-shell benefits-grid">
    <div class="benefits-intro">
      <p class="section-kicker"><?php echo e($section['kicker'] ?? ''); ?></p>
      <h2 id="benefits-title"><?php echo e($section['title']); ?></h2>
        <?php if (!empty($section['image_id'])): ?><img class="cms-section-image" src="<?php echo e(asset_url(website_image($websiteDb,$section['image_id']))); ?>" alt="" loading="lazy"><?php endif; ?>
        <?php if (!empty($section['description'])): ?><p><?php echo e($section['description']); ?></p><?php endif; ?>
      <a href="<?php echo e(website_link($section['url'] ?? '','#booking-widget')); ?>" class="btn-accent"><?php echo e(($section['cta'] ?? '') ?: 'Plan your trip'); ?> <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i></a>
    </div>
    <div class="benefits-list">
      <?php foreach ($why_choose_us as $item): ?>
        <div class="benefit-row scroll-reveal">
          <div class="benefit-icon"><i data-lucide="<?php echo e($item['icon']); ?>" aria-hidden="true"></i></div>
          <h3><?php echo e($item['title']); ?></h3>
          <p><?php echo e($item['description']); ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php $sectionHtml['benefits']=ob_get_clean(); endif; ?>
<?php if (isset($sections['journey'])): $section=$sections['journey']; ob_start(); ?>
<section class="home-section" aria-labelledby="journey-title">
  <div class="site-shell">
    <div class="section-heading">
      <div>
        <p class="section-kicker"><?php echo e($section['kicker'] ?? ''); ?></p>
        <h2 id="journey-title"><?php echo e($section['title']); ?></h2>
        <?php if (!empty($section['image_id'])): ?><img class="cms-section-image" src="<?php echo e(asset_url(website_image($websiteDb,$section['image_id']))); ?>" alt="" loading="lazy"><?php endif; ?>
        <?php if (!empty($section['description'])): ?><p><?php echo e($section['description']); ?></p><?php endif; ?>
      </div>
      <a href="<?php echo e(website_link($section['url'] ?? '','#booking-widget')); ?>" class="text-action"><?php echo e(($section['cta'] ?? '') ?: 'Start booking'); ?> <i data-lucide="arrow-right" aria-hidden="true"></i></a>
    </div>
    <div class="booking-journey" data-motion-zone>
      <div class="journey-road" aria-hidden="true">
        <div class="journey-lanes"></div>
        <span class="journey-car">
          <img src="<?php echo e(asset_url('assets/images/icons/journey-sedan.webp')); ?>" alt="" width="224" height="94" loading="lazy" decoding="async">
        </span>
      </div>
      <ol class="journey-steps">
        <?php foreach (preg_split('/\R/u',$section['items'] ?? '',-1,PREG_SPLIT_NO_EMPTY) as $index=>$entry):
            [$title,$description,$icon]=array_pad(array_map('trim',explode('|',$entry)),3,''); ?>
          <li class="journey-step">
            <div class="journey-marker"><i data-lucide="<?php echo e($icon ?: 'info'); ?>" aria-hidden="true"></i></div>
            <div>
              <p class="section-kicker">Step <?php echo $index+1; ?></p>
              <h3><?php echo e($title); ?></h3>
              <p><?php echo e($description); ?></p>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
  </div>
</section>

<?php $sectionHtml['journey']=ob_get_clean(); endif; ?>
<?php if (isset($sections['occasions']) && $occasions): $section=$sections['occasions']; ob_start(); ?>
<section class="home-section home-section-alt" aria-labelledby="occasions-title">
  <div class="site-shell">
    <div class="section-heading">
      <div>
        <p class="section-kicker"><?php echo e($section['kicker'] ?? ''); ?></p>
        <h2 id="occasions-title"><?php echo e($section['title']); ?></h2>
        <?php if (!empty($section['image_id'])): ?><img class="cms-section-image" src="<?php echo e(asset_url(website_image($websiteDb,$section['image_id']))); ?>" alt="" loading="lazy"><?php endif; ?>
        <?php if (!empty($section['description'])): ?><p><?php echo e($section['description']); ?></p><?php endif; ?>
      </div>
    </div>
    <div class="occasions-grid">
      <?php foreach ($occasions as $occ): ?>
        <article class="occasion-card scroll-reveal">
          <span class="occasion-icon"><i data-lucide="<?php echo e($occ['icon']); ?>" aria-hidden="true"></i></span>
          <?php if (!empty($occ['image_id'])): ?><img src="<?php echo e(asset_url(website_image($websiteDb,$occ['image_id']))); ?>" alt="" loading="lazy"><?php endif; ?>
          <h3><?php echo e($occ['title']); ?></h3>
          <p><?php echo e($occ['description']); ?></p>
          <?php if (!empty($occ['cta']) && !empty($occ['url'])): ?><a class="text-action" href="<?php echo e(website_link($occ['url'])); ?>"><?php echo e($occ['cta']); ?></a><?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php $sectionHtml['occasions']=ob_get_clean(); endif; ?>
<?php if (isset($sections['travel'])): $section=$sections['travel']; ob_start(); ?>
<section class="home-section" aria-labelledby="travel-title">
  <div class="site-shell">
    <div class="section-heading">
      <div>
        <p class="section-kicker"><?php echo e($section['kicker'] ?? ''); ?></p>
        <h2 id="travel-title"><?php echo e($section['title']); ?></h2>
        <?php if (!empty($section['image_id'])): ?><img class="cms-section-image" src="<?php echo e(asset_url(website_image($websiteDb,$section['image_id']))); ?>" alt="" loading="lazy"><?php endif; ?>
        <?php if (!empty($section['description'])): ?><p><?php echo e($section['description']); ?></p><?php endif; ?>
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
              <p><?php echo e($srv['short_desc']); ?></p>
              <a class="text-action" href="<?php echo e(page_url($srv['url'])); ?>">Explore <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <?php foreach ($destinations as $destination): ?>
        <article class="travel-story scroll-reveal">
          <?php if ($destination['image_id']): ?><img src="<?php echo e(asset_url('catalog-image.php?type=destination&id='.$destination['id'])); ?>" alt="" loading="lazy"><?php endif; ?>
          <div><h3><?php echo e($destination['title']); ?></h3><p><?php echo e($destination['description']); ?></p>
            <a class="text-action" href="<?php echo e(page_url('contact.php')); ?>">Enquire</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php $sectionHtml['travel']=ob_get_clean(); endif; ?>
<?php if (isset($sections['reviews']) && $testimonials): $section=$sections['reviews']; ob_start(); ?>
<?php if (!empty($testimonials)): ?>
<section class="home-section home-section-alt">
  <div class="site-shell">
    <div class="section-heading"><div><h2><?php echo e($section['title']); ?></h2>
        <?php if (!empty($section['image_id'])): ?><img class="cms-section-image" src="<?php echo e(asset_url(website_image($websiteDb,$section['image_id']))); ?>" alt="" loading="lazy"><?php endif; ?>
        <?php if (!empty($section['description'])): ?><p><?php echo e($section['description']); ?></p><?php endif; ?></div></div>
    <div class="swiper testimonials-swiper">
      <div class="swiper-wrapper">
        <?php foreach ($testimonials as $review): ?>
          <blockquote class="swiper-slide p-6 rounded-2xl bg-white border border-slate-200">
            <?php if (!empty($review['image_id'])): ?><img src="<?php echo e(asset_url(website_image($websiteDb,$review['image_id']))); ?>" alt="" loading="lazy" width="64" height="64"><?php endif; ?>
            <p class="text-sm text-slate-700 leading-relaxed">“<?php echo e($review['description']); ?>”</p>
            <footer class="mt-3 text-xs font-bold text-slate-900"><?php echo e($review['title']); ?> · <?php echo e($review['rating'].'/5 · '.$review['review_date'].($review['source']==='testimonial' ? ' · Testimonial' : '')); ?></footer>
          </blockquote>
        <?php endforeach; ?>
      </div>
      <div class="swiper-pagination"></div>
    </div>
  </div>
</section>
<?php endif; ?>

<?php $sectionHtml['reviews']=ob_get_clean(); endif; ?>
<?php if (isset($sections['coverage']) && $coverage_cities): $section=$sections['coverage']; ob_start(); ?>
<section class="home-section home-section-mist" aria-labelledby="coverage-title">
  <div class="site-shell">
    <div class="section-heading">
      <div>
        <p class="section-kicker"><?php echo e($section['kicker'] ?? ''); ?></p>
        <h2 id="coverage-title"><?php echo e($section['title']); ?></h2>
        <?php if (!empty($section['image_id'])): ?><img class="cms-section-image" src="<?php echo e(asset_url(website_image($websiteDb,$section['image_id']))); ?>" alt="" loading="lazy"><?php endif; ?>
        <?php if (!empty($section['description'])): ?><p><?php echo e($section['description']); ?></p><?php endif; ?>
      </div>
    </div>
    <div class="coverage-chips">
      <?php foreach ($coverage_cities as $city): ?>
        <a href="<?php echo e(page_url('index.php?service='.$city['mode'].'&'.(in_array($city['mode'],['one_way','round_trip'],true) ? 'from' : 'city').'=' . urlencode($city['label']) . '#booking-widget')); ?>" class="coverage-chip">
          <i data-lucide="map-pin" aria-hidden="true"></i>
          <span><?php echo e($city['label']); ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php $sectionHtml['coverage']=ob_get_clean(); endif; ?>
<?php if (isset($sections['faq']) && $faq_items): $section=$sections['faq']; ob_start(); ?>
<section class="home-section home-section-alt" aria-labelledby="faq-title">
  <div class="site-shell faq-layout">
    <div class="section-heading">
      <div>
        <p class="section-kicker"><?php echo e($section['kicker'] ?? ''); ?></p>
        <h2 id="faq-title"><?php echo e($section['title']); ?></h2>
        <?php if (!empty($section['image_id'])): ?><img class="cms-section-image" src="<?php echo e(asset_url(website_image($websiteDb,$section['image_id']))); ?>" alt="" loading="lazy"><?php endif; ?>
        <?php if (!empty($section['description'])): ?><p><?php echo e($section['description']); ?></p><?php endif; ?>
        <div class="faq-links">
          <a class="text-action" href="<?php echo e(website_link($section['url'] ?? '','faq.php')); ?>"><?php echo e(($section['cta'] ?? '') ?: 'View all FAQs'); ?> <i data-lucide="arrow-right" aria-hidden="true"></i></a>
          <a class="text-action" href="<?php echo e(page_url('contact.php')); ?>">Contact support <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
        </div>
      </div>
    </div>
    <?php include __DIR__ . '/includes/faq-list.php'; ?>
  </div>
</section>

<?php $sectionHtml['faq']=ob_get_clean(); endif; ?>
<?php if (isset($sections['closing'])): $section=$sections['closing']; ob_start(); ?>
<section class="closing-cta" aria-labelledby="closing-title">
  <div class="site-shell closing-layout">
    <div>
      <h2 id="closing-title"><?php echo e($section['title']); ?></h2>
        <?php if (!empty($section['image_id'])): ?><img class="cms-section-image" src="<?php echo e(asset_url(website_image($websiteDb,$section['image_id']))); ?>" alt="" loading="lazy"><?php endif; ?>
        <?php if (!empty($section['description'])): ?><p><?php echo e($section['description']); ?></p><?php endif; ?>
    </div>
    <div class="closing-actions">
      <a href="<?php echo e(website_link($section['url'] ?? '','#booking-widget')); ?>" class="btn-accent"><?php echo e(($section['cta'] ?? '') ?: 'Book a cab'); ?> <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i></a>
      <a href="tel:<?php echo e($site['phone_raw']); ?>" class="closing-secondary"><i data-lucide="phone" class="w-4 h-4" aria-hidden="true"></i> Call support</a>
      <a href="<?php echo e(whatsapp_url()); ?>" target="_blank" rel="noopener" class="closing-secondary">
        <img src="<?php echo e(asset_url('assets/images/icons/whatsapp.svg')); ?>" width="18" height="18" alt=""> WhatsApp
      </a>
    </div>
  </div>
</section>

<?php $sectionHtml['closing']=ob_get_clean(); endif; ?>
<?php foreach ($sections as $code=>$section) {echo $sectionHtml[$code] ?? '';} ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
