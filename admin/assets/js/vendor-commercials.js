jQuery(function ($) {
    $('[data-vendor-commercial]').each(function () {
        var section = this;
        var form = section.closest('form');
        function update() {
            var method = section.querySelector('[name=commercial_method]').value;
            ['rate', 'day_basis'].forEach(function (name) {
                var input = section.querySelector('[name=commercial_' + name + ']');
                var active = name === 'rate' ? method !== 'manual' : method === 'per-day';
                input.disabled = !active;
                input.required = active;
                $(input).closest('[data-billing-field]').prop('hidden', !active);
                if (window.VeloCabAdmin && input.tagName === 'SELECT') window.VeloCabAdmin.refreshSelect(input);
            });
        }
        $(section).on('change', '[name=commercial_method]', update);
        $(form).on('reset', function () { window.setTimeout(update, 0); });
        update();
    });
});
