/**
 * VeloCab Admin Permanent Application Shell Interactions
 * Handles sidebar compact mode, accordion submenus, menu search (72 pages),
 * mobile More drawer, dropdowns, preview modal, and toast notifications.
 */
(function ($) {
  'use strict';

  var STORAGE_COMPACT = 'velocab_admin_sidebar_compact';
  var $shell = $('#adm-app-shell');
  var $drawer = $('#adm-mobile-drawer');
  var $drawerBackdrop = $('#adm-drawer-backdrop');
  var $modal = $('#adm-preview-modal');
  var $flyout = $('#adm-sidebar-flyout');
  var toastTimer = null;
  var flyoutHideTimer = null;
  var activeFlyoutMenuId = null;

  function renderIcons() {
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  }

  function escapeHtml(text) {
    return String(text || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function hideFlyout() {
    window.clearTimeout(flyoutHideTimer);
    activeFlyoutMenuId = null;
    $flyout.removeClass('is-open').attr('aria-hidden', 'true');
    $('.adm-nav-trigger.is-flyout-open').removeClass('is-flyout-open');
  }

  function scheduleHideFlyout() {
    window.clearTimeout(flyoutHideTimer);
    flyoutHideTimer = window.setTimeout(hideFlyout, 130);
  }

  function openFlyoutForTrigger($trigger) {
    if (!$shell.hasClass('is-sidebar-compact') || window.innerWidth < 1024 || !$flyout.length) {
      return;
    }

    var menuId = $trigger.attr('data-menu-id');
    var menuLabel = $trigger.attr('data-menu-label') || '';
    var menuBadge = $trigger.attr('data-menu-badge') || '';
    var index = window.VELOCAB_ADMIN_MENUS || [];
    var items = [];

    for (var i = 0; i < index.length; i++) {
      if (index[i].menuId === menuId) {
        items.push(index[i]);
      }
    }

    window.clearTimeout(flyoutHideTimer);
    activeFlyoutMenuId = menuId;
    $('.adm-nav-trigger.is-flyout-open').removeClass('is-flyout-open');
    $trigger.addClass('is-flyout-open');

    var badgeHtml = menuBadge ? '<span class="adm-nav-badge">' + escapeHtml(menuBadge) + '</span>' : '';
    var html = '<div class="adm-flyout__header"><span>' + escapeHtml(menuLabel) + '</span>' + badgeHtml + '</div>';

    for (var j = 0; j < items.length; j++) {
      var item = items[j];
      var isCurrent = item.implemented && item.url && window.location.pathname.indexOf('/' + item.url.split('/').pop()) !== -1;
      if (item.implemented && item.url) {
        html += '<a href="' + escapeHtml(item.url) + '" class="adm-flyout__item' + (isCurrent ? ' is-active' : '') + '" role="menuitem">' +
          '<span>' + escapeHtml(item.itemLabel) + '</span></a>';
      } else {
        html += '<button type="button" class="adm-flyout__item" role="menuitem"' +
          ' data-preview-module="' + escapeHtml(item.menuLabel) + '"' +
          ' data-preview-page="' + escapeHtml(item.itemLabel) + '">' +
          '<span>' + escapeHtml(item.itemLabel) + '</span></button>';
      }
    }

    $flyout.html(html);

    // Position vertically relative to trigger and clamp inside viewport bounds
    var rect = $trigger[0].getBoundingClientRect();
    var flyoutHeight = $flyout.outerHeight() || 180;
    var topPos = rect.top - 4;
    var maxTop = window.innerHeight - flyoutHeight - 12;
    if (topPos > maxTop) {
      topPos = Math.max(12, maxTop);
    }

    $flyout.css({ top: Math.round(topPos) + 'px' }).addClass('is-open').attr('aria-hidden', 'false');
  }

  function showToast(message) {
    var $toast = $('#adm-toast');
    if (!$toast.length) {
      return;
    }
    $toast.text(message).addClass('is-visible');
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(function () {
      $toast.removeClass('is-visible');
    }, 2600);
  }

  function openPreviewModal(moduleName, pageName) {
    closeAllDropdowns();
    closeDrawer();

    var title = pageName || moduleName || 'Module Preview';
    var msg = 'The "' + title + '" view inside ' + (moduleName || 'this module') +
      ' is part of the approved 72-page admin navigation hierarchy and will be built in an upcoming UI phase. No backend or CRUD logic is connected yet.';

    $('#adm-preview-modal-title').text(title);
    $('#adm-preview-modal-text').text(msg);
    $modal.addClass('is-open').attr('aria-hidden', 'false');
    renderIcons();
  }

  function closePreviewModal() {
    $modal.removeClass('is-open').attr('aria-hidden', 'true');
  }

  function closeAllDropdowns() {
    $('.adm-dropdown.is-open').removeClass('is-open');
    $('[data-dropdown-toggle]').attr('aria-expanded', 'false');
  }

  function openDrawer() {
    closeAllDropdowns();
    $drawer.addClass('is-open').attr('aria-hidden', 'false');
    $drawerBackdrop.addClass('is-open').attr('aria-hidden', 'false');
    $('[data-open-drawer]').attr('aria-expanded', 'true');
    $('body').addClass('is-drawer-open');
  }

  function closeDrawer() {
    $drawer.removeClass('is-open').attr('aria-hidden', 'true');
    $drawerBackdrop.removeClass('is-open').attr('aria-hidden', 'true');
    $('[data-open-drawer]').attr('aria-expanded', 'false');
    $('body').removeClass('is-drawer-open');
  }

  function initCompactSidebar() {
    var $toggle = $('#adm-sidebar-toggle');
    if (!$toggle.length || !$shell.length) {
      return;
    }

    // Sync aria-pressed with pre-paint compact state applied in app-header.php
    $toggle.attr('aria-pressed', $shell.hasClass('is-sidebar-compact') ? 'true' : 'false');

    // Re-enable smooth transitions right after initial paint (zero load jump)
    window.setTimeout(function () {
      $shell.removeClass('is-sidebar-init');
    }, 0);

    $toggle.on('click', function () {
      hideFlyout();
      var isCompact = $shell.toggleClass('is-sidebar-compact').hasClass('is-sidebar-compact');
      $toggle.attr('aria-pressed', isCompact ? 'true' : 'false');
      try {
        window.localStorage.setItem(STORAGE_COMPACT, isCompact ? '1' : '0');
      } catch (err) {
        // Ignore storage restrictions
      }
    });
  }

  function initAccordions() {
    $(document).on('click', '[data-accordion-toggle]', function (event) {
      var $btn = $(this);
      var $menu = $btn.closest('.adm-nav-menu');

      // In compact desktop mode, clicking toggles the floating submenu flyout
      if ($shell.hasClass('is-sidebar-compact') && $btn.closest('.adm-sidebar').length) {
        event.stopPropagation();
        var menuId = $btn.attr('data-menu-id');
        if ($flyout.hasClass('is-open') && activeFlyoutMenuId === menuId) {
          hideFlyout();
        } else {
          openFlyoutForTrigger($btn);
        }
        return;
      }

      var isOpen = $menu.hasClass('is-open');

      // Single-open accordion inside the same container (sidebar or drawer)
      var $scope = $btn.closest('.adm-sidebar__nav, #adm-drawer-menus');
      $scope.find('.adm-nav-menu.is-open').not($menu).removeClass('is-open')
        .find('[data-accordion-toggle]').attr('aria-expanded', 'false');

      if (isOpen) {
        $menu.removeClass('is-open');
        $btn.attr('aria-expanded', 'false');
      } else {
        $menu.addClass('is-open');
        $btn.attr('aria-expanded', 'true');
      }
    });

    // Hover & keyboard focus behavior for compact sidebar floating flyout
    $(document).on('mouseenter focus', '.adm-sidebar .adm-nav-trigger', function () {
      if ($shell.hasClass('is-sidebar-compact')) {
        openFlyoutForTrigger($(this));
      }
    }).on('mouseleave', '.adm-sidebar .adm-nav-trigger', function () {
      if ($shell.hasClass('is-sidebar-compact')) {
        scheduleHideFlyout();
      }
    });

    $flyout.on('mouseenter', function () {
      window.clearTimeout(flyoutHideTimer);
    }).on('mouseleave', function () {
      scheduleHideFlyout();
    });

    $flyout.on('click', '[data-preview-module]', function () {
      hideFlyout();
    });

    $('.adm-sidebar__nav').on('scroll', function () {
      if ($flyout.hasClass('is-open')) {
        hideFlyout();
      }
    });
  }

  function initDropdowns() {
    $(document).on('click', '[data-dropdown-toggle]', function (event) {
      event.stopPropagation();
      var $btn = $(this);
      var targetId = $btn.attr('data-dropdown-toggle');
      var $menu = $('#' + targetId);
      var wasOpen = $menu.hasClass('is-open');

      closeAllDropdowns();
      if (!wasOpen) {
        $menu.addClass('is-open');
        $btn.attr('aria-expanded', 'true');
      }
    });

    $(document).on('click', '.adm-dropdown', function (event) {
      event.stopPropagation();
    });

    $(document).on('click', function () {
      closeAllDropdowns();
      hideFlyout();
      $('#adm-search-results').removeClass('is-open');
    });
  }

  function initGlobalMenuSearch() {
    var $input = $('#adm-global-search-input');
    var $results = $('#adm-search-results');
    var index = window.VELOCAB_ADMIN_MENUS || [];

    if (!$input.length || !$results.length) {
      return;
    }

    function escapeHtml(text) {
      return String(text || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    }

    $input.on('input focus', function () {
      var q = $.trim($input.val()).toLowerCase();
      if (q.length < 1) {
        $results.removeClass('is-open').empty();
        return;
      }

      var matches = [];
      for (var i = 0; i < index.length; i++) {
        var entry = index[i];
        if (entry.itemLabel.toLowerCase().indexOf(q) !== -1 ||
            entry.menuLabel.toLowerCase().indexOf(q) !== -1) {
          matches.push(entry);
        }
        if (matches.length >= 10) {
          break;
        }
      }

      if (!matches.length) {
        $results.html('<div class="adm-search-result-item"><span class="adm-search-result-item__meta">No matching menu pages found.</span></div>').addClass('is-open');
        return;
      }

      var html = '';
      for (var j = 0; j < matches.length; j++) {
        var m = matches[j];
        html += '<button type="button" class="adm-search-result-item" data-search-pick="' + j + '"' +
          ' data-implemented="' + (m.implemented ? '1' : '0') + '"' +
          ' data-url="' + escapeHtml(m.url) + '"' +
          ' data-module="' + escapeHtml(m.menuLabel) + '"' +
          ' data-page="' + escapeHtml(m.itemLabel) + '">' +
          '<span class="adm-search-result-item__title">' + escapeHtml(m.itemLabel) + '</span>' +
          '<span class="adm-search-result-item__meta">' + escapeHtml(m.menuLabel) + '</span>' +
          '</button>';
      }
      $results.html(html).addClass('is-open');
    });

    $input.on('click', function (e) {
      e.stopPropagation();
    });

    $results.on('click', '.adm-search-result-item[data-module]', function (e) {
      e.stopPropagation();
      var $btn = $(this);
      $results.removeClass('is-open');
      $input.val('');

      if ($btn.attr('data-implemented') === '1' && $btn.attr('data-url')) {
        window.location.href = $btn.attr('data-url');
      } else {
        openPreviewModal($btn.attr('data-module'), $btn.attr('data-page'));
      }
    });
  }

  function initDrawer() {
    $(document).on('click', '[data-open-drawer]', openDrawer);
    $(document).on('click', '[data-close-drawer]', closeDrawer);
    $drawerBackdrop.on('click', closeDrawer);

    // Live filter inside mobile More drawer
    $('#adm-drawer-search-input').on('input', function () {
      var q = $.trim($(this).val()).toLowerCase();
      var $menus = $drawer.find('[data-drawer-menu]');

      if (q === '') {
        $menus.show().each(function () {
          $(this).find('[data-drawer-item]').show();
        });
        $drawer.find('[data-drawer-group]').show();
        return;
      }

      $drawer.find('[data-drawer-group]').hide();
      $menus.each(function () {
        var $m = $(this);
        var menuMatches = ($m.attr('data-menu-label') || '').indexOf(q) !== -1;
        var anyItemMatches = false;

        $m.find('[data-drawer-item]').each(function () {
          var $item = $(this);
          var hit = menuMatches || ($item.attr('data-item-label') || '').indexOf(q) !== -1;
          $item.toggle(hit);
          if (hit) {
            anyItemMatches = true;
          }
        });

        if (anyItemMatches) {
          $m.show().addClass('is-open');
          $m.find('[data-accordion-toggle]').attr('aria-expanded', 'true');
        } else {
          $m.hide();
        }
      });
    });
  }

  /* ---- Global Accessible Custom Dropdowns (.vc-select) ---- */
  var activeVcSelect = null;

  function closeVcSelect() {
    if (!activeVcSelect) {
      $('.vc-select-panel').remove();
      return;
    }
    var cur = activeVcSelect;
    activeVcSelect = null;
    cur.$trigger.removeClass('is-open').attr('aria-expanded', 'false');
    cur.$panel.removeClass('is-open is-flipped');
    window.setTimeout(function () {
      if (cur.$panel && !cur.$panel.hasClass('is-open')) {
        cur.$panel.remove();
      }
    }, 150);
  }

  function syncVcTrigger($select) {
    var $trigger = $select.data('vcTrigger');
    if (!$trigger || !$trigger.length) {
      return;
    }
    var el = $select[0];
    var opt = el.options && el.selectedIndex >= 0 ? el.options[el.selectedIndex] : null;
    var text = opt ? $.trim(opt.text) : '';
    var isPlaceholder = !opt || opt.value === '';
    $trigger.find('.vc-select-trigger__text')
      .text(text || 'Select an option')
      .toggleClass('is-placeholder', isPlaceholder);
    $trigger.prop('disabled', !!el.disabled);
  }

  function positionVcPanel($trigger, $panel) {
    var rect = $trigger[0].getBoundingClientRect();
    var vw = window.innerWidth;
    var vh = window.innerHeight;
    var panelW = Math.min(Math.max(rect.width, 176), vw - 16);
    var left = Math.min(Math.max(8, rect.left), vw - panelW - 8);
    var spaceBelow = vh - rect.bottom - 10;
    var spaceAbove = rect.top - 10;
    var estH = Math.min($panel.outerHeight() || 240, 290);
    var flipUp = spaceBelow < Math.min(estH, 210) && spaceAbove > spaceBelow;

    $panel.css({
      width: Math.round(panelW) + 'px',
      left: Math.round(left) + 'px',
      top: flipUp ? 'auto' : Math.round(rect.bottom + 6) + 'px',
      bottom: flipUp ? Math.round(vh - rect.top + 6) + 'px' : 'auto'
    }).toggleClass('is-flipped', flipUp);
  }

  function openVcSelect($select) {
    var $trigger = $select.data('vcTrigger');
    if (!$trigger || $trigger.prop('disabled')) {
      return;
    }
    if (activeVcSelect && activeVcSelect.$select[0] === $select[0]) {
      closeVcSelect();
      return;
    }
    closeAllDropdowns();
    closeVcSelect();
    $('.vc-select-panel').remove();

    var el = $select[0];
    var options = Array.prototype.slice.call(el.options || []);
    var searchable = ($select.attr('data-searchable') === 'true' || options.length >= 7) && $select.attr('data-searchable') !== 'false';
    var listId = 'vc-listbox-' + Math.random().toString(36).slice(2, 9);

    var $panel = $('<div class="vc-select-panel" role="listbox"></div>').attr('id', listId);
    var $searchInput = null;
    if (searchable) {
      var $sw = $('<div class="vc-select-search"></div>');
      $sw.append('<svg class="vc-select-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>');
      $searchInput = $('<input type="search" class="vc-select-search__input" placeholder="Search options..." aria-label="Search options" autocomplete="off">');
      $sw.append($searchInput);
      $panel.append($sw);
    }

    var $list = $('<div class="vc-select-list"></div>');
    var $empty = $('<div class="vc-select-empty" hidden>No matching options</div>');
    var checkSvg = '<svg class="vc-select-opt__check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
    var currentVal = $select.val();
    var optBtns = [];

    options.forEach(function (opt) {
      var $b = $('<button type="button" class="vc-select-opt" role="option"></button>')
        .attr('data-value', opt.value)
        .attr('aria-selected', String(opt.value) === String(currentVal) ? 'true' : 'false')
        .toggleClass('is-selected', String(opt.value) === String(currentVal))
        .toggleClass('is-disabled', !!opt.disabled)
        .prop('disabled', !!opt.disabled);
      $b.append($('<span></span>').text(opt.text));
      $b.append(checkSvg);
      $list.append($b);
      optBtns.push($b);
    });

    $list.append($empty);
    $panel.append($list);
    $('body').append($panel);

    $trigger.addClass('is-open').attr('aria-expanded', 'true').attr('aria-controls', listId);
    positionVcPanel($trigger, $panel);

    var highlightIdx = -1;
    for (var i = 0; i < optBtns.length; i++) {
      if (optBtns[i].hasClass('is-selected')) {
        highlightIdx = i;
        break;
      }
    }

    function visibleBtns() {
      return optBtns.filter(function ($b) { return !$b.prop('hidden') && !$b.prop('disabled'); });
    }

    function setHighlight(idx) {
      var vis = visibleBtns();
      optBtns.forEach(function ($b) { $b.removeClass('is-highlighted'); });
      if (!vis.length) {
        highlightIdx = -1;
        return;
      }
      if (idx < 0) { idx = vis.length - 1; }
      if (idx >= vis.length) { idx = 0; }
      highlightIdx = idx;
      var $target = vis[idx];
      $target.addClass('is-highlighted');
      if ($target[0] && typeof $target[0].scrollIntoView === 'function') {
        $target[0].scrollIntoView({ block: 'nearest' });
      }
    }

    function selectBtn($btn) {
      if (!$btn || $btn.prop('disabled')) {
        return;
      }
      var nextVal = $btn.attr('data-value');
      var changed = String($select.val()) !== String(nextVal);
      $select.val(nextVal);
      syncVcTrigger($select);
      closeVcSelect();
      $trigger.focus();
      if (changed) {
        var evt;
        if (typeof Event === 'function') {
          evt = new Event('change', { bubbles: true });
        } else {
          evt = document.createEvent('Event');
          evt.initEvent('change', true, true);
        }
        el.dispatchEvent(evt);
      }
    }

    $list.on('click', '.vc-select-opt', function (e) {
      e.stopPropagation();
      selectBtn($(this));
    });

    if ($searchInput) {
      $searchInput.on('click', function (e) { e.stopPropagation(); });
      $searchInput.on('input', function () {
        var q = $.trim($searchInput.val() || '').toLowerCase();
        var shown = 0;
        optBtns.forEach(function ($b) {
          var hit = q === '' || ($b.text() || '').toLowerCase().indexOf(q) !== -1;
          $b.prop('hidden', !hit);
          if (hit) { shown++; }
        });
        $empty.prop('hidden', shown > 0);
        positionVcPanel($trigger, $panel);
        highlightIdx = -1;
      });
      $searchInput.on('keydown', function (e) {
        if (e.key === 'ArrowDown') {
          e.preventDefault();
          setHighlight(highlightIdx + 1);
        } else if (e.key === 'ArrowUp') {
          e.preventDefault();
          setHighlight(highlightIdx - 1);
        } else if (e.key === 'Enter') {
          e.preventDefault();
          var vis = visibleBtns();
          if (highlightIdx >= 0 && vis[highlightIdx]) {
            selectBtn(vis[highlightIdx]);
          } else if (vis.length === 1) {
            selectBtn(vis[0]);
          }
        } else if (e.key === 'Escape') {
          e.preventDefault();
          closeVcSelect();
          $trigger.focus();
        }
      });
    }

    $panel.on('keydown', function (e) {
      if ($searchInput && e.target === $searchInput[0]) {
        return;
      }
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        setHighlight(highlightIdx + 1);
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        setHighlight(highlightIdx - 1);
      } else if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        var vis = visibleBtns();
        if (highlightIdx >= 0 && vis[highlightIdx]) {
          selectBtn(vis[highlightIdx]);
        }
      } else if (e.key === 'Escape') {
        e.preventDefault();
        closeVcSelect();
        $trigger.focus();
      }
    });

    activeVcSelect = { $select: $select, $trigger: $trigger, $panel: $panel };

    window.requestAnimationFrame(function () {
      $panel.addClass('is-open');
      if ($searchInput && window.innerWidth >= 768) {
        $searchInput.focus();
      } else if (optBtns[highlightIdx]) {
        if (optBtns[highlightIdx][0] && typeof optBtns[highlightIdx][0].scrollIntoView === 'function') {
          optBtns[highlightIdx][0].scrollIntoView({ block: 'nearest' });
        }
      }
    });
  }

  function enhanceSelect($select) {
    if (!$select || !$select.length || $select.data('vcEnhanced')) {
      return;
    }
    var el = $select[0];
    if (el.multiple || (el.size && el.size > 1) || $select.attr('data-native-select') === 'true') {
      return;
    }

    var isCompact = $select.hasClass('mod-select');
    var isXs = $select.closest('.mod-page-size').length > 0;
    var isInline = isCompact || isXs;

    var $wrap = $('<span class="vc-select-wrap"></span>');
    if (isInline) { $wrap.addClass('vc-select-wrap--inline'); }
    if (isCompact) { $wrap.addClass('vc-select-wrap--compact'); }
    if (isXs) { $wrap.addClass('vc-select-wrap--xs'); }

    var chevronSvg = '<svg class="vc-select-trigger__chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
    var ariaLabel = $select.attr('aria-label') || '';
    var $trigger = $('<button type="button" class="vc-select-trigger" role="combobox" aria-haspopup="listbox" aria-expanded="false"><span class="vc-select-trigger__text"></span>' + chevronSvg + '</button>');
    if (ariaLabel) {
      $trigger.attr('aria-label', ariaLabel);
    }

    // Transfer label click focus to visible trigger
    if (el.id) {
      var $lbl = $('label[for="' + el.id + '"]');
      if ($lbl.length) {
        $lbl.on('click', function (e) {
          e.preventDefault();
          $trigger.focus();
        });
      }
    }

    $select.addClass('vc-select-native').attr('tabindex', '-1').wrap($wrap);
    $select.after($trigger);
    $select.data('vcEnhanced', true).data('vcTrigger', $trigger);
    syncVcTrigger($select);

    $trigger.on('click', function (e) {
      e.stopPropagation();
      openVcSelect($select);
    });

    $trigger.on('keydown', function (e) {
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        openVcSelect($select);
      } else if (e.key === 'Escape') {
        closeVcSelect();
      }
    });

    $select.on('change.vcSelect', function () {
      syncVcTrigger($select);
    });

    var $form = $select.closest('form');
    if ($form.length) {
      $form.on('reset.vcSelect', function () {
        window.setTimeout(function () {
          syncVcTrigger($select);
        }, 0);
      });
    }
  }

  function initCustomSelects(scope) {
    var $root = scope ? $(scope) : $(document);
    $root.find('select.adm-input, select.mod-select, .mod-page-size select').each(function () {
      enhanceSelect($(this));
    });
  }

  function initToggleStates() {
    $(document).on('change', '.vc-toggle input[type="checkbox"]', function () {
      var $cb = $(this);
      var $state = $cb.closest('.vc-toggle').find('.vc-toggle__state');
      if (!$state.length) {
        return;
      }
      var onText = $cb.attr('data-on-label') || 'Active';
      var offText = $cb.attr('data-off-label') || 'Inactive';
      $state.text($cb.is(':checked') ? onText : offText);
    });
  }

  function initPreviewTriggers() {
    $(document).on('click', '[data-preview-module]', function () {
      var $el = $(this);
      openPreviewModal($el.attr('data-preview-module'), $el.attr('data-preview-page'));
    });

    $(document).on('click', '[data-close-modal]', closePreviewModal);
    $modal.on('click', function (e) {
      if (e.target === $modal[0]) {
        closePreviewModal();
      }
    });

    $(document).on('click', function () {
      closeVcSelect();
    });

    $(window).on('resize', function () {
      if (activeVcSelect) {
        positionVcPanel(activeVcSelect.$trigger, activeVcSelect.$panel);
      }
    });

    $(window).on('scroll', function () {
      if (activeVcSelect) {
        closeVcSelect();
      }
    });

    $(document).on('keydown', function (e) {
      if (e.key === 'Escape') {
        closeVcSelect();
        closeAllDropdowns();
        hideFlyout();
        closeDrawer();
        closePreviewModal();
        $('#adm-search-results').removeClass('is-open');
      }
    });
  }

  window.VeloCabAdmin = {
    toast: showToast,
    preview: openPreviewModal,
    renderIcons: renderIcons,
    initSelects: initCustomSelects,
    refreshSelect: function (el) {
      syncVcTrigger($(el));
    }
  };

  $(function () {
    renderIcons();
    initCompactSidebar();
    initAccordions();
    initDropdowns();
    initGlobalMenuSearch();
    initDrawer();
    initToggleStates();
    initPreviewTriggers();
    window.setTimeout(function () {
      initCustomSelects(document);
    }, 0);
  });
})(jQuery);
