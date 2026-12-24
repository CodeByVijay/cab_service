<?php
/**
 * Permanent Admin Application Shell — Footer, Mobile Nav, More Drawer & Modals
 * Reused across all future admin module pages.
 */
$extra_js = isset($extra_js) && is_array($extra_js) ? $extra_js : [];
?>
    </main>

    <footer class="adm-app-footer">
      <span>&copy; <?php echo date('Y'); ?> <?php echo e($admin_brand['copyright_owner']); ?> · <?php echo e($admin_brand['portal_label']); ?></span>
      <?php
        $live_modules = ['bookings', 'crm', 'fleet', 'drivers', 'locations', 'pricing', 'payments', 'website', 'notifications', 'users', 'account'];
        if (in_array($active_menu ?? '', $live_modules, true) || ($active_menu ?? '')==='settings'
            && in_array($active_submenu ?? '',['company-profile','branding-theme','contact-support','seo-metadata','payment-settings','tax-invoice-settings','email-configuration','whatsapp-configuration','booking-settings','integration-settings'],true)) {
            $footer_mode_label = 'Database-connected operations';
        } elseif (($active_menu ?? '') === 'dashboard') {
            $footer_mode_label = 'Live operations';
        } else {
            $footer_mode_label = 'UI Preview Mode — Illustrative Sample Data';
        }
      ?>
      <span><?php echo e($footer_mode_label); ?></span>
    </footer>
  </div><!-- /.adm-frame -->

</div><!-- /.adm-app-shell -->

<!-- ==========================================================================
     Mobile Fixed Bottom Navigation (5 Permanent Items)
     ========================================================================== -->
<nav class="adm-bottom-nav" aria-label="Mobile quick navigation">
  <?php foreach ($admin_mobile_nav as $mitem): ?>
    <?php $is_mactive = ($active_menu === $mitem['id']); ?>
    <?php if (!empty($mitem['implemented']) && !empty($mitem['url'])): ?>
    <a href="<?php echo e(admin_page_url($mitem['url'])); ?>" class="adm-bottom-nav__item<?php echo $is_mactive ? ' is-active' : ''; ?>" <?php if ($is_mactive): ?>aria-current="page"<?php endif; ?>>
      <i data-lucide="<?php echo e($mitem['icon']); ?>" aria-hidden="true"></i>
      <span><?php echo e($mitem['label']); ?></span>
    </a>
    <?php elseif (isset($mitem['action']) && $mitem['action'] === 'open-more'): ?>
    <button type="button" class="adm-bottom-nav__item" data-open-drawer aria-controls="adm-mobile-drawer" aria-expanded="false">
      <i data-lucide="<?php echo e($mitem['icon']); ?>" aria-hidden="true"></i>
      <span><?php echo e($mitem['label']); ?></span>
    </button>
    <?php else: ?>
    <button
      type="button"
      class="adm-bottom-nav__item<?php echo $is_mactive ? ' is-active' : ''; ?>"
      data-preview-module="<?php echo e($mitem['module']); ?>"
      data-preview-page="<?php echo e($mitem['page']); ?>"
    >
      <i data-lucide="<?php echo e($mitem['icon']); ?>" aria-hidden="true"></i>
      <span><?php echo e($mitem['label']); ?></span>
    </button>
    <?php endif; ?>
  <?php endforeach; ?>
</nav>

<!-- ==========================================================================
     Mobile Full-Height More Drawer (All 14 Menus & 72 Submenus)
     ========================================================================== -->
<div class="adm-drawer-backdrop" id="adm-drawer-backdrop" aria-hidden="true"></div>
<aside class="adm-drawer" id="adm-mobile-drawer" aria-label="All navigation modules" aria-hidden="true">
  <div class="adm-drawer__head">
    <img src="<?php echo e(admin_shared_asset_url($admin_brand['logo_light'])); ?>" alt="<?php echo e($admin_brand['company_name']); ?>">
    <button type="button" class="adm-drawer__close" data-close-drawer aria-label="Close navigation menu">
      <i data-lucide="x" aria-hidden="true"></i>
    </button>
  </div>

  <div class="adm-drawer__search">
    <div class="adm-drawer__search-wrap">
      <i data-lucide="search" aria-hidden="true"></i>
      <input
        type="search"
        id="adm-drawer-search-input"
        class="adm-drawer__search-input"
        placeholder="Search all 72 menu pages..."
        aria-label="Filter mobile navigation menu"
        autocomplete="off"
      >
    </div>
  </div>

  <div class="adm-drawer__body" id="adm-drawer-menus">
    <?php foreach ($admin_menu_groups as $group_key => $group_label): ?>
      <?php if (empty($grouped_menus[$group_key])): continue; endif; ?>
      <div class="adm-nav-group-label" data-drawer-group><?php echo e($group_label); ?></div>

      <?php foreach ($grouped_menus[$group_key] as $menu): ?>
        <?php
          $is_menu_active = ($active_menu === $menu['id']);
          $is_menu_open   = $is_menu_active;
        ?>
        <div
          class="adm-nav-menu<?php echo $is_menu_active ? ' is-active' : ''; ?><?php echo $is_menu_open ? ' is-open' : ''; ?>"
          data-drawer-menu
          data-menu-label="<?php echo e(strtolower($menu['label'])); ?>"
        >
          <button
            type="button"
            class="adm-nav-trigger"
            data-accordion-toggle
            aria-expanded="<?php echo $is_menu_open ? 'true' : 'false'; ?>"
          >
            <i data-lucide="<?php echo e($menu['icon']); ?>" class="adm-nav-icon" aria-hidden="true"></i>
            <span class="adm-nav-label"><?php echo e($menu['label']); ?></span>
            <?php if (!empty($menu['badge'])): ?>
            <span class="adm-nav-badge"><?php echo e($menu['badge']); ?></span>
            <?php endif; ?>
            <i data-lucide="chevron-down" class="adm-nav-chevron" aria-hidden="true"></i>
          </button>

          <div class="adm-nav-submenu">
            <div class="adm-nav-submenu__inner">
              <?php foreach ($menu['items'] as $item): ?>
                <?php $is_item_active = $is_menu_active && ($active_submenu === $item['id']); ?>
                <?php if (!empty($item['implemented']) && !empty($item['url'])): ?>
                <a
                  href="<?php echo e(admin_page_url($item['url'])); ?>"
                  class="adm-nav-subitem<?php echo $is_item_active ? ' is-active' : ''; ?>"
                  data-drawer-item
                  data-item-label="<?php echo e(strtolower($item['label'])); ?>"
                  <?php if ($is_item_active): ?>aria-current="page"<?php endif; ?>
                >
                  <span><?php echo e($item['label']); ?></span>
                </a>
                <?php else: ?>
                <button
                  type="button"
                  class="adm-nav-subitem<?php echo $is_item_active ? ' is-active' : ''; ?>"
                  data-drawer-item
                  data-item-label="<?php echo e(strtolower($item['label'])); ?>"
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
        </div>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </div>

  <div class="adm-drawer__footer">
    <span><?php echo e($admin_brand['workspace_name']); ?></span>
    <a href="<?php echo e($site_home_url); ?>" target="_blank" rel="noopener" style="color:#F4A574;font-weight:600;">Customer Site &rarr;</a>
  </div>
</aside>

<!-- ==========================================================================
     Reusable Module Preview Modal (for unimplemented navigation entries)
     ========================================================================== -->
<div class="adm-modal-backdrop" id="adm-preview-modal" aria-hidden="true">
  <div class="adm-modal" role="dialog" aria-modal="true" aria-labelledby="adm-preview-modal-title">
    <div class="adm-modal__head">
      <div>
        <span class="adm-badge adm-badge--info" style="margin-bottom:0.5rem;">
          <i data-lucide="layers" aria-hidden="true"></i>
          UI Navigation Preview
        </span>
        <h2 class="adm-modal__title" id="adm-preview-modal-title">Module Preview</h2>
      </div>
      <button type="button" class="adm-icon-btn" data-close-modal aria-label="Close modal">
        <i data-lucide="x" aria-hidden="true"></i>
      </button>
    </div>
    <p class="adm-modal__text" id="adm-preview-modal-text">
      This module is registered in the approved navigation hierarchy and will be implemented in an upcoming UI phase.
    </p>
    <div style="display:flex;justify-content:flex-end;gap:0.625rem;">
      <button type="button" class="adm-btn adm-btn--primary adm-btn--sm" data-close-modal>Got it</button>
    </div>
  </div>
</div>

<!-- Toast Feedback -->
<div class="adm-toast" id="adm-toast" role="status" aria-live="polite"></div>

<!-- Collapsed Sidebar Floating Submenu Panel (outside scroll container) -->
<div class="adm-flyout" id="adm-sidebar-flyout" role="menu" aria-hidden="true"></div>

<!-- Navigation Search Index (JSON) -->
<script>
  window.VELOCAB_ADMIN_MENUS = <?php echo json_encode($searchable_menu_index, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
</script>

<!-- Local Vendor Scripts (Zero CDN) -->
<script src="<?php echo e(admin_shared_asset_url('assets/vendor/jquery/jquery-3.7.1.min.js')); ?>"></script>
<script src="<?php echo e(admin_shared_asset_url('assets/vendor/lucide/lucide.min.js')); ?>"></script>
<script src="<?php echo e(admin_asset_url('assets/js/app.js')); ?>"></script>
<?php foreach ($extra_js as $js_file): ?>
<script src="<?php echo e(admin_asset_url($js_file)); ?>"></script>
<?php endforeach; ?>
</body>
</html>
