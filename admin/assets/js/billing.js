(function ($) {
  'use strict';

  function coordinate(form) {
    if (form.dataset.companySettings === 'tax') {
      var tax = form.elements.enabled.checked;
      var gst = form.elements.gst.checked;
      var financial = form.elements.year_basis.value === 'financial';
      var fields = { approved: tax, gstin: gst, state: gst, state_code: gst, label: tax && !gst,
        rate: tax, taxable_codes: tax, financial_month: financial };
      var optional = {utgst: gst, allow_exemption: tax, effective_from: tax, effective_to: tax, place: tax};
      $.each($.extend({}, fields, optional), function (name, visible) {
        var input = form.elements[name];
        input.closest('[data-billing-field]').hidden = !visible;
        input.disabled = !visible;
        input.required = visible && Object.prototype.hasOwnProperty.call(fields, name);
        if (input.tagName === 'SELECT' && window.VeloCabAdmin) window.VeloCabAdmin.refreshSelect(input);
      });
    }
    var purpose = form.elements.purpose;
    var method = form.elements.method;
    var reference = form.elements.reference;
    var amount = form.elements.amount;
    if (purpose && amount) {
      var full = purpose.value === 'full';
      amount.disabled = full;
      amount.required = !full;
      amount.closest('[data-billing-field]').hidden = full;
    }
    if (method && reference) {
      reference.required = Boolean(method.value && method.value !== 'cash' && method.value !== 'other');
    }
  }

  function balance(form) {
    var choice = form.elements.booking_id || form.elements.payment_id;
    var output = form.querySelector('[data-billing-balance]');
    if (!choice || !output) return;
    if (form.billingRequest) form.billingRequest.abort();
    output.hidden = true;
    if (!choice.value) return;
    var key = choice.name === 'booking_id' ? 'booking' : 'payment';
    form.billingRequest = $.getJSON(form.dataset.balanceUrl + '&' + key + '=' + encodeURIComponent(choice.value))
      .done(function (data) {
        if (!data) return;
        output.textContent = data.label + ' ' + data.currency + ' ' + data.amount;
        output.hidden = false;
      });
  }

  $(function () {
    $('[data-billing-transaction]').each(function () {
      var form = this;
      coordinate(form);
      balance(form);
      var searchTimer;
      var searchRequest;
      $(form).on('input.billing', '[data-billing-lookup]', function () {
        var search = this.value;
        var choice = form.elements.booking_id || form.elements.payment_id;
        var key = choice.name === 'booking_id' ? 'booking' : 'payment';
        var endpoint = form.dataset.balanceUrl.replace('&balance=1', '');
        window.clearTimeout(searchTimer);
        if (searchRequest) searchRequest.abort();
        searchTimer = window.setTimeout(function () {
          searchRequest = $.getJSON(endpoint + '&lookup=' + encodeURIComponent(search) + '&' + key + '=' + encodeURIComponent(choice.value))
            .done(function (records) {
              var previous = choice.value;
              choice.options.length = 1;
              records.forEach(function (record) {
                choice.add(new Option(record.label, record.id, false, String(record.id) === previous));
              });
              window.VeloCabAdmin.refreshSelect(choice);
              balance(form);
            });
        }, 200);
      });
      $(form).on('change.billing', function (event) {
        coordinate(form);
        if (event.target.name === 'booking_id' || event.target.name === 'payment_id') balance(form);
      }).on('reset.billing', function () {
        window.setTimeout(function () {
          coordinate(form);
          balance(form);
          $(form).find('select').each(function () { window.VeloCabAdmin.refreshSelect(this); });
        }, 0);
      }).on('submit.billing', function () {
        $(form).find('button[type=submit],button:not([type])').prop('disabled', true).attr('aria-busy', 'true');
      });
    });
    $('[data-billing-dismiss]').on('click.billing', function () { $(this).closest('.adm-alert').remove(); });
    $('[data-billing-print]').on('click.billing', function () { window.print(); });
  });
})(jQuery);

jQuery(function ($) {
    $('[data-booking-policy]').each(function () {
        var form = this;
        var mode = form.elements.mode;
        var update = function () {
            $(form).find('[data-policy-modes]').each(function () {
                var visible = this.dataset.policyModes.split(' ').indexOf(mode.value) !== -1;
                this.hidden = !visible;
                $(this).find(':input').prop('disabled', !visible).prop('required',
                    visible && (this.dataset.policyModes === 'fixed percentage' || this.dataset.policyModes === 'distance time' || this.dataset.policyModes === 'waiver'));
            });
        };
        $(mode).on('change', update);
        $(form).on('reset', function () { window.setTimeout(update, 0); });
        update();
    });
});

jQuery(function ($) {
    $('[data-payment-cash]').each(function () {
        var fields = $(this);
        var form = $(this).closest('form');
        var update = function () {
            var visible = form.find('[name=method]').val() === 'cash';
            fields.prop('hidden', !visible).find(':input').prop('disabled', !visible);
        };
        form.on('change', '[name=method]', update);
        form.on('reset', function () { window.setTimeout(update, 0); });
        update();
    });
});


jQuery(function ($) {
    $('[data-proof-requirements]').each(function () {
        var form = this;
        var requirements = JSON.parse(form.dataset.proofRequirements);
        var update = function () {
            var method = form.elements.method.value;
            var rule = requirements[method] || {};
            form.elements.reference.required = method === 'cheque' || Boolean(rule.reference_required);
            form.elements.proof.required = Boolean(rule.screenshot_required);
        };
        $(form).on('change', '[name=method]', update);
        $(form).on('reset', function () { window.setTimeout(update, 0); });
        update();
    });
});
