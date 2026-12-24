(function ($) {
  'use strict';

  function refresh($select) {
    if ($select.length && window.VeloCabAdmin) {
      window.VeloCabAdmin.refreshSelect($select[0]);
    }
  }

  $(function () {
    var $crm = $('#crm-form');
    var $customer = $crm.find('[name=customer_id]');
    var $related = $crm.find('[name=enquiry_id], [name=booking_id]');
    $related.each(function () { $(this).data('crm-options', $(this).find('option').clone()); });

    function syncEnquiries() {
      var customer = $customer.val();
      $related.each(function () {
        var $select = $(this);
        var current = $select.val();
        var options = $select.data('crm-options').filter(function () {
          return !this.value || $(this).attr('data-parent') === customer;
        });
        $select.empty().append(options.clone()).val(current);
        if (!$select.val()) { $select.val(''); }
        $select.prop('disabled', !customer);
        refresh($select);
      });
    }

    function syncLost() {
      var $reason = $crm.find('[name=lost_reason]');
      var lost = $crm.find('[name=status]').val() === 'lost';
      $reason.prop({ disabled: !lost, required: lost }).closest('.adm-field').toggle(lost);
      if (!lost) {
        $reason.val('');
      }
    }

    if ($related.length) {
      $customer.on('change', syncEnquiries);
      syncEnquiries();
    }
    $crm.on('change', '[name=status]', syncLost).on('reset', function () {
      window.setTimeout(function () {
        if ($related.length) {
          syncEnquiries();
        }
        syncLost();
      }, 0);
    });
    syncLost();
  });
})(jQuery);

(function ($) {
  'use strict';
  $(function () {
    var $form = $('#booking-request-form');
    if (!$form.length) { return; }
    var $mode = $form.find('[name=service]');
    var names = ['area_id','terminal_id','package_id','fare_rule_id'];
    var source = {};
    $.each(names, function (_, name) {
      source[name] = $form.find('[name='+name+'] option').clone();
    });

    function field(name) { return $form.find('[name='+name+']'); }

    function refresh($select) {
      if ($select.length && window.VeloCabAdmin) {
        window.VeloCabAdmin.refreshSelect($select[0]);
      }
    }

    function options(name, matches) {
      var $select = field(name);
      var current = $select.val();
      $select.empty().append(source[name].filter(function () { return !this.value || matches($(this)); }).clone()).val(current);
      if (!$select.val()) { $select.val(''); }
    }

    function sync() {
      var mode = $mode.val() || '';
      $form.find('[data-booking-modes]').each(function () {
        var $wrap = $(this);
        var scope = $wrap.attr('data-booking-modes');
        var show = !scope || scope.split(' ').indexOf(mode) !== -1;
        $wrap.prop('hidden', !show).toggle(show);
        $wrap.find(':input').prop('disabled', !show);
        if (!show) { $wrap.find(':input').val('').prop('required', false); }
      });
      options('area_id', function ($o) {
        return (!$o.attr('data-city') || !field('location_id').val() || $o.attr('data-city') === field('location_id').val())
          && $o.attr(mode === 'hourly' ? 'data-hourly' : 'data-local') === '1';
      });
      options('terminal_id', function ($o) {
        return $o.attr('data-airport') === field('airport_id').val()
          && ($o.attr('data-transfer') === 'both' || $o.attr('data-transfer') === field('direction').val());
      });
      var location = field('location_id').val() || field('area_id').find(':selected').attr('data-city');
      options('package_id', function ($o) {
        return $o.attr('data-category') === field('category_id').val()
          && (($o.attr('data-area') !== '0' && $o.attr('data-area') === field('area_id').val())
            || ($o.attr('data-area') === '0' && $o.attr('data-city') === location));
      });
      options('fare_rule_id', function ($o) {
        return $o.attr('data-service') === mode && $o.attr('data-category') === field('category_id').val();
      });
      $.each(['pickup_at','category_id','pickup_id','drop_id','return_at','airport_id','direction','package_id','name','mobile','pickup_address','drop_address','passengers','terms'], function (_, name) {
        var $field = field(name);
        $field.prop('required', !$field.prop('disabled'));
      });
      $form.find('select').each(function () { refresh($(this)); });
      $('#package-included').text(field('package_id').find(':selected').attr('data-included') || '');
    }

    $form.on('change', 'select', sync);
    field('customer_id').on('change', function () {
      var contact = $(this).find(':selected').data('contact');
      if ($(this).find(':selected').attr('data-customer-type') !== 'corporate' && contact && typeof contact === 'object') {
        $.each(contact, function (name, value) { field(name).val(value || ''); });
      }
    });
    var quoteFields = '[name=customer_id],[name=service],[name=category_id],[name=pickup_id],[name=drop_id],[name=location_id],[name=area_id],[name=airport_id],[name=terminal_id],[name=direction],[name=package_id],[name=fare_rule_id],[name=pickup_at],[name=return_at],[name=distance_km],[name=duration_minutes],[name=waiting_minutes],[name=coupon]';
    $form.on('input change', quoteFields, function () { $('#submit-booking-request').prop('disabled', true); });
    $form.on('reset', function () {
      window.setTimeout(function () { sync(); $('#submit-booking-request').prop('disabled', true); }, 0);
    });
    sync();
  });
})(jQuery);
