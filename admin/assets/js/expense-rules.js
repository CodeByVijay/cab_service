(function ($) {
  'use strict';

  $(function () {
    var form = document.querySelector('[data-expense-rule]');
    if (!form) return;
    var type = form.elements.expense_type_id;
    var treatment = form.elements.treatment;
    var amount = form.elements.amount;
    var options = $(treatment).find('option').clone();

    function sync() {
      var selected = type.options[type.selectedIndex];
      var allowed = JSON.parse(selected.dataset.treatments || '[]');
      var previous = treatment.value;
      $(treatment).empty().append(options.filter(function () {
        return !this.value || allowed.indexOf(this.value) !== -1;
      }).clone()).val(previous);
      if (!treatment.value) treatment.value = '';
      treatment.disabled = !type.value;
      treatment.required = Boolean(type.value);
      if (window.VeloCabAdmin) window.VeloCabAdmin.refreshSelect(treatment);
      var fixed = treatment.value === 'fixed';
      amount.closest('[data-billing-field]').hidden = !fixed;
      amount.disabled = !fixed;
      amount.required = fixed;
      if (!fixed) amount.value = '';
    }

    $(form).on('change.expense', 'select', sync).on('reset.expense', function () {
      window.setTimeout(function () {
        if (window.VeloCabAdmin) window.VeloCabAdmin.refreshSelect(type);
        sync();
      }, 0);
    });
    sync();
  });
})(jQuery);
