<?php
/**
 * Shared Site Header
 * Expects optional page variables:
 *   $page_title, $page_description, $page_keywords, $active_nav, $body_class
 */
require_once __DIR__ . '/../config/site.php';
require_once __DIR__ . '/../config/demo-data.php';

if (!headers_sent()) {
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
}

$page_title       = $page_title ?? ($site['business_name'] . ' — ' . $site['tagline']);
$page_description = $page_description ?? $site['meta_description'];
$page_keywords    = $page_keywords ?? $site['meta_keywords'];
$is_homepage      = $is_homepage ?? false;
$load_swiper      = !empty($is_homepage) || !empty($load_swiper);
$active_nav       = $active_nav ?? '';
$body_class       = $body_class ?? 'antialiased';
$current_script   = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$canonical_url    = '';
if (!empty($site['canonical_base'])) {
    $canonical_url = rtrim($site['canonical_base'], '/') . '/' . ($current_script === 'index.php' ? '' : $current_script);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title><?php echo e($page_title); ?></title>
  <meta name="description" content="<?php echo e($page_description); ?>">
  <?php if (!empty($page_keywords)): ?>
  <meta name="keywords" content="<?php echo e($page_keywords); ?>">
  <?php endif; ?>
  <?php if ($canonical_url !== ''): ?>
  <link rel="canonical" href="<?php echo e($canonical_url); ?>">
  <?php endif; ?>

  <meta property="og:title" content="<?php echo e($page_title); ?>">
  <meta property="og:description" content="<?php echo e($page_description); ?>">
  <meta property="og:type" content="website">
  <meta property="og:image" content="<?php echo e(asset_url($site['og_image'])); ?>">

  <link rel="icon" type="image/svg+xml" href="<?php echo e(asset_url($site['favicon'])); ?>">

  <!-- Local Fonts (Zero CDN) -->
  <link rel="stylesheet" href="<?php echo e(asset_url('assets/fonts/fonts.css')); ?>">

  <!-- Local Vendor Styles -->
  <?php if ($load_swiper): ?>
  <link rel="stylesheet" href="<?php echo e(asset_url('assets/vendor/swiper/swiper-bundle.min.css')); ?>">
  <?php endif; ?>
  <link rel="stylesheet" href="<?php echo e(asset_url('assets/vendor/tailwind/tailwind.min.css')); ?>">

  <!-- White-Label Brand Variables -->
  <style>
    :root {
      --brand-primary: <?php echo e($site['colors']['primary']); ?>;
      --brand-secondary: <?php echo e($site['colors']['secondary']); ?>;
      --brand-accent: <?php echo e($site['colors']['accent']); ?>;
      --brand-accent-hover: <?php echo e($site['colors']['accent_hover']); ?>;
      --brand-surface: <?php echo e($site['colors']['surface']); ?>;
      --brand-text: <?php echo e($site['colors']['text']); ?>;
      --brand-muted: <?php echo e($site['colors']['muted']); ?>;
    }
  </style>

  <!-- VeloCab Design System -->
  <link rel="stylesheet" href="<?php echo e(asset_url('assets/css/theme.css')); ?>">
  <link rel="stylesheet" href="<?php echo e(asset_url('assets/css/sections.css')); ?>">
</head>
<body class="<?php echo e($body_class); ?>">

  <a href="#main-content" class="skip-link">Skip to content</a>

  <!-- Top Utility Bar -->
  <div class="topbar">
    <div class="site-shell topbar-inner">
      <div class="topbar-left">
        <a href="tel:<?php echo e($site['phone_raw']); ?>">
          <i data-lucide="phone" aria-hidden="true"></i>
          <span><?php echo e($site['phone_display']); ?></span>
        </a>
        <?php if (!empty($site['demo_mode'])): ?>
        <span class="topbar-demo">
          <i data-lucide="info" aria-hidden="true"></i>
          Demo mode
        </span>
        <?php endif; ?>
      </div>
      <div class="topbar-right">
        <a href="<?php echo e(page_url('track-booking.php')); ?>">
          <i data-lucide="route" aria-hidden="true"></i>
          <span>Track Booking</span>
        </a>
        <a href="<?php echo e(page_url('faq.php')); ?>" class="hidden sm:inline-flex">
          <span>Help &amp; FAQ</span>
        </a>
      </div>
    </div>
  </div>

  <!-- Sticky Navigation Header -->
  <header id="site-header" class="site-header">
    <div class="site-shell header-inner">
      <a href="<?php echo e(page_url('index.php')); ?>" class="brand-link" aria-label="<?php echo e($site['business_name']); ?> Home">
        <img src="<?php echo e(asset_url($site['logo_dark'])); ?>" alt="<?php echo e($site['business_name']); ?>">
      </a>

      <nav class="desktop-nav" aria-label="Main navigation">
        <?php foreach ($nav_items as $item): ?>
          <?php $isActive = ($active_nav === $item['slug']); ?>
          <?php if (!empty($item['dropdown'])): ?>
            <div class="nav-dropdown">
              <a href="<?php echo e(page_url($item['url'])); ?>" <?php if ($isActive): ?>aria-current="true"<?php endif; ?>
                 class="nav-link<?php echo $isActive ? ' is-active' : ''; ?>">
                <?php echo e($item['label']); ?>
                <i data-lucide="chevron-down" aria-hidden="true"></i>
              </a>
              <div class="nav-dropdown-menu">
                <div class="nav-dropdown-panel">
                  <?php foreach ($services as $srv): ?>
                    <?php if (in_array($srv['key'], $site['enabled_services'], true)): ?>
                    <a href="<?php echo e(page_url($srv['url'])); ?>" class="nav-dropdown-item">
                      <span class="nav-dropdown-icon">
                        <i data-lucide="<?php echo e($srv['icon']); ?>" aria-hidden="true"></i>
                      </span>
                      <span>
                        <span class="nav-dropdown-title"><?php echo e($srv['title']); ?></span>
                        <span class="nav-dropdown-desc"><?php echo e($srv['short_desc']); ?></span>
                      </span>
                    </a>
                    <?php endif; ?>
                  <?php endforeach; ?>
                  <div class="nav-dropdown-footer">
                    <a href="<?php echo e(page_url('services.php')); ?>">
                      <span>Explore all services</span>
                      <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i>
                    </a>
                  </div>
                </div>
              </div>
            </div>
          <?php else: ?>
            <a href="<?php echo e(page_url($item['url'])); ?>" <?php if ($isActive): ?>aria-current="true"<?php endif; ?>
               class="nav-link<?php echo $isActive ? ' is-active' : ''; ?>">
              <?php echo e($item['label']); ?>
            </a>
          <?php endif; ?>
        <?php endforeach; ?>
      </nav>

      <div class="header-actions">
        <a href="tel:<?php echo e($site['phone_raw']); ?>" class="header-icon-btn" aria-label="Call customer support">
          <i data-lucide="phone" aria-hidden="true"></i>
        </a>
        <a href="<?php echo e(page_url('index.php#booking-widget')); ?>" class="btn-accent header-book-btn">
          <span>Book Now</span>
          <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i>
        </a>
        <button type="button" id="mobile-menu-toggle" class="header-icon-btn" aria-label="Open menu" aria-expanded="false" aria-controls="mobile-drawer">
          <i data-lucide="menu" aria-hidden="true"></i>
        </button>
      </div>
    </div>
  </header>

  <!-- Mobile Slide-Over Navigation Drawer -->
  <div id="mobile-drawer" role="dialog" aria-modal="true" aria-label="Mobile Navigation" inert>
    <div id="mobile-drawer-backdrop"></div>
    <div class="drawer-panel">
      <div class="drawer-header">
        <img src="<?php echo e(asset_url($site['logo_dark'])); ?>" alt="<?php echo e($site['business_name']); ?>">
        <button type="button" id="mobile-menu-close" class="drawer-close" aria-label="Close menu">
          <i data-lucide="x" class="w-5 h-5" aria-hidden="true"></i>
        </button>
      </div>
      <div class="drawer-links">
        <a href="<?php echo e(page_url('index.php')); ?>" class="drawer-nav-item<?php echo $active_nav === 'home' ? ' is-active' : ''; ?>" <?php if ($active_nav === 'home'): ?>aria-current="page"<?php endif; ?>>
          <i data-lucide="home" aria-hidden="true"></i><span>Home</span>
        </a>
        <div>
          <button type="button" class="mobile-services-toggle drawer-nav-item<?php echo $active_nav === 'services' ? ' is-active' : ''; ?>" aria-expanded="<?php echo $active_nav === 'services' ? 'true' : 'false'; ?>" aria-controls="mobile-services-list">
            <span class="inline-flex items-center gap-2.5"><i data-lucide="layers" aria-hidden="true"></i><span>Services</span></span>
            <i data-lucide="chevron-down" aria-hidden="true"></i>
          </button>
          <div id="mobile-services-list" class="mobile-services-list<?php echo $active_nav === 'services' ? '' : ' hidden'; ?>">
            <a href="<?php echo e(page_url('services.php')); ?>">All Services</a>
            <?php foreach ($services as $srv): ?>
              <?php if (in_array($srv['key'], $site['enabled_services'], true)): ?>
              <a href="<?php echo e(page_url($srv['url'])); ?>"><?php echo e($srv['title']); ?></a>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </div>
        <a href="<?php echo e(page_url('fleet.php')); ?>" class="drawer-nav-item<?php echo $active_nav === 'fleet' ? ' is-active' : ''; ?>"><i data-lucide="car-front" aria-hidden="true"></i><span>Our Fleet</span></a>
        <a href="<?php echo e(page_url('routes.php')); ?>" class="drawer-nav-item<?php echo $active_nav === 'routes' ? ' is-active' : ''; ?>"><i data-lucide="map" aria-hidden="true"></i><span>Popular Routes</span></a>
        <a href="<?php echo e(page_url('track-booking.php')); ?>" class="drawer-nav-item<?php echo $active_nav === 'track' ? ' is-active' : ''; ?>"><i data-lucide="route" aria-hidden="true"></i><span>Track Booking</span></a>
        <a href="<?php echo e(page_url('about.php')); ?>" class="drawer-nav-item<?php echo $active_nav === 'about' ? ' is-active' : ''; ?>"><i data-lucide="info" aria-hidden="true"></i><span>About Us</span></a>
        <a href="<?php echo e(page_url('faq.php')); ?>" class="drawer-nav-item<?php echo $active_nav === 'faq' ? ' is-active' : ''; ?>"><i data-lucide="help-circle" aria-hidden="true"></i><span>FAQ</span></a>
        <a href="<?php echo e(page_url('contact.php')); ?>" class="drawer-nav-item<?php echo $active_nav === 'contact' ? ' is-active' : ''; ?>"><i data-lucide="headphones" aria-hidden="true"></i><span>Contact Us</span></a>
      </div>
      <div class="drawer-actions">
        <a href="<?php echo e(page_url('index.php#booking-widget')); ?>" class="btn-accent w-full">
          <span>Book a Cab</span>
          <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i>
        </a>
        <div class="drawer-contact-grid">
          <a href="tel:<?php echo e($site['phone_raw']); ?>" class="drawer-call-btn">
            <i data-lucide="phone" class="w-4 h-4" aria-hidden="true"></i> Call
          </a>
          <a href="<?php echo e(whatsapp_url()); ?>" target="_blank" rel="noopener" class="drawer-wa-btn">
            <img src="<?php echo e(asset_url('assets/images/icons/whatsapp-glyph.svg')); ?>" alt="WhatsApp"> WhatsApp
          </a>
        </div>
      </div>
    </div>
  </div>

  <main id="main-content" tabindex="-1" class="min-h-[60vh]" data-page="<?php echo e($current_script); ?>">
