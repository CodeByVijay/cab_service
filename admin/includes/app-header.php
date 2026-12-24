<?php
/**
 * Permanent Admin Application Shell — Header, Desktop Sidebar & Topbar
 * Reused across all future admin module pages.
 *
 * Expects optional variables:
 *   $page_title, $page_heading, $breadcrumbs, $active_menu, $active_submenu, $extra_css
 */
require_once __DIR__ . '/admin-config.php';
require_once __DIR__ . '/../../app/auth.php';

$admin_account = cab_require_admin(($active_menu ?? '') . '.' . ($active_submenu ?? '') . '.view');

if (($active_submenu ?? '') !== 'change-password') {
    require_once __DIR__ . '/../../app/data/staff-accounts.php';
    if (staff_must_change_password(cab_pdo(), (int) $admin_account['id'])) {
        header('Location: ' . admin_page_url('change-password.php?required=1'), true, 303);
        exit;
    }
}

require_once __DIR__ . '/admin-menu.php';
require_once __DIR__ . '/dashboard-data.php';

$admin_initial = mb_substr($admin_account['display_name'], 0, 1, 'UTF-8');
$admin_initial = mb_strtoupper($admin_initial, 'UTF-8');

$page_heading   = isset($page_heading) ? $page_heading : 'Business Overview';
$page_title     = isset($page_title) ? $page_title : ($page_heading . ' — ' . $admin_brand['portal_label'] . ' | ' . $admin_brand['company_name']);
$breadcrumbs    = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : ['Dashboard', 'Business Overview'];
$extra_css      = isset($extra_css) && is_array($extra_css) ? $extra_css : [];
$site_home_url  = admin_app_base_path() !== '' ? admin_app_base_path() . '/' : '/';

$unread_count = 0;
foreach ($demo_notifications as $note) {
    if (!empty($note['unread'])) {
        $unread_count++;
    }
}

// Group menus cleanly for structured sidebar presentation
$grouped_menus = [];
foreach ($admin_menus as $menu) {
    $grp = isset($menu['group']) ? $menu['group'] : 'operations';
    if (!isset($grouped_menus[$grp])) {
        $grouped_menus[$grp] = [];
    }
    $grouped_menus[$grp][] = $menu;
}

// Flatten searchable menu index for frontend-only global navigation search
$searchable_menu_index = [];
foreach ($admin_menus as $menu) {
    foreach ($menu['items'] as $sub) {
        $searchable_menu_index[] = [
            'menuId'      => $menu['id'],
            'menuLabel'   => $menu['label'],
            'itemId'      => $sub['id'],
            'itemLabel'   => $sub['label'],
            'implemented' => !empty($sub['implemented']),
            'url'         => !empty($sub['url']) ? admin_page_url($sub['url']) : '',
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="<?php echo e($admin_brand['colors']['primary']); ?>">
  <title><?php echo e($page_title); ?></title>

  <link rel="icon" type="image/svg+xml" href="<?php echo e(admin_shared_asset_url($admin_brand['favicon'])); ?>">

  <!-- Local Self-Hosted Fonts (Zero CDN) -->
  <link rel="stylesheet" href="<?php echo e(admin_shared_asset_url('assets/fonts/fonts.css')); ?>">

  <!-- Local Compiled Tailwind Utilities (Zero CDN) -->
  <link rel="stylesheet" href="<?php echo e(admin_shared_asset_url('assets/vendor/tailwind/tailwind.min.css')); ?>">

  <!-- White-Label Admin Brand Variables -->
  <style>
    :root {
      --adm-primary: <?php echo e($admin_brand['colors']['primary']); ?>;
      --adm-secondary: <?php echo e($admin_brand['colors']['secondary']); ?>;
      --adm-accent: <?php echo e($admin_brand['colors']['accent']); ?>;
      --adm-accent-hover: <?php echo e($admin_brand['colors']['accent_hover']); ?>;
      --adm-canvas: <?php echo e($admin_brand['colors']['canvas']); ?>;
      --adm-surface: <?php echo e($admin_brand['colors']['surface']); ?>;
      --adm-text: <?php echo e($admin_brand['colors']['text']); ?>;
      --adm-muted: <?php echo e($admin_brand['colors']['muted']); ?>;
      --adm-gradient-brand: <?php echo $admin_brand['gradients']['brand']; ?>;
      --adm-gradient-accent: <?php echo $admin_brand['gradients']['accent']; ?>;
    }
  </style>

  <!-- Admin Design System & Permanent Shell CSS -->
  <link rel="stylesheet" href="<?php echo e(admin_asset_url('assets/css/admin.css')); ?>">
  <link rel="stylesheet" href="<?php echo e(admin_asset_url('assets/css/app.css')); ?>">
  <?php foreach ($extra_css as $css_file): ?>
  <link rel="stylesheet" href="<?php echo e(admin_asset_url($css_file)); ?>">
  <?php endforeach; ?>
</head>
<body class="adm-body">

<div class="adm-app-shell is-sidebar-init" id="adm-app-shell">
  <script>
    (function () {
      try {
        if (window.innerWidth >= 1024 && window.localStorage.getItem('velocab_admin_sidebar_compact') === '1') {
          document.getElementById('adm-app-shell').classList.add('is-sidebar-compact');
        }
      } catch (e) {}
    })();
  </script>

  <!-- ======================================================================
       Permanent Desktop Sidebar (14 Main Menus / 72 Menu-Level Pages)
       ====================================================================== -->
  <aside class="adm-sidebar" aria-label="Admin sidebar navigation">
    <div class="adm-sidebar__brand">
      <a href="<?php echo e(admin_page_url('index.php')); ?>" class="adm-sidebar__logo" aria-label="<?php echo e($admin_brand['company_name']); ?> Dashboard">
        <img src="<?php echo e(admin_shared_asset_url($admin_brand['logo_light'])); ?>" alt="<?php echo e($admin_brand['company_name']); ?>">
      </a>
      <a href="<?php echo e(admin_page_url('index.php')); ?>" class="adm-sidebar__mark" aria-label="<?php echo e($admin_brand['company_name']); ?> Dashboard">
        <img src="<?php echo e(admin_shared_asset_url($admin_brand['favicon'])); ?>" alt="<?php echo e($admin_brand['company_name']); ?>">
      </a>
    </div>

    <nav class="adm-sidebar__nav" aria-label="Primary modules">
      <?php foreach ($admin_menu_groups as $group_key => $group_label): ?>
        <?php if (empty($grouped_menus[$group_key])): continue; endif; ?>
        <div class="adm-nav-group-label"><?php echo e($group_label); ?></div>

        <?php foreach ($grouped_menus[$group_key] as $menu): ?>
          <?php
            $is_menu_active = ($active_menu === $menu['id']);
            $is_menu_open   = $is_menu_active;
            $has_items      = !empty($menu['items']);
          ?>
          <div class="adm-nav-menu<?php echo $is_menu_active ? ' is-active' : ''; ?><?php echo $is_menu_open ? ' is-open' : ''; ?>" data-nav-menu="<?php echo e($menu['id']); ?>">
            <button
              type="button"
              class="adm-nav-trigger"
              data-accordion-toggle
              data-menu-id="<?php echo e($menu['id']); ?>"
              data-menu-label="<?php echo e($menu['label']); ?>"
              data-menu-badge="<?php echo !empty($menu['badge']) ? e($menu['badge']) : ''; ?>"
              aria-label="<?php echo e($menu['label']); ?>"
              aria-expanded="<?php echo $is_menu_open ? 'true' : 'false'; ?>"
            >
              <i data-lucide="<?php echo e($menu['icon']); ?>" class="adm-nav-icon" aria-hidden="true"></i>
              <span class="adm-nav-label"><?php echo e($menu['label']); ?></span>
              <?php if (!empty($menu['badge'])): ?>
              <span class="adm-nav-badge"><?php echo e($menu['badge']); ?></span>
              <?php endif; ?>
              <?php if ($has_items): ?>
              <i data-lucide="chevron-down" class="adm-nav-chevron" aria-hidden="true"></i>
              <?php endif; ?>
            </button>

            <?php if ($has_items): ?>
            <div class="adm-nav-submenu">
              <div class="adm-nav-submenu__inner">
                <?php foreach ($menu['items'] as $item): ?>
                  <?php
                    $is_item_active = $is_menu_active && ($active_submenu === $item['id']);
                  ?>
                  <?php if (!empty($item['implemented']) && !empty($item['url'])): ?>
                  <a
                    href="<?php echo e(admin_page_url($item['url'])); ?>"
                    class="adm-nav-subitem<?php echo $is_item_active ? ' is-active' : ''; ?>"
                    <?php if ($is_item_active): ?>aria-current="page"<?php endif; ?>
                  >
                    <span><?php echo e($item['label']); ?></span>
                  </a>
                  <?php else: ?>
                  <button
                    type="button"
                    class="adm-nav-subitem<?php echo $is_item_active ? ' is-active' : ''; ?>"
                    data-preview-module="<?php echo e($menu['label']); ?>"
                    data-preview-page="<?php echo e($item['label']); ?>"
                  >
                    <span><?php echo e($item['label']); ?></span>
                    <?php if (!empty($item['badge'])): ?>
                    <span class="adm-nav-badge"><?php echo e($item['badge']); ?></span>
                    <?php endif; ?>
                  </button>
                  <?php endif; ?>
                <?php endforeach; ?>
              </div>
            </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </nav>

    <div class="adm-sidebar__footer">
      <a href="<?php echo e($site_home_url); ?>" class="adm-sidebar__link" target="_blank" rel="noopener">
        <i data-lucide="external-link" aria-hidden="true"></i>
        <span>Customer Website</span>
      </a>
      <a href="<?php echo e(admin_page_url('login.php')); ?>" class="adm-sidebar__link">
        <i data-lucide="log-out" aria-hidden="true"></i>
        <span>Login Screen (Preview)</span>
      </a>
    </div>
  </aside>

  <!-- ======================================================================
       Main Content Frame (Topbar + Content + Footer)
       ====================================================================== -->
  <div class="adm-frame">
    <header class="adm-topbar">
      <div class="adm-topbar__left">
        <!-- Mobile Menu Button (opens full-height More Drawer) -->
        <button
          type="button"
          class="adm-icon-btn adm-topbar__mobile-menu"
          data-open-drawer
          aria-label="Open navigation menu"
          aria-controls="adm-mobile-drawer"
          aria-expanded="false"
        >
          <i data-lucide="menu" aria-hidden="true"></i>
        </button>

        <!-- Mobile Brand Logo -->
        <a href="<?php echo e(admin_page_url('index.php')); ?>" class="adm-topbar__mobile-logo" aria-label="<?php echo e($admin_brand['company_name']); ?> Home">
          <img src="<?php echo e(admin_shared_asset_url($admin_brand['logo_dark'])); ?>" alt="<?php echo e($admin_brand['company_name']); ?>">
        </a>

        <!-- Desktop Compact Sidebar Toggle -->
        <button
          type="button"
          class="adm-icon-btn adm-topbar__desktop-toggle"
          id="adm-sidebar-toggle"
          aria-label="Toggle compact sidebar"
          aria-pressed="false"
        >
          <i data-lucide="panel-left" aria-hidden="true"></i>
        </button>

        <!-- Desktop Page Title & Breadcrumbs -->
        <div class="adm-topbar__title-block">
          <nav class="adm-topbar__breadcrumb" aria-label="Breadcrumb">
            <?php foreach ($breadcrumbs as $idx => $crumb): ?>
              <?php if ($idx > 0): ?><span aria-hidden="true">/</span><?php endif; ?>
              <span><?php echo e($crumb); ?></span>
            <?php endforeach; ?>
          </nav>
          <div class="adm-topbar__title"><?php echo e($page_heading); ?></div>
        </div>
      </div>

      <div class="adm-topbar__right">
        <!-- Global Navigation Search (Desktop) -->
        <div class="adm-global-search">
          <i data-lucide="search" class="adm-global-search__icon" aria-hidden="true"></i>
          <input
            type="search"
            id="adm-global-search-input"
            class="adm-global-search__input"
            placeholder="Search menus &amp; pages..."
            aria-label="Search navigation menus"
            autocomplete="off"
          >
          <div id="adm-search-results" class="adm-search-results" role="listbox" aria-label="Menu search results"></div>
        </div>

        <!-- Customer Website Shortcut -->
        <a href="<?php echo e($site_home_url); ?>" class="adm-btn adm-btn--ghost adm-btn--sm adm-topbar__site-link" target="_blank" rel="noopener">
          <i data-lucide="globe" aria-hidden="true"></i>
          <span>Website</span>
        </a>

        <!-- Notifications Dropdown -->
        <div class="adm-dropdown-wrap">
          <button
            type="button"
            class="adm-icon-btn"
            data-dropdown-toggle="adm-notif-dropdown"
            aria-label="Notifications (<?php echo (int) $unread_count; ?> unread)"
            aria-expanded="false"
          >
            <i data-lucide="bell" aria-hidden="true"></i>
            <?php if ($unread_count > 0): ?>
            <span class="adm-icon-btn__dot"><?php echo (int) $unread_count; ?></span>
            <?php endif; ?>
          </button>

          <div id="adm-notif-dropdown" class="adm-dropdown" role="menu">
            <div class="adm-dropdown__head">
              <span>Notifications</span>
              <span class="adm-badge adm-badge--warning">Demo</span>
            </div>
            <?php foreach ($demo_notifications as $note): ?>
            <a
              href="<?php echo e(admin_page_url('notifications.php')); ?>"
              class="adm-dropdown__item"
              role="menuitem"
            >
              <i data-lucide="<?php echo !empty($note['unread']) ? 'dot' : 'check'; ?>" aria-hidden="true"></i>
              <span>
                <strong style="display:block;color:var(--adm-text);font-size:0.8125rem;"><?php echo e($note['title']); ?></strong>
                <span style="display:block;color:var(--adm-muted);font-size:0.75rem;"><?php echo e($note['detail']); ?> · <?php echo e($note['time']); ?></span>
              </span>
            </a>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Profile Dropdown -->
        <div class="adm-dropdown-wrap">
          <button
            type="button"
            class="adm-profile-btn"
            data-dropdown-toggle="adm-profile-dropdown"
            aria-label="Account menu"
            aria-expanded="false"
          >
            <span class="adm-avatar" aria-hidden="true"><?php echo e($admin_initial); ?></span>
            <span class="adm-profile-btn__meta">
              <span class="adm-profile-btn__name"><?php echo e($admin_account['display_name']); ?></span>
              <span class="adm-profile-btn__role"><?php echo e($admin_account['role']); ?></span>
            </span>
          </button>

          <div id="adm-profile-dropdown" class="adm-dropdown adm-dropdown--sm" role="menu">
            <div class="adm-dropdown__head">
              <span>
                <strong style="display:block;"><?php echo e($admin_account['display_name']); ?></strong>
                <span style="display:block;font-size:0.72rem;font-weight:500;color:var(--adm-muted);"><?php echo e($admin_account['email']); ?></span>
              </span>
            </div>
            <a href="<?php echo e(admin_page_url('my-profile.php')); ?>" class="adm-dropdown__item" role="menuitem">
              <i data-lucide="user-circle-2" aria-hidden="true"></i>
              <span>My Profile</span>
            </a>
            <a href="<?php echo e(admin_page_url('change-password.php')); ?>" class="adm-dropdown__item" role="menuitem">
              <i data-lucide="key-round" aria-hidden="true"></i>
              <span>Change Password</span>
            </a>
            <a href="<?php echo e(admin_page_url('branding-theme.php')); ?>" class="adm-dropdown__item" role="menuitem">
              <i data-lucide="palette" aria-hidden="true"></i>
              <span>Branding &amp; Theme</span>
            </a>
            <form action="<?php echo e(admin_page_url('logout.php')); ?>" method="post">
              <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
              <button type="submit" class="adm-dropdown__item">
                <i data-lucide="log-out" aria-hidden="true"></i>
                <span>Sign out</span>
              </button>
            </form>
          </div>
        </div>
      </div>
    </header>

    <main class="adm-content" id="main-content">
