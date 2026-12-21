/**
 * Smart Booking Form, Search Filter & Checkout Validation
 */
(function ($) {
  'use strict';

  $(function () {
    var $widget = $('#booking-widget');

    if ($widget.length) {
      var $form = $('#cab-booking-form');
      var $serviceInput = $('#booking-service-input');
      var $errorBanner = $('#booking-error-banner');
      var $errorText = $('#booking-error-text');

      var form = $form[0];
      var tabList = $widget.find('.booking-tabs')[0];
      var tabs = Array.from(tabList.querySelectorAll('.booking-tab'));
      var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
      var mobileLayout = window.matchMedia('(max-width: 1024px)');
      var formMotion;
      var swapMotion;
      tabList.style.setProperty('--tab-count', Math.max(1, tabs.length));

      function setActiveService(serviceKey, animate) {
        var activeIndex = tabs.findIndex(function (tab) { return tab.dataset.serviceTab === serviceKey; });
        if (activeIndex === -1) return;
        closeCityDropdown();

        var canAnimate = animate && form.animate && !reducedMotion.matches && !mobileLayout.matches;
        var previousHeight = canAnimate ? form.getBoundingClientRect().height : 0;
        if (formMotion) formMotion.cancel();

        $serviceInput.val(serviceKey);
        $widget.attr('data-active-service', serviceKey);
        tabs.forEach(function (tab, index) {
          var active = index === activeIndex;
          tab.classList.toggle('is-active', active);
          tab.setAttribute('aria-selected', String(active));
          tab.tabIndex = active ? 0 : -1;
        });
        tabList.style.setProperty('--active-tab', activeIndex);
        $('#booking-panel').attr('aria-labelledby', tabs[activeIndex].id);

        $widget.find('.booking-field').each(function () {
          var modes = this.dataset.modes.split(' ');
          var show = modes.indexOf(serviceKey) !== -1;
          var wasHidden = this.classList.contains('hidden');
          this.classList.toggle('hidden', !show);
          if (canAnimate && show && wasHidden) {
            this.animate([{ opacity: 0.6 }, { opacity: 1 }], { duration: 180, easing: 'ease-out' });
          }
        });
        clearErrors();

        if (canAnimate) {
          var nextHeight = form.getBoundingClientRect().height;
          if (previousHeight !== nextHeight) {
            formMotion = form.animate([
              { height: previousHeight + 'px', overflow: 'clip' },
              { height: nextHeight + 'px', overflow: 'clip' },
            ], { duration: 210, easing: 'ease-out' });
          }
        }
      }

      function clearErrors() {
        $errorBanner.addClass('hidden');
        $form.find('.form-input').removeClass('is-invalid').removeAttr('aria-invalid aria-describedby');
        $form.find('.field-error').addClass('hidden').text('');
      }

      function markError($input, message) {
        var $note = $input.siblings('.field-error');
        if (!$note.length) $note = $input.parent().siblings('.field-error');
        var noteId = $input.attr('id') + '-error';
        $input.addClass('is-invalid').attr({ 'aria-invalid': 'true', 'aria-describedby': noteId });
        $note.first().attr('id', noteId).removeClass('hidden').text(message);
      }

      setActiveService($serviceInput.val() || 'one_way', false);
      tabList.classList.add('tabs-enhanced');

      $widget.on('click', '.booking-tab', function () {
        setActiveService(this.dataset.serviceTab, true);
      });
      tabList.addEventListener('keydown', function (event) {
        var index = tabs.indexOf(event.target);
        if (index < 0) return;
        var next;
        switch (event.key) {
          case 'ArrowLeft': next = (index + tabs.length - 1) % tabs.length; break;
          case 'ArrowRight': next = (index + 1) % tabs.length; break;
          case 'Home': next = 0; break;
          case 'End': next = tabs.length - 1; break;
          default: return;
        }
        event.preventDefault();
        tabs[next].click();
        tabs[next].focus({ preventScroll: true });
      });

      // Lightweight, data-driven city comboboxes. The city list is supplied by PHP
      // so it can later be replaced by an API or admin-managed source without JS changes.
      var $cityInputs = $form.find('input[data-city-options]');
      var swapButton = document.getElementById('swap-cities-btn');
      var openCityInput = null;
      var cityHighlight = -1;

      function cityOptions(input) {
        try { return JSON.parse(input.getAttribute('data-city-options')) || []; } catch (ignore) { return []; }
      }
      function closeCityDropdown() {
        if (!openCityInput) return;
        var list = document.getElementById(openCityInput.getAttribute('aria-controls'));
        if (list) {
          list.classList.remove('is-open');
          list.setAttribute('aria-hidden', 'true');
        }
        openCityInput.setAttribute('aria-expanded', 'false');
        openCityInput.removeAttribute('aria-activedescendant');
        openCityInput = null;
        cityHighlight = -1;
      }
      function positionCityDropdown(input, list) {
        var rect = input.getBoundingClientRect();
        var visual = window.visualViewport;
        var viewportTop = visual ? visual.offsetTop : 0;
        var header = document.getElementById('site-header');
        if (header) viewportTop = Math.max(viewportTop, header.getBoundingClientRect().bottom);
        var viewportBottom = visual ? visual.offsetTop + visual.height : window.innerHeight;
        var viewportLeft = visual ? visual.offsetLeft : 0;
        var viewportWidth = visual ? visual.width : document.documentElement.clientWidth;
        var quickNav = document.querySelector('.mobile-quick-nav');
        if (quickNav && getComputedStyle(quickNav).visibility !== 'hidden') {
          var navRect = quickNav.getBoundingClientRect();
          if (navRect.height) viewportBottom = Math.min(viewportBottom, navRect.top);
        }
        var gap = 5;
        var below = viewportBottom - rect.bottom - 2 * gap;
        var above = rect.top - viewportTop - 2 * gap;
        var preferredHeight = Math.min(260, list.scrollHeight + 2);
        var openAbove = below < preferredHeight && above > below;
        var height = Math.max(0, Math.min(260, openAbove ? above : below));
        var width = Math.min(rect.width, viewportWidth);
        var left = Math.max(viewportLeft, Math.min(rect.left, viewportLeft + viewportWidth - width));
        // A menu opening toward the divider must leave the swap control accessible.
        if (mobileLayout.matches && swapButton && (openAbove ? input.id === 'bf-to' : input.id === 'bf-from')) {
          width = Math.min(width, swapButton.getBoundingClientRect().left - left - gap);
        }
        var visible = height >= 44 && width > 0 && rect.bottom > viewportTop && rect.top < viewportBottom;
        list.style.left = left + 'px';
        list.style.width = width + 'px';
        list.style.maxHeight = height + 'px';
        list.style.top = openAbove ? 'auto' : (rect.bottom + gap) + 'px';
        list.style.bottom = openAbove ? (window.innerHeight - rect.top + gap) + 'px' : 'auto';
        list.classList.toggle('is-above', openAbove);
        list.classList.toggle('is-open', visible);
        list.setAttribute('aria-hidden', String(!visible));
        input.setAttribute('aria-expanded', String(visible));
        if (!visible) input.removeAttribute('aria-activedescendant');
      }
      function renderCityOptions(input, query) {
        var list = document.getElementById(input.getAttribute('aria-controls'));
        if (!list) {
          list = document.createElement('div');
          list.id = input.getAttribute('aria-controls');
          list.className = 'location-dropdown';
          list.setAttribute('role', 'listbox');
          list.setAttribute('aria-label', input.labels[0].textContent.trim());
          document.body.appendChild(list);
        }
        var needle = $.trim(query || '').toLowerCase();
        var matches = cityOptions(input).filter(function (city) { return city.toLowerCase().indexOf(needle) !== -1; });
        list.innerHTML = '';
        if (!matches.length) {
          var empty = document.createElement('div');
          empty.className = 'location-empty';
          empty.setAttribute('role', 'status');
          empty.textContent = 'No cities found';
          list.appendChild(empty);
        } else {
          matches.forEach(function (city, index) {
            var option = document.createElement('button');
            option.type = 'button';
            option.className = 'location-option';
            option.tabIndex = -1;
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', String(input.value.toLowerCase() === city.toLowerCase()));
            option.dataset.value = city;
            option.id = input.id + '-option-' + index;
            option.innerHTML = '<span class="location-option-icon" aria-hidden="true">⌖</span><span></span>';
            option.lastChild.textContent = city;
            list.appendChild(option);
          });
        }
        cityHighlight = -1;
        list.scrollTop = 0;
        input.removeAttribute('aria-activedescendant');
        positionCityDropdown(input, list);
      }
      function openCityDropdown(input, query) {
        if (openCityInput && openCityInput !== input) closeCityDropdown();
        openCityInput = input;
        renderCityOptions(input, query);
      }
      function chooseCity(input, option) {
        if (!option || !option.dataset.value || !option.parentNode.classList.contains('is-open')) return;
        input.value = option.dataset.value;
        input.dispatchEvent(new Event('change', { bubbles: true }));
        closeCityDropdown();
      }
      $cityInputs.each(function () {
        var input = this;
        input.addEventListener('focus', function () { openCityDropdown(input); });
        input.addEventListener('click', function () {
          if (openCityInput !== input) openCityDropdown(input);
        });
        input.addEventListener('input', function () { openCityDropdown(input, input.value); });
        input.addEventListener('keydown', function (event) {
          if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            if (openCityInput !== input) openCityDropdown(input);
            var list = document.getElementById(input.getAttribute('aria-controls'));
            if (!list.classList.contains('is-open')) return;
            event.preventDefault();
            var options = Array.from(list.querySelectorAll('.location-option'));
            if (!options.length) return;
            var step = event.key === 'ArrowDown' ? 1 : -1;
            cityHighlight = cityHighlight === -1 ? (step === 1 ? 0 : options.length - 1) :
              (cityHighlight + step + options.length) % options.length;
            options.forEach(function (option, index) { option.classList.toggle('is-highlighted', index === cityHighlight); });
            var activeOption = options[cityHighlight];
            input.setAttribute('aria-activedescendant', activeOption.id);
            if (activeOption.offsetTop < list.scrollTop) list.scrollTop = activeOption.offsetTop;
            var optionBottom = activeOption.offsetTop + activeOption.offsetHeight;
            if (optionBottom > list.scrollTop + list.clientHeight) list.scrollTop = optionBottom - list.clientHeight;
          } else if (event.key === 'Enter' && input.getAttribute('aria-expanded') === 'true' && cityHighlight >= 0) {
            event.preventDefault();
            chooseCity(input, document.getElementById(input.getAttribute('aria-activedescendant')));
          } else if ((event.key === 'Escape' || event.key === 'Tab') && openCityInput === input) {
            if (event.key === 'Escape') event.preventDefault();
            closeCityDropdown();
          }
        });
      });
      $(document).on('mousedown', '.location-option', function (event) { event.preventDefault(); });
      $(document).on('click', '.location-option', function () {
        if (openCityInput && this.parentNode.id === openCityInput.getAttribute('aria-controls')) chooseCity(openCityInput, this);
      });
      $(document).on('pointerdown focusin', function (event) {
        if (!event.target.closest('.location-combobox') && !event.target.closest('.location-dropdown')) closeCityDropdown();
      });
      var positionFrame;
      function updateCityPosition() {
        if (!openCityInput || positionFrame) return;
        positionFrame = window.requestAnimationFrame(function () {
          positionFrame = null;
          if (openCityInput) positionCityDropdown(openCityInput, document.getElementById(openCityInput.getAttribute('aria-controls')));
        });
      }
      $(window).on('resize scroll', updateCityPosition);
      if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', updateCityPosition);
        window.visualViewport.addEventListener('scroll', updateCityPosition);
      }

      $('#swap-cities-btn').on('click', function () {
        var $from = $('#bf-from');
        var $to = $('#bf-to');
        var temp = $from.val();
        $from.val($to.val());
        $to.val(temp);
        clearErrors();
        var icon = this.querySelector('svg');
        if (icon && icon.animate && !reducedMotion.matches) {
          if (swapMotion) swapMotion.cancel();
          swapMotion = icon.animate([{ opacity: 0.4, scale: 0.8 }, { opacity: 1, scale: 1 }], {
            duration: 200, easing: 'ease-out',
          });
        }
      });

      // Airport mode label update
      $('input[name="airport_mode"]').on('change', function () {
        var mode = $(this).val();
        var $label = $('#bf-airport-address-label');
        if (mode === 'pickup') {
          $label.text('Drop Location (Home, Hotel, or Office)');
        } else {
          $label.text('Pickup Location (Home, Hotel, or Office)');
        }
      });

      // Keep return date >= pickup date
      $('#bf-date').on('change', function () {
        var pickupVal = $(this).val();
        if (pickupVal) {
          $('#bf-return-date').attr('min', pickupVal);
          if ($('#bf-return-date').val() && $('#bf-return-date').val() < pickupVal) {
            $('#bf-return-date').val(pickupVal);
          }
        }
      });

      // Validate on submit
      $form.on('submit', function (e) {
        clearErrors();
        var service = $serviceInput.val();
        var errors = [];
        var today = new Date();
        today.setHours(0, 0, 0, 0);

        if (service === 'one_way' || service === 'round_trip') {
          var $from = $('#bf-from');
          var $to = $('#bf-to');
          if (!$.trim($from.val())) {
            markError($from, 'Please enter a pickup city.');
            errors.push('Pickup city is required.');
          }
          if (!$.trim($to.val())) {
            markError($to, 'Please enter a destination city.');
            errors.push('Destination city is required.');
          } else if ($.trim($from.val()).toLowerCase() === $.trim($to.val()).toLowerCase()) {
            markError($to, 'Destination must be different from pickup city.');
            errors.push('Destination city must be different from pickup city.');
          }
        }

        if (service === 'local_cab') {
          var $lp = $('#bf-local-pickup');
          var $ld = $('#bf-local-drop');
          if (!$.trim($lp.val())) {
            markError($lp, 'Please enter a pickup location.');
            errors.push('Pickup location is required.');
          }
          if (!$.trim($ld.val())) {
            markError($ld, 'Please enter a drop location.');
            errors.push('Drop location is required.');
          }
        }

        if (service === 'hourly_rental') {
          var $rp = $('#bf-rental-pickup');
          if (!$.trim($rp.val())) {
            markError($rp, 'Please enter a pickup location.');
            errors.push('Pickup location is required.');
          }
        }

        if (service === 'airport') {
          var $aa = $('#bf-airport-address');
          if (!$.trim($aa.val())) {
            markError($aa, 'Please enter your pickup or drop address.');
            errors.push('Address is required for airport transfer.');
          }
        }

        // Date validation
        var $date = $('#bf-date');
        var dateVal = $date.val();
        if (!dateVal) {
          markError($date, 'Please select a pickup date.');
          errors.push('Pickup date is required.');
        } else {
          var picked = new Date(dateVal + 'T00:00:00');
          if (picked < today) {
            markError($date, 'Pickup date cannot be in the past.');
            errors.push('Pickup date cannot be in the past.');
          }
        }

        if (service === 'round_trip') {
          var $ret = $('#bf-return-date');
          var retVal = $ret.val();
          if (!retVal) {
            markError($ret, 'Please select a return date.');
            errors.push('Return date is required.');
          } else if (dateVal && retVal < dateVal) {
            markError($ret, 'Return date cannot be before pickup date.');
            errors.push('Return date must be on or after pickup date.');
          }
        }

        if (errors.length > 0) {
          e.preventDefault();
          $errorText.text(errors[0]);
          $errorBanner.removeClass('hidden');
          $form.find('.is-invalid').first().focus();
          return;
        }

        // Show subtle loading state before navigating
        var $btn = $('#booking-submit-btn');
        $btn.prop('disabled', true);
        $btn.find('.btn-label').text('Finding Cabs...');
        $btn.find('.btn-icon').hide();
        $btn.append('<span class="btn-spinner" aria-hidden="true"></span>');
      });
      // Restore the search action when navigation returns from the browser cache.
      window.addEventListener('pageshow', function () {
        var $btn = $('#booking-submit-btn');
        $btn.prop('disabled', false);
        $btn.find('.btn-label').text('Find Cabs & Check Fare');
        $btn.find('.btn-icon').show();
        $btn.find('.btn-spinner').remove();
      });
    }

    // Search Results Live Filtering & Sorting
    var $resultsContainer = $('#search-results-list');
    if ($resultsContainer.length) {
      function applySearchFilters() {
        var category = $('#filter-category').val() || 'all';
        var minSeats = parseInt($('#filter-seats').val() || '0', 10);
        var sortBy = $('#sort-results').val() || 'price_asc';

        var $cards = $resultsContainer.find('.result-card');
        var visibleCount = 0;

        $cards.each(function () {
          var cardCat = $(this).attr('data-category');
          var cardSeats = parseInt($(this).attr('data-seats'), 10);
          var show = (category === 'all' || cardCat === category) && (cardSeats >= minSeats);
          $(this).toggleClass('hidden', !show);
          if (show) visibleCount++;
        });

        // Sort visible cards
        var sorted = $cards.toArray().sort(function (a, b) {
          var pa = parseFloat($(a).attr('data-price'));
          var pb = parseFloat($(b).attr('data-price'));
          var sa = parseInt($(a).attr('data-seats'), 10);
          var sb = parseInt($(b).attr('data-seats'), 10);
          if (sortBy === 'price_desc') return pb - pa;
          if (sortBy === 'seats_desc') return sb - sa;
          return pa - pb;
        });
        $.each(sorted, function (_, el) {
          $resultsContainer.append(el);
        });

        $('#results-count-num').text(visibleCount);
        $('#results-empty-state').toggleClass('hidden', visibleCount > 0);
      }

      $('#filter-category, #filter-seats, #sort-results').on('change', applySearchFilters);
      $('#reset-filters-btn').on('click', function () {
        $('#filter-category').val('all');
        $('#filter-seats').val('0');
        $('#sort-results').val('price_asc');
        applySearchFilters();
      });
    }

    // Fleet page category filter pills
    $('.fleet-filter-btn').on('click', function () {
      var filter = $(this).attr('data-filter');
      $('.fleet-filter-btn')
        .attr('aria-pressed', 'false')
        .removeClass('bg-slate-900 text-white border-slate-900')
        .addClass('bg-white text-slate-700 border-slate-200');
      $(this)
        .attr('aria-pressed', 'true')
        .removeClass('bg-white text-slate-700 border-slate-200')
        .addClass('bg-slate-900 text-white border-slate-900');

      $('.fleet-grid-item').each(function () {
        var seats = parseInt($(this).attr('data-seats'), 10);
        var id = $(this).attr('data-id');
        var show =
          filter === 'all' ||
          (filter === 'compact' && (id === 'hatchback' || id === 'sedan')) ||
          (filter === 'suv' && (id === 'suv' || id === 'premium_suv')) ||
          (filter === 'luxury' && id === 'luxury') ||
          (filter === 'group' && seats >= 7);
        $(this).toggleClass('hidden', !show);
      });
    });

    // Booking Checkout Validation
    $('#checkout-booking-form').on('submit', function (e) {
      var $form = $(this);
      var $err = $('#checkout-error-banner');
      var name = $.trim($form.find('[name="customer_name"]').val());
      var phone = $.trim($form.find('[name="customer_phone"]').val());
      var address = $.trim($form.find('[name="pickup_address"]').val());
      var terms = $form.find('[name="accept_terms"]').is(':checked');

      if (!name || !phone || phone.replace(/\D/g, '').length < 8 || !address || !terms) {
        e.preventDefault();
        var msg = 'Please complete all required fields and accept the terms to continue.';
        if (phone && phone.replace(/\D/g, '').length < 8) {
          msg = 'Please enter a valid mobile number (at least 8 digits).';
        } else if (!terms) {
          msg = 'Please accept the demonstration booking terms to proceed.';
        }
        $err.removeClass('hidden').text(msg);
        $err[0].scrollIntoView({ block: 'center' });
        return;
      }
      $err.addClass('hidden');
    });
  });
})(jQuery);
