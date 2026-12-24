/**
 * Main UI Interactions (jQuery)
 * - Lucide icon rendering
 * - Sticky header elevation
 * - Mobile drawer navigation
 * - FAQ smooth accordion
 * - Swiper sliders
 * - Route/fleet filter interactions
 */
(function ($) {
  'use strict';

  $(function () {
    // 1. Initialize Lucide icons locally
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }

    // Sticky shadow and mobile drawer.
    var header = document.getElementById('site-header');
    var drawer = document.getElementById('mobile-drawer');
    var menuToggle = document.getElementById('mobile-menu-toggle');
    var menuClose = document.getElementById('mobile-menu-close');
    var desktop = window.matchMedia('(min-width: 1025px)');
    var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    var drawerScroll = 0;

    function updateHeader() {
      header.classList.toggle('is-scrolled', window.scrollY > 16);
    }
    updateHeader();
    window.addEventListener('scroll', updateHeader, { passive: true });

    function openDrawer() {
      if (drawer.classList.contains('is-open')) return;
      drawerScroll = window.scrollY;
      drawer.removeAttribute('inert');
      document.body.style.top = -drawerScroll + 'px';
      document.body.classList.add('mobile-drawer-open');
      drawer.classList.add('is-open');
      menuToggle.setAttribute('aria-expanded', 'true');
      menuClose.focus({ preventScroll: true });
    }

    function closeDrawer(restoreFocus) {
      if (!drawer.classList.contains('is-open')) return;
      drawer.classList.remove('is-open');
      drawer.setAttribute('inert', '');
      document.body.classList.remove('mobile-drawer-open');
      document.body.style.removeProperty('top');
      window.scrollTo({ top: drawerScroll, behavior: 'instant' });
      menuToggle.setAttribute('aria-expanded', 'false');
      if (restoreFocus) menuToggle.focus({ preventScroll: true });
    }

    menuToggle.addEventListener('click', openDrawer);
    $('#mobile-menu-close, #mobile-drawer-backdrop').on('click', function () { closeDrawer(true); });
    drawer.addEventListener('click', function (event) {
      if (event.target.closest('a') && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) closeDrawer(true);
    });
    window.addEventListener('resize', function () {
      if (desktop.matches) closeDrawer(false);
    });
    drawer.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        closeDrawer(true);
        return;
      }
      if (event.key !== 'Tab') return;
      var controls = Array.from(drawer.querySelectorAll('a[href], button')).filter(function (control) {
        return control.getClientRects().length > 0;
      });
      var first = controls[0];
      var last = controls[controls.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    });

    $('.mobile-services-toggle').on('click', function () {
      var button = $(this);
      var list = button.next('.mobile-services-list');
      var expanded = button.attr('aria-expanded') === 'true';
      button.attr('aria-expanded', expanded ? 'false' : 'true');
      list.stop(true, true).slideToggle(reducedMotion.matches ? 0 : 180);
    });

    $('.footer-toggle').removeAttr('hidden').attr('aria-expanded', 'false').on('click', function () {
      this.setAttribute('aria-expanded', String(this.getAttribute('aria-expanded') !== 'true'));
    });

    // Keep fixed actions out of the way of the on-screen keyboard.
    var viewport = window.visualViewport;
    function updateKeyboard() {
      var editing = document.activeElement.matches('input:not([type="checkbox"], [type="radio"]), textarea, [contenteditable="true"]');
      var keyboardOpen = editing && viewport && window.innerHeight - viewport.height * (viewport.scale || 1) > 100;
      document.body.classList.toggle('mobile-keyboard', !desktop.matches && keyboardOpen);
    }
    if (viewport) viewport.addEventListener('resize', updateKeyboard);
    document.addEventListener('focusin', updateKeyboard);
    document.addEventListener('focusout', function () { requestAnimationFrame(updateKeyboard); });
    window.addEventListener('resize', updateKeyboard);

    // On pages with a booking widget, follow its section and the user's actions.
    var bookingWidget = document.getElementById('booking-widget');
    var quickNav = document.querySelector('.mobile-quick-nav');
    if (bookingWidget && quickNav) {
      var homeLink = quickNav.querySelector('.quick-home');
      var bookLink = quickNav.querySelector('.quick-book');
      var heroCopy = bookingWidget.closest('.hero-booking') ? document.querySelector('.hero-copy') : null;
      var bookingInView = false;
      var heroInView = true;
      var bookingRequested = window.location.hash === '#booking-widget';

      function updateQuickNav() {
        if (desktop.matches) return;
        var bookingActive = bookingRequested || (heroCopy && bookingInView && !heroInView);
        var next = bookingActive ? bookLink : (heroCopy ? homeLink : null);
        var currentItems = quickNav.querySelectorAll('[aria-current]');
        if (currentItems.length === 1 && currentItems[0] === next) return;
        currentItems.forEach(function (item) { item.removeAttribute('aria-current'); });
        if (next) next.setAttribute('aria-current', bookingActive ? 'location' : 'page');
      }

      function activateBooking() {
        if (desktop.matches) return;
        bookingRequested = true;
        updateQuickNav();
      }

      $(bookingWidget).on('focusin click', activateBooking);
      $(document).on('click', 'a[href$="#booking-widget"]', function (event) {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (this.pathname === window.location.pathname && this.search === window.location.search) activateBooking();
      });
      window.addEventListener('hashchange', function () {
        bookingRequested = window.location.hash === '#booking-widget';
        updateQuickNav();
      });

      if ('IntersectionObserver' in window) {
        var bookingObserver = new IntersectionObserver(function (entries) {
          entries.forEach(function (entry) {
            if (entry.target === bookingWidget) {
              if (bookingInView && !entry.isIntersecting) bookingRequested = false;
              bookingInView = entry.isIntersecting;
            } else {
              var introVisible = entry.intersectionRatio >= .5;
              if (introVisible && !heroInView) bookingRequested = false;
              heroInView = introVisible;
            }
          });
          updateQuickNav();
        }, { threshold: [0, .5] });
        bookingObserver.observe(bookingWidget);
        if (heroCopy) bookingObserver.observe(heroCopy);
      }
      if (desktop.addEventListener) desktop.addEventListener('change', updateQuickNav);
      updateQuickNav();
    }

    // Shared helper to keep external controls and lock state in sync with Swiper.
    function syncSwiperControls(swiper, el, controlsWrap, prevBtn, nextBtn) {
      if (!swiper || !el) return;
      var locked = !!swiper.isLocked || swiper.slides.length <= 1;
      el.classList.toggle('is-locked', locked);
      if (controlsWrap) {
        controlsWrap.classList.toggle('is-locked', locked);
        controlsWrap.setAttribute('aria-hidden', locked ? 'true' : 'false');
      }
      if (prevBtn) {
        var disablePrev = locked || swiper.isBeginning;
        prevBtn.disabled = disablePrev;
        prevBtn.setAttribute('aria-disabled', disablePrev ? 'true' : 'false');
      }
      if (nextBtn) {
        var disableNext = locked || swiper.isEnd;
        nextBtn.disabled = disableNext;
        nextBtn.setAttribute('aria-disabled', disableNext ? 'true' : 'false');
      }
    }

    // Swiper enhances the static fleet grid only where it is present.
    var fleet = document.querySelector('.fleet-swiper');
    if (fleet && typeof window.Swiper === 'function') {
      var fleetControls = document.querySelector('.fleet-controls');
      var fleetPrev = document.querySelector('.fleet-prev');
      var fleetNext = document.querySelector('.fleet-next');
      var fleetSlider = new window.Swiper(fleet, {
        slidesPerView: 1,
        spaceBetween: 12,
        speed: reducedMotion.matches ? 0 : 350,
        grabCursor: true,
        watchOverflow: true,
        pagination: { el: fleet.querySelector('.swiper-pagination'), clickable: true },
        navigation: { nextEl: fleetNext, prevEl: fleetPrev },
        breakpoints: {
          720: { slidesPerView: 2, spaceBetween: 14 },
          1025: { slidesPerView: 3, spaceBetween: 19 },
          1450: { slidesPerView: 4, spaceBetween: 20 },
        },
        on: {
          init: function () { syncSwiperControls(this, fleet, fleetControls, fleetPrev, fleetNext); },
          lock: function () { syncSwiperControls(this, fleet, fleetControls, fleetPrev, fleetNext); },
          unlock: function () { syncSwiperControls(this, fleet, fleetControls, fleetPrev, fleetNext); },
          resize: function () { syncSwiperControls(this, fleet, fleetControls, fleetPrev, fleetNext); },
          breakpoint: function () { syncSwiperControls(this, fleet, fleetControls, fleetPrev, fleetNext); },
          slideChange: function () { syncSwiperControls(this, fleet, fleetControls, fleetPrev, fleetNext); },
          update: function () { syncSwiperControls(this, fleet, fleetControls, fleetPrev, fleetNext); },
          slidesLengthChange: function () { syncSwiperControls(this, fleet, fleetControls, fleetPrev, fleetNext); },
        },
      });
      syncSwiperControls(fleetSlider, fleet, fleetControls, fleetPrev, fleetNext);
      if (reducedMotion.addEventListener) {
        reducedMotion.addEventListener('change', function () {
          fleetSlider.params.speed = reducedMotion.matches ? 0 : 350;
        });
      }
    }

    var testimonials = document.querySelector('.testimonials-swiper');
    if (testimonials && typeof window.Swiper === 'function') {
      var testimonialsSlider = new window.Swiper(testimonials, {
        slidesPerView: 1,
        spaceBetween: 16,
        speed: reducedMotion.matches ? 0 : 350,
        watchOverflow: true,
        pagination: { el: testimonials.querySelector('.swiper-pagination'), clickable: true },
        breakpoints: {
          768: { slidesPerView: 2 },
          1024: { slidesPerView: 3 },
        },
        on: {
          init: function () { syncSwiperControls(this, testimonials, null, null, null); },
          lock: function () { syncSwiperControls(this, testimonials, null, null, null); },
          unlock: function () { syncSwiperControls(this, testimonials, null, null, null); },
          resize: function () { syncSwiperControls(this, testimonials, null, null, null); },
          breakpoint: function () { syncSwiperControls(this, testimonials, null, null, null); },
          update: function () { syncSwiperControls(this, testimonials, null, null, null); },
          slidesLengthChange: function () { syncSwiperControls(this, testimonials, null, null, null); },
        },
      });
      syncSwiperControls(testimonialsSlider, testimonials, null, null, null);
    }

    function updateTabVisibility() {
      document.documentElement.classList.toggle('tab-hidden', document.hidden);
    }
    updateTabVisibility();
    document.addEventListener('visibilitychange', updateTabVisibility);

    // 6. Demo Contact Form handling
    $('#contact-demo-form').on('submit', function (e) {
      e.preventDefault();
      var $form = $(this);
      var name = $.trim($form.find('[name="name"]').val());
      var phone = $.trim($form.find('[name="phone"]').val());
      var message = $.trim($form.find('[name="message"]').val());
      var $alert = $('#contact-form-alert');

      if (!name || !phone || !message) {
        $alert
          .removeClass('hidden bg-emerald-50 border-emerald-200 text-emerald-800')
          .addClass('bg-rose-50 border-rose-200 text-rose-700')
          .text('Please fill in your name, phone number, and message.');
        return;
      }

      $alert
        .removeClass('hidden bg-rose-50 border-rose-200 text-rose-700')
        .addClass('bg-emerald-50 border-emerald-200 text-emerald-800')
        .text('Demo Mode: Your inquiry was validated locally. No message was transmitted or stored.');
      $form[0].reset();
    });

    // Keep these deep links usable when the booking JavaScript is unavailable.
    $(document).on('click', '[data-select-service], [data-route-from]', function (event) {
      var widget = document.getElementById('booking-widget');
      if (!widget || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      var service = this.getAttribute('data-select-service') || 'one_way';
      var tab = Array.from(widget.querySelectorAll('.booking-tab')).find(function (button) {
        return button.dataset.serviceTab === service;
      });
      if (!tab || !widget.querySelector('.tabs-enhanced')) return;

      event.preventDefault();
      tab.click();
      if (this.hasAttribute('data-route-from')) {
        $('#bf-from').val(this.getAttribute('data-route-from'));
        $('#bf-to').val(this.getAttribute('data-route-to'));
      }
      tab.focus({ preventScroll: true });
      widget.scrollIntoView({ block: 'start' });
      if (widget.closest('.hero-booking') && window.location.hash !== '#booking-widget' && !desktop.matches) {
        window.history.replaceState(null, '', '#booking-widget');
      }
    });
  });
})(jQuery);
