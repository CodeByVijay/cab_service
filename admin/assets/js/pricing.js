/**
 * VeloCab Admin — Pricing Forms Conditional Coordination
 * Reuses window.VeloCabAdmin.refreshSelect() and existing .vc-select / .vc-radio-group components.
 * Never calculates authoritative fare totals in JavaScript.
 */
(function ($) {
  'use strict';

  function refreshSelect($el) {
    if ($el && $el.length && window.VeloCabAdmin && typeof window.VeloCabAdmin.refreshSelect === 'function') {
      window.VeloCabAdmin.refreshSelect($el[0]);
    }
  }

  function getFieldWrap($form, name) {
    return $form.find('[data-pricing-field="' + name + '"]');
  }

  function getControlValue($form, name) {
    var $radio = $form.find('input[type="radio"][name="' + name + '"]');
    if ($radio.length) {
      return $radio.filter(':checked').val() || '';
    }
    var $el = $form.find('[name="' + name + '"]');
    return $el.length ? String($el.val() || '') : '';
  }

  function setFieldError($wrap, message) {
    var $err = $wrap.find('.pricing-field-error');
    if (message) {
      $wrap.addClass('is-invalid');
      $err.text(message).prop('hidden', false);
    } else {
      $wrap.removeClass('is-invalid');
      $err.text('').prop('hidden', true);
    }
  }

  function toggleField($form, name, show, isRequired) {
    var $wrap = getFieldWrap($form, name);
    if (!$wrap.length) {
      return;
    }
    $wrap.toggleClass('pricing-field-hidden', !show);
    var $controls = $wrap.find('input, select, textarea');
    $controls.prop('disabled', !show);
    if (typeof isRequired === 'boolean') {
      $controls.prop('required', show && isRequired);
      $wrap.attr('data-pricing-required', show && isRequired ? '1' : '0');
    }
    if (!show) {
      setFieldError($wrap, '');
    }
    $wrap.find('select').each(function () {
      refreshSelect($(this));
    });
  }

  function filterTerminals($form, terminalArchive, preserveCurrent) {
    var $airport = $form.find('select[name="airport_id"]');
    var $terminal = $form.find('select[name="terminal_id"]');
    if (!$airport.length || !$terminal.length || !terminalArchive.length) {
      return;
    }
    var selectedCode = $.trim($airport.find('option:selected').attr('data-airport-code') || '');
    var currentVal = preserveCurrent ? String($terminal.val() || '') : String($terminal.val() || '');
    var stillValid = false;

    $terminal.empty();
    terminalArchive.forEach(function (item) {
      var keep = item.value === '' || (selectedCode !== '' && item.code === selectedCode);
      if (!keep) {
        return;
      }
      var $opt = $('<option></option>').val(item.value).text(item.text);
      if (item.code) {
        $opt.attr('data-airport-code', item.code);
      }
      if (item.value !== '' && item.value === currentVal) {
        stillValid = true;
      }
      $terminal.append($opt);
    });

    if (stillValid) {
      $terminal.val(currentVal);
    } else if (currentVal !== '' && selectedCode !== '') {
      $terminal.val('');
    } else {
      $terminal.val('');
    }
    refreshSelect($terminal);
  }

  function filterFareRules($form, ruleArchive) {
    var $service = $form.find('[name="service"]');
    var $category = $form.find('select[name="category_id"]');
    var $rule = $form.find('select[name="fare_rule_id"]');
    if (!$rule.length || !ruleArchive.length) {
      return;
    }
    var serviceVal = String($service.val() || 'all');
    var catVal = String($category.val() || '');
    var catLabel = '';
    if (catVal !== '') {
      catLabel = $.trim($category.find('option:selected').text().replace(/\s*\(inactive\)\s*$/i, ''));
    }
    var currentVal = String($rule.val() || '');
    var stillValid = false;

    $rule.empty();
    ruleArchive.forEach(function (item) {
      var matchService = serviceVal === '' || serviceVal === 'all' || item.service === serviceVal;
      var matchCat = catLabel === '' || item.category === catLabel;
      var keep = item.value === '' || (matchService && matchCat);
      if (!keep) {
        return;
      }
      var $opt = $('<option></option>').val(item.value).text(item.text);
      if (item.service) {
        $opt.attr('data-rule-service', item.service);
      }
      if (item.category) {
        $opt.attr('data-rule-category', item.category);
      }
      if (item.value !== '' && item.value === currentVal) {
        stillValid = true;
      }
      $rule.append($opt);
    });

    $rule.val(stillValid ? currentVal : '');
    refreshSelect($rule);
  }

  function syncFareRuleForm($form, key) {
    var method = getControlValue($form, 'method');
    var garage = getControlValue($form, 'distance_basis') === 'garage';
    var season = getControlValue($form, 'season');
    toggleField($form, 'garage_out_km', garage, garage);
    toggleField($form, 'garage_return_km', garage, garage);
    toggleField($form, 'empty_return_km', !garage, false);
    toggleField($form, 'weekday_mask', true, season === 'weekend');
    toggleField($form, 'ends_on', true, season === 'seasonal' || season === 'festival');
    var minKm = $.trim($form.find('[name="min_km"]').val() || '');
    var minDailyKm = $.trim($form.find('[name="min_daily_km"]').val() || '');
    var hasMinKm = (minKm !== '' && parseFloat(minKm) > 0) || (minDailyKm !== '' && parseFloat(minDailyKm) > 0);

    if (key === 'hourly') {
      toggleField($form, 'base_amount', true, true);
      toggleField($form, 'included_minutes', true, true);
      toggleField($form, 'included_km', true, true);
      toggleField($form, 'extra_hour_rate', true, false);
      toggleField($form, 'extra_km_rate', true, false);
      return;
    }

    if (method === 'fixed') {
      toggleField($form, 'base_amount', true, true);
      toggleField($form, 'km_rate', false, false);
      toggleField($form, 'extra_km_rate', true, hasMinKm || garage || Number($form.find('[name=empty_return_km]').val()) > 0);
    } else if (method === 'distance') {
      toggleField($form, 'base_amount', true, false);
      toggleField($form, 'km_rate', true, true);
      toggleField($form, 'extra_km_rate', false, false);
    } else {
      toggleField($form, 'base_amount', true, false);
      toggleField($form, 'km_rate', false, false);
      toggleField($form, 'extra_km_rate', false, false);
    }
  }

  function syncChargesForm($form, currency) {
    var kind = getControlValue($form, 'kind');
    var code = $.trim($form.find('[name="code"]').val() || '').toLowerCase();
    var nightFrom = $.trim($form.find('[name="night_from"]').val() || '');
    var nightTo = $.trim($form.find('[name="night_to"]').val() || '');
    var $amount = $form.find('input[name="amount"]');
    var $addon = $form.find('[data-pricing-addon-for="amount"]');
    var $billing = $form.find('select[name="billing"]');

    if (kind === 'actual') {
      toggleField($form, 'amount', false, false);
    } else {
      toggleField($form, 'amount', true, kind !== '');
      if (kind === 'percent') {
        $addon.text('%');
        $amount.attr('max', '100');
      } else {
        var unitMap = {
          'fixed': currency,
          'per-km': currency + '/km',
          'per-hour': currency + '/hr',
          'per-day': currency + '/day'
        };
        $addon.text(unitMap[kind] || currency);
        $amount.removeAttr('max');
      }
    }

    if ($billing.length) {
      var restrictActual = kind === 'actual';
      $billing.find('option').each(function () {
        var v = $(this).val();
        var disableOpt = restrictActual && (v === 'included' || v === 'estimate');
        $(this).prop('disabled', disableOpt);
      });
      var curBilling = String($billing.val() || '');
      if (restrictActual && (curBilling === 'included' || curBilling === 'estimate')) {
        $billing.val('');
      }
      refreshSelect($billing);
    }

    var nightRequired = code === 'night' || nightFrom !== '' || nightTo !== '';
    toggleField($form, 'night_from', true, nightRequired);
    toggleField($form, 'night_to', true, nightRequired);
  }

  function syncDiscountsForm($form, currency) {
    var kind = getControlValue($form, 'kind');
    var $amount = $form.find('input[name="amount"]');
    var $addon = $form.find('[data-pricing-addon-for="amount"]');
    if (kind === 'percent') {
      $addon.text('%');
      $amount.attr('max', '100');
      toggleField($form, 'maximum_discount', true, false);
    } else {
      $addon.text(currency);
      $amount.removeAttr('max');
      toggleField($form, 'maximum_discount', true, false);
    }
  }

  function initPricingForm() {
    var $form = $('#pricing-pricing-form');
    if (!$form.length || $form.data('pricingInit')) {
      return;
    }
    $form.data('pricingInit', true);

    var key = $form.attr('data-pricing-key') || '';
    var mode = $form.attr('data-pricing-mode') || '';
    var currency = $form.attr('data-pricing-currency') || '';

    var terminalArchive = [];
    var $terminal = $form.find('select[name="terminal_id"]');
    if ($terminal.length) {
      $terminal.find('option').each(function () {
        terminalArchive.push({
          value: $(this).val(),
          text: $(this).text(),
          code: $(this).attr('data-airport-code') || ''
        });
      });
    }

    var ruleArchive = [];
    var $rule = $form.find('select[name="fare_rule_id"]');
    if ($rule.length) {
      $rule.find('option').each(function () {
        ruleArchive.push({
          value: $(this).val(),
          text: $(this).text(),
          service: $(this).attr('data-rule-service') || '',
          category: $(this).attr('data-rule-category') || ''
        });
      });
    }

    function syncAll() {
      if (key === 'airport') {
        filterTerminals($form, terminalArchive, true);
      }
      if (mode === 'preview') {
        return;
      }
      if (key === 'charges') {
        syncChargesForm($form, currency);
        filterFareRules($form, ruleArchive);
      } else if (key === 'discounts') {
        syncDiscountsForm($form, currency);
      } else {
        syncFareRuleForm($form, key);
      }
    }

    $form.on('change', 'input[type="radio"], select', function () {
      var name = $(this).attr('name');
      var $wrap = $(this).closest('.adm-field');
      setFieldError($wrap, '');

      if (key === 'charges' && $(this).val() !== '') {
        if (name === 'location_id') {
          $form.find('select[name="route_id"], select[name="fare_rule_id"]').val('').each(function () {
            refreshSelect($(this));
          });
        } else if (name === 'route_id') {
          $form.find('select[name="location_id"], select[name="fare_rule_id"]').val('').each(function () {
            refreshSelect($(this));
          });
        } else if (name === 'fare_rule_id') {
          $form.find('select[name="location_id"], select[name="route_id"]').val('').each(function () {
            refreshSelect($(this));
          });
        }
      }

      if ((key === 'in-city' || key === 'hourly') && $(this).val() !== '') {
        if (name === 'location_id') {
          var $area = $form.find('select[name="area_id"]');
          if ($area.length) {
            $area.val('');
            refreshSelect($area);
          }
        } else if (name === 'area_id') {
          var $loc = $form.find('select[name="location_id"]');
          if ($loc.length) {
            $loc.val('');
            refreshSelect($loc);
          }
        }
      }

      syncAll();
    });

    $form.on('input', 'input, textarea', function () {
      var name = $(this).attr('name');
      setFieldError($(this).closest('.adm-field'), '');
      if (name === 'code' || name === 'night_from' || name === 'night_to' || name === 'min_km' || name === 'min_daily_km') {
        syncAll();
      }
    });

    $form.on('reset', function () {
      window.setTimeout(function () {
        $form.find('.adm-field').each(function () {
          setFieldError($(this), '');
        });
        syncAll();
      }, 0);
    });

    $form.on('submit', function (e) {
      var firstFocus = null;
      var hasError = false;

      $form.find('[data-pricing-field]').each(function () {
        var $wrap = $(this);
        if ($wrap.hasClass('pricing-field-hidden')) {
          return;
        }
        var isReq = $wrap.attr('data-pricing-required') === '1';
        var $radios = $wrap.find('input[type="radio"]');
        if ($radios.length) {
          if (isReq && !$radios.filter(':checked').length) {
            hasError = true;
            setFieldError($wrap, 'Please select an option.');
            if (!firstFocus) {
              firstFocus = $radios.first();
            }
          }
          return;
        }
        var $input = $wrap.find('input, select, textarea').first();
        if (!$input.length || $input.prop('disabled')) {
          return;
        }
        var val = $.trim($input.val() || '');
        if (isReq && val === '') {
          hasError = true;
          setFieldError($wrap, 'This field is required.');
          if (!firstFocus) {
            var $trigger = $input.data('vcTrigger');
            firstFocus = ($trigger && $trigger.length) ? $trigger : $input;
          }
          return;
        }
        if (val !== '' && $input.attr('type') === 'number') {
          var maxAttr = $input.attr('max');
          if (maxAttr !== undefined && maxAttr !== '' && parseFloat(val) > parseFloat(maxAttr)) {
            hasError = true;
            setFieldError($wrap, 'Value cannot exceed ' + maxAttr + '.');
            if (!firstFocus) {
              firstFocus = $input;
            }
          }
        }
      });

      if (hasError) {
        e.preventDefault();
        if (firstFocus && firstFocus.length) {
          firstFocus.focus();
        }
        if (window.VeloCabAdmin && typeof window.VeloCabAdmin.toast === 'function') {
          window.VeloCabAdmin.toast('Please review the highlighted fields.');
        }
        return;
      }

      if (mode === 'preview') {
        var $btn = $('#pricing-submit-btn');
        if ($btn.length) {
          $btn.text('Calculating...').prop('disabled', true);
          // Re-enable button name/value submission by keeping hidden operation input
          if (!$form.find('input[type="hidden"][name="operation"]').length) {
            $form.append('<input type="hidden" name="operation" value="estimate">');
          }
        }
      }
    });

    // Run after app.js initializes custom .vc-select wrappers
    window.setTimeout(syncAll, 20);
  }

  $(function () {
    initPricingForm();
  });
})(jQuery);
