<?php
/**
 * Shared Site Header
 * Expects optional page variables:
 *   $page_title, $page_description, $page_keywords, $active_nav, $body_class
 */
require_once __DIR__ . '/../config/site.php';
require __DIR__ . '/website-content.php';

if (!headers_sent()) {
    $privatePage = in_array($current_script,['booking.php','booking-confirmation.php','search-results.php','track-booking.php','quotation.php'],true);
    header('Cache-Control: '.($privatePage ? 'no-store, private' : 'no-cache, must-revalidate'));
    if ($privatePage) {header('Referrer-Policy: no-referrer');}
    header('Pragma: no-cache');
}

$page_title       = ($metaContent['seo_title'] ?? '') ?: (!empty($is_homepage) && !empty($site['seo_title']) ? $site['seo_title'] : ($page_title ?? ($site['business_name'] . ' — ' . $site['tagline'])));
$page_description = ($metaContent['meta'] ?? '') ?: ($page_description ?? $site['meta_description']);
$page_keywords    = $page_keywords ?? $site['meta_keywords'];
$is_homepage      = $is_homepage ?? false;
$load_swiper      = !empty($is_homepage) || !empty($load_swiper);
$active_nav       = $active_nav ?? '';
$body_class       = $body_class ?? 'antialiased';

$publicIndex = !empty($canonicalDetail) || in_array($cms_page_code ?? $current_script,array_keys(cms_internal_pages()),true)
    && $current_script!=='track-booking.php' && (!isset($cms_page_code) || $pageContent);
$robots = $publicIndex ? (($metaContent['robots'] ?? '') ?: ($site['robots'] ?? 'index,follow')) : 'noindex,nofollow';
$canonical_url = '';
$baseUrl = rtrim($site['canonical_base'],'/');
if ($baseUrl!=='' && $publicIndex) {
    $canonical_url=$baseUrl.'/'.($canonicalDetail ?? (($cms_page_code ?? $current_script)==='index.php' ? '' : ($cms_page_code ?? $current_script)));
}
$ogPath = website_image($websiteDb,$metaContent['social_id'] ?? null,$site['og_image']);
$sharingImage = $baseUrl ? $baseUrl.'/'.ltrim($ogPath,'/') : asset_url($ogPath);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title><?php echo e($page_title); ?></title>
  <meta name="robots" content="<?php echo e($robots); ?>">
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
  <meta property="og:image" content="<?php echo e($sharingImage); ?>">

  <link rel="icon" href="<?php echo e(asset_url($site['favicon'])); ?>">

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
        <?php if (!empty($layoutContent['announcement'])): ?><span class="topbar-demo"><?php echo e($layoutContent['announcement']); ?></span><?php endif; ?>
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
        <?php foreach ($menuGroups['header'] as $item):
            $isActive = $item['nav_key']!=='' && $active_nav===$item['nav_key'];
            $children = $menuChildren[$item['id']] ?? [];
            $serviceMenu = $item['code']==='header-services';
        ?>
          <?php if ($serviceMenu || $children): ?><div class="nav-dropdown"><?php endif; ?>
          <a href="<?php echo e($item['href']); ?>" class="nav-link<?php echo $isActive ? ' is-active' : ''; ?>"
            <?php if ($isActive): ?>aria-current="page"<?php endif; ?> <?php echo $item['new_tab']==='yes' ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>>
            <?php echo e($item['title']); ?> <?php if ($serviceMenu || $children): ?><i data-lucide="chevron-down" aria-hidden="true"></i><?php endif; ?>
          </a>
          <?php if ($serviceMenu || $children): ?>
            <div class="nav-dropdown-menu"><div class="nav-dropdown-panel">
              <?php if ($serviceMenu): foreach ($services as $srv): if (!in_array($srv['key'],$site['enabled_services'],true)) {continue;} ?>
                <a href="<?php echo e(page_url($srv['url'])); ?>" class="nav-dropdown-item">
                  <span class="nav-dropdown-icon"><i data-lucide="<?php echo e($srv['icon']); ?>" aria-hidden="true"></i></span>
                  <span><span class="nav-dropdown-title"><?php echo e($srv['title']); ?></span><span class="nav-dropdown-desc"><?php echo e($srv['short_desc']); ?></span></span>
                </a>
              <?php endforeach; endif; ?>
              <?php foreach ($children as $child): ?><a class="nav-dropdown-item" href="<?php echo e($child['href']); ?>" <?php echo $child['new_tab']==='yes' ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo e($child['title']); ?></a><?php endforeach; ?>
              <?php if ($serviceMenu): ?><div class="nav-dropdown-footer"><a href="<?php echo e($item['href']); ?>">View all services</a></div><?php endif; ?>
            </div></div></div>
          <?php endif; ?>
        <?php endforeach; ?>
      </nav>

      <div class="header-actions">
        <a href="tel:<?php echo e($site['phone_raw']); ?>" class="header-icon-btn" aria-label="<?php echo e(($layoutContent['support_label'] ?? '') ?: 'Call customer support'); ?>">
          <i data-lucide="phone" aria-hidden="true"></i>
        </a>
        <a href="<?php echo e(page_url('index.php#booking-widget')); ?>" class="btn-accent header-book-btn">
          <span><?php echo e(($layoutContent['desktop_book_label'] ?? '') ?: 'Book Now'); ?></span>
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
        <?php $navIcons = ['home'=>'home','services'=>'layers','fleet'=>'car-front','routes'=>'map','about'=>'info','contact'=>'headphones','faq'=>'help-circle','track'=>'route']; ?>
        <?php foreach ($menuGroups['header'] as $item):
          $key = $item['nav_key'];
          $current = $key!=='' && $active_nav===$key;
          if ($item['code']==='header-services'): ?>
          <div>
            <button type="button" class="mobile-services-toggle drawer-nav-item<?php echo $current ? ' is-active' : ''; ?>" aria-expanded="<?php echo $current ? 'true' : 'false'; ?>" aria-controls="mobile-services-list">
              <span class="inline-flex items-center gap-2.5"><i data-lucide="layers" aria-hidden="true"></i><span><?php echo e($item['title']); ?></span></span>
              <i data-lucide="chevron-down" aria-hidden="true"></i>
            </button>
            <div id="mobile-services-list" class="mobile-services-list<?php echo $current ? '' : ' hidden'; ?>">
              <a href="<?php echo e($item['href']); ?>">All Services</a>
              <?php foreach ($services as $srv): if (in_array($srv['key'],$site['enabled_services'],true)): ?>
                <a href="<?php echo e(page_url($srv['url'])); ?>"><?php echo e($srv['title']); ?></a>
              <?php endif; endforeach; ?>
              <?php foreach ($menuChildren[$item['id']] ?? [] as $child): ?><a href="<?php echo e($child['href']); ?>" <?php echo $child['new_tab']==='yes' ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo e($child['title']); ?></a><?php endforeach; ?>
            </div>
          </div>
          <?php else: ?>
            <a href="<?php echo e($item['href']); ?>" class="drawer-nav-item<?php echo $current ? ' is-active' : ''; ?>" <?php echo $item['new_tab']==='yes' ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>>
              <i data-lucide="<?php echo e($navIcons[$key] ?? 'info'); ?>" aria-hidden="true"></i><span><?php echo e($item['title']); ?></span>
            </a>
            <?php foreach ($menuChildren[$item['id']] ?? [] as $child): ?><a class="drawer-nav-item" href="<?php echo e($child['href']); ?>" <?php echo $child['new_tab']==='yes' ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo e($child['title']); ?></a><?php endforeach; ?>
          <?php endif; ?>
        <?php endforeach; ?>
        <?php foreach (['track-booking.php'=>'Track Booking','faq.php'=>'FAQ'] as $drawerRoute=>$label): ?>
          <?php if (!in_array(page_url($drawerRoute),array_column($menuGroups['header'],'href'),true)): ?>
            <a href="<?php echo e(page_url($drawerRoute)); ?>" class="drawer-nav-item"><i data-lucide="<?php echo e($navIcons[$navKeys[$drawerRoute]]); ?>" aria-hidden="true"></i><span><?php echo e($label); ?></span></a>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
      <div class="drawer-actions">
        <a href="<?php echo e(page_url('index.php#booking-widget')); ?>" class="btn-accent w-full">
          <span><?php echo e(($layoutContent['book_label'] ?? '') ?: 'Book a Cab'); ?></span>
          <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i>
        </a>
        <div class="drawer-contact-grid">
          <a href="tel:<?php echo e($site['phone_raw']); ?>" class="drawer-call-btn">
            <i data-lucide="phone" class="w-4 h-4" aria-hidden="true"></i> <?php echo e(($layoutContent['support_label'] ?? '') ?: 'Call'); ?>
          </a>
          <a href="<?php echo e(whatsapp_url()); ?>" target="_blank" rel="noopener" class="drawer-wa-btn">
            <img src="<?php echo e(asset_url('assets/images/icons/whatsapp-glyph.svg')); ?>" alt="WhatsApp"> WhatsApp
          </a>
        </div>
      </div>
    </div>
  </div>

  <main id="main-content" tabindex="-1" class="min-h-[60vh]" data-page="<?php echo e($current_script); ?>">
