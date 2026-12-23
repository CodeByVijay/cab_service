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

      // Lightweight, data-driven city selection.
      // Mobile (<=1024px) opens a dedicated full-screen modal sheet.
      // Desktop (>=1025px) uses an inline viewport-safe dropdown.
      var $cityInputs = $form.find('input[data-city-options]');
      var swapButton = document.getElementById('swap-cities-btn');
      var openCityInput = null;
      var cityHighlight = -1;
      var mobileCitySheet = null;
      var mobileCitySearch = null;
      var mobileCityClear = null;
      var mobileCityTitle = null;
      var mobileCityPopular = null;
      var mobileCityList = null;
      var mobileCityScrollLock = 0;

      function cityOptions(input) {
        try { return JSON.parse(input.getAttribute('data-city-options')) || []; } catch (ignore) { return []; }
      }
      function escapeRegExp(str) {
        return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
      }
      function appendHighlightedText(parent, text, needle) {
        if (!needle) {
          parent.textContent = text;
          return;
        }
        var re = new RegExp('(' + escapeRegExp(needle) + ')', 'ig');
        var parts = text.split(re);
        parts.forEach(function (part) {
          if (!part) return;
          if (part.toLowerCase() === needle.toLowerCase()) {
            var mark = document.createElement('mark');
            mark.className = 'city-match';
            mark.textContent = part;
            parent.appendChild(mark);
          } else {
            parent.appendChild(document.createTextNode(part));
          }
        });
      }
      function getCitySheetHeading(input) {
        if (input.id === 'bf-from') return 'Choose Pickup City';
        if (input.id === 'bf-to') return 'Choose Destination City';
        if (input.id === 'bf-city') return 'Choose Service City';
        return input.labels && input.labels[0] ? 'Choose ' + input.labels[0].textContent.trim() : 'Choose City';
      }
      function ensureMobileCitySheet() {
        if (mobileCitySheet) return mobileCitySheet;
        var sheet = document.createElement('div');
        sheet.id = 'mobile-city-sheet';
        sheet.className = 'mobile-city-sheet';
        sheet.setAttribute('role', 'dialog');
        sheet.setAttribute('aria-modal', 'true');
        sheet.setAttribute('aria-labelledby', 'mobile-city-sheet-title');
        sheet.setAttribute('aria-hidden', 'true');
        sheet.innerHTML =
          '<div class="city-sheet-header">' +
            '<div class="city-sheet-top">' +
              '<button type="button" class="city-sheet-close" aria-label="Go back">' +
                '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>' +
              '</button>' +
              '<h2 id="mobile-city-sheet-title" class="city-sheet-title">Choose City</h2>' +
              '<button type="button" class="city-sheet-close city-sheet-dismiss" aria-label="Close city selector">' +
                '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>' +
              '</button>' +
            '</div>' +
            '<div class="city-sheet-search-wrap">' +
              '<svg class="city-sheet-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>' +
              '<input type="search" class="city-sheet-search" placeholder="Search city name..." autocomplete="off" autocorrect="off" autocapitalize="words" spellcheck="false" aria-label="Search cities">' +
              '<button type="button" class="city-sheet-clear" aria-label="Clear search" hidden>' +
                '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>' +
              '</button>' +
            '</div>' +
          '</div>' +
          '<div class="city-sheet-body">' +
            '<div class="city-sheet-popular">' +
              '<p class="city-sheet-section-label">Popular cities</p>' +
              '<div class="city-sheet-chips"></div>' +
            '</div>' +
            '<p class="city-sheet-section-label city-sheet-results-label">All cities</p>' +
            '<div class="city-sheet-list" role="listbox" aria-label="City results"></div>' +
          '</div>';
        document.body.appendChild(sheet);

        mobileCitySheet = sheet;
        mobileCityTitle = sheet.querySelector('.city-sheet-title');
        mobileCitySearch = sheet.querySelector('.city-sheet-search');
        mobileCityClear = sheet.querySelector('.city-sheet-clear');
        mobileCityPopular = sheet.querySelector('.city-sheet-popular');
        mobileCityList = sheet.querySelector('.city-sheet-list');

        sheet.querySelectorAll('.city-sheet-close').forEach(function (closeBtn) {
          closeBtn.addEventListener('click', function () {
            closeCitySelector(true);
          });
        });
        mobileCityClear.addEventListener('click', function () {
          mobileCitySearch.value = '';
          mobileCityClear.hidden = true;
          renderMobileCityList(openCityInput, '');
          mobileCitySearch.focus();
        });
        mobileCitySearch.addEventListener('input', function () {
          mobileCityClear.hidden = !mobileCitySearch.value;
          renderMobileCityList(openCityInput, mobileCitySearch.value);
        });
        sheet.addEventListener('keydown', function (event) {
          if (event.key === 'Escape') {
            event.preventDefault();
            closeCitySelector(true);
          } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            var rows = Array.from(mobileCityList.querySelectorAll('.city-sheet-row'));
            if (!rows.length) return;
            event.preventDefault();
            var idx = rows.indexOf(document.activeElement);
            var step = event.key === 'ArrowDown' ? 1 : -1;
            var next = idx === -1 ? (step === 1 ? 0 : rows.length - 1) : (idx + step + rows.length) % rows.length;
            rows[next].focus();
          }
        });
        sheet.addEventListener('click', function (event) {
          var btn = event.target.closest('[data-city-value]');
          if (!btn || !openCityInput) return;
          openCityInput.value = btn.getAttribute('data-city-value');
          openCityInput.dispatchEvent(new Event('change', { bubbles: true }));
          clearErrors();
          closeCitySelector(true);
        });

        return sheet;
      }
      function renderMobileCityList(input, query) {
        if (!input || !mobileCityList) return;
        var cities = cityOptions(input);
        var needle = $.trim(query || '');
        var lower = needle.toLowerCase();
        var currentVal = $.trim(input.value || '').toLowerCase();

        // Popular chips (first 6 cities from existing dataset when search is empty)
        var chipsWrap = mobileCityPopular.querySelector('.city-sheet-chips');
        if (!needle && cities.length) {
          mobileCityPopular.hidden = false;
          chipsWrap.innerHTML = '';
          cities.slice(0, 6).forEach(function (city) {
            var chip = document.createElement('button');
            chip.type = 'button';
            chip.className = 'city-sheet-chip' + (currentVal === city.toLowerCase() ? ' is-selected' : '');
            chip.setAttribute('data-city-value', city);
            chip.textContent = city;
            chipsWrap.appendChild(chip);
          });
        } else {
          mobileCityPopular.hidden = true;
        }

        var resultsLabel = mobileCitySheet.querySelector('.city-sheet-results-label');
        var matches = cities.filter(function (city) {
          return city.toLowerCase().indexOf(lower) !== -1;
        });
        resultsLabel.textContent = needle ? (matches.length + ' result' + (matches.length === 1 ? '' : 's')) : 'All cities';

        mobileCityList.innerHTML = '';
        if (!matches.length) {
          var empty = document.createElement('div');
          empty.className = 'city-sheet-empty';
          empty.setAttribute('role', 'status');
          empty.innerHTML =
            '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/><path d="M8 11h6"/></svg>' +
            '<strong>No cities found</strong>' +
            '<p>Try another spelling or pick from popular cities.</p>' +
            '<button type="button" class="city-sheet-reset">Show all cities</button>';
          empty.querySelector('.city-sheet-reset').addEventListener('click', function () {
            mobileCitySearch.value = '';
            mobileCityClear.hidden = true;
            renderMobileCityList(openCityInput, '');
            mobileCitySearch.focus();
          });
          mobileCityList.appendChild(empty);
          return;
        }

        matches.forEach(function (city) {
          var isSelected = currentVal === city.toLowerCase();
          var row = document.createElement('button');
          row.type = 'button';
          row.className = 'city-sheet-row' + (isSelected ? ' is-selected' : '');
          row.setAttribute('role', 'option');
          row.setAttribute('aria-selected', String(isSelected));
          row.setAttribute('data-city-value', city);

          var icon = document.createElement('span');
          icon.className = 'city-sheet-row-icon';
          icon.setAttribute('aria-hidden', 'true');
          icon.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>';

          var label = document.createElement('span');
          label.className = 'city-sheet-row-name';
          appendHighlightedText(label, city, needle);

          row.appendChild(icon);
          row.appendChild(label);

          if (isSelected) {
            var check = document.createElement('span');
            check.className = 'city-sheet-check';
            check.setAttribute('aria-hidden', 'true');
            check.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>';
            row.appendChild(check);
          }

          mobileCityList.appendChild(row);
        });
      }
      function openMobileCitySheet(input) {
        var sheet = ensureMobileCitySheet();
        openCityInput = input;
        mobileCityScrollLock = window.scrollY;
        mobileCityTitle.textContent = getCitySheetHeading(input);
        mobileCitySearch.value = '';
        mobileCityClear.hidden = true;
        renderMobileCityList(input, '');
        sheet.setAttribute('aria-hidden', 'false');
        document.body.style.top = -mobileCityScrollLock + 'px';
        document.body.classList.add('city-sheet-open');
        sheet.getBoundingClientRect();
        sheet.classList.add('is-open');
        input.setAttribute('aria-expanded', 'true');
        syncCitySheetViewport();
        window.setTimeout(function () {
          if (openCityInput && mobileCitySheet.classList.contains('is-open')) {
            mobileCitySearch.focus({ preventScroll: true });
          }
        }, 120);
      }
      function syncCitySheetViewport() {
        if (!mobileCitySheet || !mobileCitySheet.classList.contains('is-open')) return;
        var vv = window.visualViewport;
        if (vv) {
          mobileCitySheet.style.height = vv.height + 'px';
          mobileCitySheet.style.top = vv.offsetTop + 'px';
        } else {
          mobileCitySheet.style.removeProperty('height');
          mobileCitySheet.style.removeProperty('top');
        }
      }
      function closeCitySelector(restoreFocus) {
        var prevInput = openCityInput;
        if (mobileCitySheet && mobileCitySheet.classList.contains('is-open')) {
          mobileCitySheet.classList.remove('is-open');
          mobileCitySheet.setAttribute('aria-hidden', 'true');
          mobileCitySheet.style.removeProperty('height');
          mobileCitySheet.style.removeProperty('top');
          document.body.classList.remove('city-sheet-open');
          document.body.style.removeProperty('top');
          window.scrollTo({ top: mobileCityScrollLock, behavior: 'instant' });
          if (prevInput) prevInput.setAttribute('aria-expanded', 'false');
          openCityInput = null;
          if (restoreFocus && prevInput) prevInput.focus({ preventScroll: true });
          return;
        }
        closeCityDropdown();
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
        var gap = 6;
        var below = viewportBottom - rect.bottom - 2 * gap;
        var above = rect.top - viewportTop - 2 * gap;
        var preferredHeight = Math.min(280, list.scrollHeight + 2);
        var openAbove = below < preferredHeight && above > below;
        var height = Math.max(0, Math.min(280, openAbove ? above : below));
        var width = Math.min(Math.max(rect.width, 260), Math.min(360, viewportWidth - 16));
        var left = Math.max(viewportLeft + 8, Math.min(rect.left, viewportLeft + viewportWidth - width - 8));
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
        var needle = $.trim(query || '');
        var lower = needle.toLowerCase();
        var matches = cityOptions(input).filter(function (city) { return city.toLowerCase().indexOf(lower) !== -1; });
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
            option.innerHTML = '<span class="location-option-icon" aria-hidden="true"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg></span><span></span>';
            appendHighlightedText(option.lastChild, city, needle);
            list.appendChild(option);
          });
        }
        cityHighlight = -1;
        list.scrollTop = 0;
        input.removeAttribute('aria-activedescendant');
        positionCityDropdown(input, list);
      }
      function openCityDropdown(input, query) {
        if (mobileLayout.matches) {
          openMobileCitySheet(input);
          return;
        }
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
        input.addEventListener('focus', function () {
          if (mobileLayout.matches) return;
          openCityDropdown(input);
        });
        input.addEventListener('click', function () {
          if (mobileLayout.matches) {
            input.blur();
            openMobileCitySheet(input);
            return;
          }
          if (openCityInput !== input) openCityDropdown(input);
        });
        input.addEventListener('input', function () {
          if (mobileLayout.matches) return;
          openCityDropdown(input, input.value);
        });
        input.addEventListener('keydown', function (event) {
          if (mobileLayout.matches) {
            if (event.key === 'Enter' || event.key === ' ') {
              event.preventDefault();
              openMobileCitySheet(input);
            }
            return;
          }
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
        if (mobileCitySheet && mobileCitySheet.classList.contains('is-open')) return;
        if (!event.target.closest('.location-combobox') && !event.target.closest('.location-dropdown')) closeCityDropdown();
      });
      var positionFrame;
      function updateCityPosition() {
        if (mobileCitySheet && mobileCitySheet.classList.contains('is-open')) {
          if (!mobileLayout.matches) {
            closeCitySelector(false);
            return;
          }
          syncCitySheetViewport();
          return;
        }
        if (!openCityInput || positionFrame) return;
        positionFrame = window.requestAnimationFrame(function () {
          positionFrame = null;
          if (openCityInput && !mobileLayout.matches) {
            positionCityDropdown(openCityInput, document.getElementById(openCityInput.getAttribute('aria-controls')));
          }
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
          swapMotion = icon.animate([{ transform: 'rotate(90deg) scale(0.88)', opacity: 0.7 }, { transform: 'rotate(270deg) scale(1)', opacity: 1 }], {
            duration: 240, easing: 'cubic-bezier(.22, .7, .25, 1)',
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
