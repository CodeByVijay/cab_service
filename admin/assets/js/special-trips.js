(function ($) {
  'use strict';
  $(function () {
    var form = document.querySelector('[data-special-quotation]');
    if (!form) return;

    function sync() {
      var type = form.elements.special_type ? form.elements.special_type.value : '';
      var visible = {
        requirements: Boolean(type),
        vehicles: ['group', 'wedding', 'event', 'multi-day'].indexOf(type) >= 0,
        recurring: type === 'employee' || type === 'school',
        railway: type === 'railway',
        school: type === 'school'
      };
      $(form).find('[data-special-field]').each(function () {
        var active = visible[this.dataset.specialField];
        this.hidden = !active;
        $(this).find(':input').each(function () {
          this.disabled = !active;
          this.required = active && this.name !== 'repeat_exceptions' && this.name !== 'vehicle_count';
        });
      });
      if (form.elements.return_at && type === 'open-return') form.elements.return_at.required = false;
      if (form.elements.duration_minutes && type === 'driver-only') form.elements.duration_minutes.required = true;
    }

    function syncExpenses() {
      $(form).find('[data-quotation-expense]').each(function () {
        var amount = form.elements[this.dataset.amount];
        var fixed = form.elements[this.dataset.treatment].value === 'fixed';
        amount.closest('[data-billing-field]').hidden = !fixed;
        amount.disabled = !fixed;
        amount.required = fixed;
        if (!fixed) amount.value = '';
      });
    }
    $(form).on('change.special', 'select', function () { sync(); syncExpenses(); }).on('reset.special', function () { window.setTimeout(function () { sync(); syncExpenses(); }, 0); });
    sync();
    syncExpenses();
  });
})(jQuery);
