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
    var desktop = window.matchMedia('(min-width: 1024px)');
    var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    function updateHeader() {
      header.classList.toggle('is-scrolled', window.scrollY > 16);
    }
    updateHeader();
    window.addEventListener('scroll', updateHeader, { passive: true });

    function openDrawer() {
      drawer.classList.remove('hidden');
      drawer.removeAttribute('inert');
      // Resolve the starting position once so the opening transition plays.
      drawer.getBoundingClientRect();
      drawer.classList.add('is-open');
      document.body.classList.add('overflow-hidden');
      menuToggle.setAttribute('aria-expanded', 'true');
      menuClose.focus();
    }

    function closeDrawer(restoreFocus) {
      if (!drawer.classList.contains('is-open')) return;
      if (restoreFocus) menuToggle.focus();
      drawer.classList.remove('is-open');
      drawer.setAttribute('inert', '');
      document.body.classList.remove('overflow-hidden');
      menuToggle.setAttribute('aria-expanded', 'false');
    }

    menuToggle.addEventListener('click', openDrawer);
    $('#mobile-menu-close, #mobile-drawer-backdrop').on('click', function () { closeDrawer(true); });
    drawer.addEventListener('click', function (event) {
      if (event.target.closest('a')) closeDrawer(true);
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
      button.find('svg').toggleClass('rotate-180', !expanded);
      list.stop(true, true).slideToggle(reducedMotion.matches ? 0 : 180);
    });

    // Swiper enhances the static fleet grid only where it is present.
    var fleet = document.querySelector('.fleet-swiper');
    if (fleet && typeof window.Swiper === 'function') {
      var fleetSlider = new window.Swiper(fleet, {
        slidesPerView: 1.08,
        spaceBetween: 12,
        speed: reducedMotion.matches ? 0 : 350,
        grabCursor: true,
        watchOverflow: true,
        pagination: { el: fleet.querySelector('.swiper-pagination'), clickable: true },
        navigation: { nextEl: '.fleet-next', prevEl: '.fleet-prev' },
        breakpoints: {
          640: { slidesPerView: 2, spaceBetween: 17 },
          1024: { slidesPerView: 3, spaceBetween: 19 },
          1450: { slidesPerView: 4, spaceBetween: 20 },
        },
      });
      if (reducedMotion.addEventListener) {
        reducedMotion.addEventListener('change', function () {
          fleetSlider.params.speed = reducedMotion.matches ? 0 : 350;
        });
      }
    }

    var testimonials = document.querySelector('.testimonials-swiper');
    if (testimonials && typeof window.Swiper === 'function') {
      new window.Swiper(testimonials, {
        slidesPerView: 1,
        spaceBetween: 16,
        speed: reducedMotion.matches ? 0 : 350,
        pagination: { el: testimonials.querySelector('.swiper-pagination'), clickable: true },
        breakpoints: {
          768: { slidesPerView: 2 },
          1024: { slidesPerView: 3 },
        },
      });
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
    });
  });
})(jQuery);
