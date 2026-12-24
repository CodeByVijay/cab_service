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
    if (form.dataset.companySettings === 'payments') {
      $(form).find('input[name^="method_"]').each(function () {
        var code = this.name.slice(7);
        var publish = form.elements['publish_' + code];
        if (!publish || publish.dataset.permissionLocked === '1') return;
        var active = Boolean(this.checked);
        var wrap = publish.closest('[data-billing-field]');
        if (wrap) wrap.hidden = !active;
        publish.disabled = !active;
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
    if (!choice.value) {
      var payment = form.elements.corporate_payment;
      if (payment) { payment.checked = false; payment.disabled = true; payment.closest('[data-corporate-payment]').hidden = true; }
      $(form).find('[data-booking-corporate-preview]').prop('hidden', true);
      return;
    }
    var key = choice.name === 'booking_id' ? 'booking' : 'payment';
    form.billingRequest = $.getJSON(form.dataset.balanceUrl + '&' + key + '=' + encodeURIComponent(choice.value))
      .done(function (data) {
        if (!data) return;
        var identity = data.corporate_identity;
        var details = data.corporate_details || {};
        var corporatePayment = form.elements.corporate_payment;
        if (corporatePayment) {
          corporatePayment.disabled = !identity;
          corporatePayment.closest('[data-corporate-payment]').hidden = !identity;
          if (!identity) corporatePayment.checked = false;
        }
        var preview = form.querySelector('[data-booking-corporate-preview]');
        if (preview) {
          preview.hidden = !identity;
          $(preview).find('[data-corporate-preview]').each(function () {
            var key = this.dataset.corporatePreview;
            this.value = identity ? (key === 'corp_company_name' ? (identity.company_legal_name || identity.name) : (details[key] || '')) : '';
            this.closest('.adm-field').hidden = !this.value;
          });
          ['billing_address','gstin'].forEach(function (key) {
            var input = form.elements[key];
            if (!input) return;
            input.readOnly = Boolean(identity);
            if (identity) input.value = identity[key] || (key === 'billing_address' ? identity.registered_address || '' : '');
            else if (input.dataset.corporateFilled === '1') input.value = '';
            input.dataset.corporateFilled = identity ? '1' : '0';
          });
        }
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
        var syncMark = function (input) {
            if (!input) return;
            var wrap = input.closest('.adm-field');
            var label = wrap && wrap.querySelector('.adm-label');
            if (!label) return;
            var mark = label.querySelector('[data-required-mark]');
            if (!mark) {
                mark = document.createElement('span');
                mark.setAttribute('data-required-mark', '');
                mark.setAttribute('aria-hidden', 'true');
                mark.textContent = ' *';
                label.appendChild(mark);
            }
            mark.hidden = !input.required;
        };
        var update = function () {
            var method = form.elements.method.value;
            var rule = requirements[method] || {};
            form.elements.reference.required = method === 'cheque' || Boolean(rule.reference_required);
            form.elements.proof.required = Boolean(rule.screenshot_required);
            syncMark(form.elements.reference);
            syncMark(form.elements.proof);
        };
        $(form).on('change', '[name=method]', update);
        $(form).on('reset', function () { window.setTimeout(update, 0); });
        update();
    });
});

jQuery(function ($) {
    $('[data-special-services]').each(function () {
        var form = this;
        var toggle = form.elements.enabled_school;
        var wrap = form.querySelector('[data-school-requirements]');
        var input = form.elements.school_requirements;
        if (!toggle || !wrap || !input) return;
        var update = function () {
            var active = Boolean(toggle.checked);
            wrap.hidden = !active;
            input.disabled = !active;
            input.required = active;
        };
        $(toggle).on('change', update);
        $(form).on('reset', function () { window.setTimeout(update, 0); });
        update();
    });
});

jQuery(function ($) {
    $('[data-billing-type-group]').each(function () {
        var group = this;
        var form = group.closest('form');
        var corpFields = group.querySelector('[data-corporate-billing-fields]');
        if (!corpFields) return;
        var update = function () {
            var selected = group.querySelector('input[name="billing_type"]:checked, input[type="hidden"][name="billing_type"]');
            var isCompany = Boolean(selected && selected.value === 'company');
            corpFields.hidden = !isCompany;
            $(corpFields).find(':input').each(function () {
                this.disabled = !isCompany;
                if (!isCompany) this.value = '';
            });
        };
        $(group).on('change', 'input[name="billing_type"]', update);
        if (form) $(form).on('reset', function () { window.setTimeout(update, 0); });
        update();
    });

    $('[data-send-document]').each(function () {
        var panel = this;
        var update = function () {
            var chosen = panel.querySelector('input[name="doc_recipient_type"]:checked');
            var type = chosen ? chosen.value : 'registered';
            $(panel).find('[data-doc-email-field]').each(function () {
                var show = this.dataset.docEmailField === type;
                this.hidden = !show;
                $(this).find(':input').each(function () {
                    this.disabled = !show;
                    this.required = show;
                    if (!show) this.value = '';
                });
            });
        };
        $(panel).on('change', 'input[name="doc_recipient_type"]', update);
        update();
    });

    $('[data-send-all-docs]').each(function () {
        var box = this;
        var $all = $(box).find('.js-doc-all');
        var $items = $(box).find('.js-doc-item');
        var syncAll = function () {
            var count = $items.filter(':checked').length;
            var total = $items.length;
            $all.prop('checked', total > 0 && count === total);
            $all.prop('indeterminate', count > 0 && count < total);
        };
        $all.on('change', function () {
            $items.prop('checked', this.checked);
            syncAll();
        });
        $items.on('change', syncAll);
        syncAll();
    });
});

jQuery(function ($) {
    $('[data-payment-cash]').each(function () {
        var section = $(this);
        var form = section.closest('form');
        function updateCollector() {
            var enabled = !section.prop('hidden');
            var type = form.find('[name=collector_type]').val();
            section.find('[data-collector-choice]').each(function () {
                var visible = enabled && this.dataset.collectorChoice === type;
                $(this).prop('hidden', !visible).find(':input').prop('disabled', !visible).prop('required', visible);
            });
        }
        form.on('change', '[name=method], [name=collector_type]', updateCollector);
        form.on('reset', function () { window.setTimeout(updateCollector, 0); });
        updateCollector();
    });
});
