<?php
/**
 * Shared Site Header (Phase 1.1 Enhanced)
 * Expects optional page variables:
 *   $page_title, $page_description, $page_keywords, $active_nav, $body_class
 */
require_once __DIR__ . '/../config/site.php';
require_once __DIR__ . '/../config/demo-data.php';

// Revalidate HTML so browsers receive current filemtime-based asset URLs.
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
    $canonical_url  = rtrim($site['canonical_base'], '/') . '/' . ($current_script === 'index.php' ? '' : $current_script);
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

  <!-- Open Graph Metadata -->
  <meta property="og:title" content="<?php echo e($page_title); ?>">
  <meta property="og:description" content="<?php echo e($page_description); ?>">
  <meta property="og:type" content="website">
  <meta property="og:image" content="<?php echo e(asset_url($site['og_image'])); ?>">

  <!-- Favicon -->
  <link rel="icon" type="image/svg+xml" href="<?php echo e(asset_url($site['favicon'])); ?>">

  <!-- Local Fonts (Zero CDN) -->
  <link rel="stylesheet" href="<?php echo e(asset_url('assets/fonts/fonts.css')); ?>">

  <!-- Local Vendor Styles -->
  <?php if ($load_swiper): ?>
  <link rel="stylesheet" href="<?php echo e(asset_url('assets/vendor/swiper/swiper-bundle.min.css')); ?>">
  <?php endif; ?>
  <link rel="stylesheet" href="<?php echo e(asset_url('assets/vendor/tailwind/tailwind.min.css')); ?>">

  <!-- Dynamic White-Label CSS Custom Properties -->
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

  <!-- Custom Styles -->
  <link rel="stylesheet" href="<?php echo e(asset_url('assets/css/style.css')); ?>">
  <link rel="stylesheet" href="<?php echo e(asset_url('assets/css/responsive.css')); ?>">
  <link rel="stylesheet" href="<?php echo e(asset_url('assets/css/immersive.css')); ?>">
</head>
<body class="<?php echo e($body_class . (!empty($is_homepage) ? ' home-page' : '')); ?>">

  <a href="#main-content" class="skip-link">Skip to content</a>

  <!-- Top Utility Bar -->
  <div class="topbar text-white/95 text-xs sm:text-[13px] border-b border-white/10">
    <div class="site-shell h-9 flex items-center justify-between gap-4">
      <div class="flex items-center gap-4 sm:gap-5 min-w-0">
        <a href="tel:<?php echo e($site['phone_raw']); ?>" class="inline-flex items-center gap-1.5 font-medium hover:text-amber-400 transition-colors whitespace-nowrap">
          <i data-lucide="phone" class="w-3.5 h-3.5 text-amber-400"></i>
          <span><?php echo e($site['phone_display']); ?></span>
        </a>
        <?php if (!empty($site['demo_mode'])): ?>
        <span class="hidden md:inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-500/20 text-amber-300 border border-amber-400/30 text-[11px] font-semibold">
          <i data-lucide="info" class="w-3 h-3"></i>
          Demo mode
        </span>
        <?php endif; ?>
      </div>
      <div class="flex items-center gap-4 sm:gap-5 shrink-0">
        <a href="<?php echo e(page_url('track-booking.php')); ?>" class="inline-flex items-center gap-1.5 font-medium hover:text-amber-400 transition-colors whitespace-nowrap">
          <i data-lucide="route" class="w-3.5 h-3.5 text-amber-400"></i>
          <span>Track Booking</span>
        </a>
        <a href="<?php echo e(page_url('faq.php')); ?>" class="hidden sm:inline-flex items-center gap-1 font-medium hover:text-amber-400 transition-colors whitespace-nowrap">
          <span>Help &amp; FAQ</span>
        </a>
      </div>
    </div>
  </div>

  <!-- Main Sticky Navigation -->
  <header id="site-header" class="sticky top-0 z-40 bg-white border-b border-slate-200/80">
    <div class="site-shell h-16 lg:h-[68px] flex items-center justify-between gap-4">
      <!-- Brand Logo (larger & stronger presence) -->
      <a href="<?php echo e(page_url('index.php')); ?>" class="shrink-0 flex items-center focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 rounded-lg" aria-label="<?php echo e($site['business_name']); ?> Home">
        <img src="<?php echo e(asset_url($site['logo_dark'])); ?>" alt="<?php echo e($site['business_name']); ?>" class="h-10 sm:h-11 w-auto">
      </a>

      <!-- Desktop Menu -->
      <nav class="hidden lg:flex items-center gap-1" aria-label="Main navigation">
        <?php foreach ($nav_items as $item): ?>
          <?php $isActive = ($active_nav === $item['slug']); ?>
          <?php if (!empty($item['dropdown'])): ?>
            <div class="relative nav-dropdown group">
              <a href="<?php echo e(page_url($item['url'])); ?>" <?php if ($isActive): ?>aria-current="true"<?php endif; ?>
                 class="nav-link inline-flex items-center gap-1 px-3.5 py-2.5 rounded-lg text-[15px] font-semibold transition-colors <?php echo $isActive ? 'is-active text-amber-600' : 'text-slate-700 hover:text-slate-950'; ?>">
                <?php echo e($item['label']); ?>
                <i data-lucide="chevron-down" class="w-4 h-4 transition-transform duration-200 group-hover:rotate-180"></i>
              </a>
              <div class="nav-dropdown-menu absolute left-0 top-full pt-2 w-80 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 z-50">
                <div class="bg-white rounded-2xl shadow-2xl border border-slate-200/90 p-2.5 space-y-0.5">
                  <?php foreach ($services as $srv): ?>
                    <?php if (in_array($srv['key'], $site['enabled_services'], true)): ?>
                    <a href="<?php echo e(page_url($srv['url'])); ?>" class="flex items-start gap-3 p-2.5 rounded-xl hover:bg-slate-50 transition-colors group/item">
                      <span class="w-10 h-10 rounded-xl bg-slate-100 group-hover/item:bg-amber-100 text-slate-800 flex items-center justify-center shrink-0 transition-colors">
                        <i data-lucide="<?php echo e($srv['icon']); ?>" class="w-5 h-5 text-amber-600"></i>
                      </span>
                      <span class="min-w-0">
                        <span class="block text-sm font-bold text-slate-900"><?php echo e($srv['title']); ?></span>
                        <span class="block text-xs text-slate-500 line-clamp-1 mt-0.5"><?php echo e($srv['short_desc']); ?></span>
                      </span>
                    </a>
                    <?php endif; ?>
                  <?php endforeach; ?>
                  <div class="border-t border-slate-100 mt-1.5 pt-1.5">
                    <a href="<?php echo e(page_url('services.php')); ?>" class="flex items-center justify-between px-3 py-2 rounded-lg text-xs font-bold text-amber-700 hover:bg-amber-50 transition-colors">
                      <span>Explore all services</span>
                      <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                    </a>
                  </div>
                </div>
              </div>
            </div>
          <?php else: ?>
            <a href="<?php echo e(page_url($item['url'])); ?>" <?php if ($isActive): ?>aria-current="true"<?php endif; ?>
               class="nav-link px-3.5 py-2.5 rounded-lg text-[15px] font-semibold transition-colors <?php echo $isActive ? 'is-active text-amber-600' : 'text-slate-700 hover:text-slate-950'; ?>">
              <?php echo e($item['label']); ?>
            </a>
          <?php endif; ?>
        <?php endforeach; ?>
      </nav>

      <!-- Desktop booking action and mobile actions -->
      <div class="flex items-center gap-2 shrink-0">
        <?php if (!empty($is_homepage)): ?>
        <a href="<?php echo e(whatsapp_url()); ?>" target="_blank" rel="noopener" class="mobile-header-wa lg:hidden" aria-label="Chat with us on WhatsApp">
          <img src="<?php echo e(asset_url('assets/images/icons/whatsapp.svg')); ?>" alt="WhatsApp" width="26" height="26">
        </a>
        <?php endif; ?>
        <a href="tel:<?php echo e($site['phone_raw']); ?>" class="mobile-header-call lg:hidden inline-flex items-center justify-center w-11 h-11 rounded-xl border border-slate-200 text-slate-800 hover:bg-slate-100 transition-colors" aria-label="Call customer support">
          <i data-lucide="phone" class="w-5 h-5 text-amber-600" aria-hidden="true"></i>
        </a>
        <a href="<?php echo e(page_url('index.php#booking-widget')); ?>" class="hidden sm:inline-flex items-center gap-2 btn-accent px-5 py-2.5 rounded-xl text-sm font-bold shadow-sm">
          <span>Book Now</span>
          <i data-lucide="arrow-right" class="w-4 h-4"></i>
        </a>
        <button type="button" id="mobile-menu-toggle" class="lg:hidden inline-flex items-center justify-center w-11 h-11 rounded-xl border border-slate-200 text-slate-800 hover:bg-slate-100 transition-colors" aria-label="Open menu" aria-expanded="false" aria-controls="mobile-drawer">
          <i data-lucide="menu" class="w-5 h-5"></i>
        </button>
      </div>
    </div>
  </header>

  <!-- Mobile Slide-Over Drawer (kept mounted off-screen without display:none to prevent compositor flash) -->
  <div id="mobile-drawer" class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Mobile Navigation" inert>
    <div id="mobile-drawer-backdrop" class="absolute inset-0 bg-slate-950/60"></div>
    <div class="drawer-panel relative ml-auto w-[85%] max-w-xs h-full bg-white shadow-2xl flex flex-col">
      <div class="drawer-header px-5 h-[72px] border-b border-slate-200 flex items-center justify-between">
        <img src="<?php echo e(asset_url($site['logo_dark'])); ?>" alt="<?php echo e($site['business_name']); ?>" class="h-9 w-auto">
        <button type="button" id="mobile-menu-close" class="w-9 h-9 rounded-lg border border-slate-200 flex items-center justify-center text-slate-700 hover:bg-slate-100" aria-label="Close menu">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>
      <div class="drawer-links flex-1 overflow-y-auto px-4 py-4 space-y-1">
        <a href="<?php echo e(page_url('index.php')); ?>" class="drawer-nav-item flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl text-[15px] font-semibold <?php echo $active_nav === 'home' ? 'bg-amber-50 text-amber-700' : 'text-slate-800 hover:bg-slate-100'; ?>" <?php if ($active_nav === 'home'): ?>aria-current="page"<?php endif; ?>><i data-lucide="home" class="w-4 h-4 shrink-0" aria-hidden="true"></i><span>Home</span></a>
        <div class="py-0.5">
          <button type="button" class="mobile-services-toggle drawer-nav-item w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[15px] font-semibold <?php echo $active_nav === 'services' ? 'bg-amber-50 text-amber-700' : 'text-slate-800 hover:bg-slate-100'; ?>" aria-expanded="<?php echo $active_nav === 'services' ? 'true' : 'false'; ?>" aria-controls="mobile-services-list">
            <span class="inline-flex items-center gap-2.5"><i data-lucide="layers" class="w-4 h-4 shrink-0" aria-hidden="true"></i><span>Services</span></span>
            <i data-lucide="chevron-down" class="w-4 h-4 transition-transform duration-200" aria-hidden="true"></i>
          </button>
          <div id="mobile-services-list" class="mobile-services-list <?php echo $active_nav === 'services' ? '' : 'hidden'; ?> pl-4 mt-1 space-y-0.5 border-l-2 border-slate-100 ml-5">
            <a href="<?php echo e(page_url('services.php')); ?>" <?php if ($current_script === 'services.php'): ?>aria-current="page"<?php endif; ?> class="block px-3 py-2 rounded-lg text-sm text-amber-700 font-semibold hover:bg-amber-50">All Services</a>
            <?php foreach ($services as $srv): ?>
              <?php if (in_array($srv['key'], $site['enabled_services'], true)): ?>
              <a href="<?php echo e(page_url($srv['url'])); ?>" <?php if ($current_script === $srv['url']): ?>aria-current="page"<?php endif; ?> class="block px-3 py-2 rounded-lg text-sm text-slate-600 hover:bg-slate-100"><?php echo e($srv['title']); ?></a>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </div>
        <a href="<?php echo e(page_url('fleet.php')); ?>" class="drawer-nav-item flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl text-[15px] font-semibold <?php echo $active_nav === 'fleet' ? 'bg-amber-50 text-amber-700' : 'text-slate-800 hover:bg-slate-100'; ?>" <?php if ($active_nav === 'fleet'): ?>aria-current="page"<?php endif; ?>><i data-lucide="car-front" class="w-4 h-4 shrink-0" aria-hidden="true"></i><span>Our Fleet</span></a>
        <a href="<?php echo e(page_url('routes.php')); ?>" class="drawer-nav-item flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl text-[15px] font-semibold <?php echo $active_nav === 'routes' ? 'bg-amber-50 text-amber-700' : 'text-slate-800 hover:bg-slate-100'; ?>" <?php if ($active_nav === 'routes'): ?>aria-current="page"<?php endif; ?>><i data-lucide="map" class="w-4 h-4 shrink-0" aria-hidden="true"></i><span>Popular Routes</span></a>
        <a href="<?php echo e(page_url('track-booking.php')); ?>" class="drawer-nav-item flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl text-[15px] font-semibold <?php echo $active_nav === 'track' ? 'bg-amber-50 text-amber-700' : 'text-slate-800 hover:bg-slate-100'; ?>" <?php if ($active_nav === 'track'): ?>aria-current="page"<?php endif; ?>><i data-lucide="route" class="w-4 h-4 shrink-0" aria-hidden="true"></i><span>Track Booking</span></a>
        <a href="<?php echo e(page_url('about.php')); ?>" class="drawer-nav-item flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl text-[15px] font-semibold <?php echo $active_nav === 'about' ? 'bg-amber-50 text-amber-700' : 'text-slate-800 hover:bg-slate-100'; ?>" <?php if ($active_nav === 'about'): ?>aria-current="page"<?php endif; ?>><i data-lucide="info" class="w-4 h-4 shrink-0" aria-hidden="true"></i><span>About Us</span></a>
        <a href="<?php echo e(page_url('faq.php')); ?>" class="drawer-nav-item flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl text-[15px] font-semibold <?php echo $active_nav === 'faq' ? 'bg-amber-50 text-amber-700' : 'text-slate-800 hover:bg-slate-100'; ?>" <?php if ($active_nav === 'faq'): ?>aria-current="page"<?php endif; ?>><i data-lucide="help-circle" class="w-4 h-4 shrink-0" aria-hidden="true"></i><span>FAQ</span></a>
        <a href="<?php echo e(page_url('contact.php')); ?>" class="drawer-nav-item flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl text-[15px] font-semibold <?php echo $active_nav === 'contact' ? 'bg-amber-50 text-amber-700' : 'text-slate-800 hover:bg-slate-100'; ?>" <?php if ($active_nav === 'contact'): ?>aria-current="page"<?php endif; ?>><i data-lucide="headphones" class="w-4 h-4 shrink-0" aria-hidden="true"></i><span>Contact Us</span></a>
      </div>
      <div class="drawer-actions p-4 border-t border-slate-200 space-y-2.5 bg-slate-50">
        <a href="<?php echo e(page_url('index.php#booking-widget')); ?>" class="w-full inline-flex items-center justify-center gap-2 btn-accent px-4 py-3 rounded-xl text-sm font-bold">
          <span>Book a Cab</span>
          <i data-lucide="arrow-right" class="w-4 h-4"></i>
        </a>
        <div class="grid grid-cols-2 gap-2">
          <a href="tel:<?php echo e($site['phone_raw']); ?>" class="inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-800">
            <i data-lucide="phone" class="w-3.5 h-3.5 text-amber-600"></i>
            Call
          </a>
          <a href="<?php echo e(whatsapp_url()); ?>" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl bg-[#25D366] text-xs font-bold text-white">
            <img src="<?php echo e(asset_url('assets/images/icons/whatsapp-glyph.svg')); ?>" alt="WhatsApp" class="w-4 h-4 invert brightness-0">
            WhatsApp
          </a>
        </div>
      </div>
    </div>
  </div>

  <main id="main-content" tabindex="-1" class="min-h-[60vh]" data-page="<?php echo e($current_script); ?>">
