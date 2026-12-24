jQuery(function ($) {
    $('[data-cash-filter]').each(function () {
        var form = this;
        $(form).on('change', '[name=type]', function () {
            form.elements.collector.value = '';
            form.submit();
        });
    });
    $('[data-cash-deposit]').each(function () {
        var form = this;
        function update() {
            var type = form.elements.collector_type.value;
            $(form).find('[data-cash-collector]').each(function () {
                var visible = this.dataset.cashCollector === type;
                $(this).prop('hidden', !visible).find(':input').prop('disabled', !visible).prop('required', visible);
            });
            var bank = form.elements.method.value === 'bank';
            form.elements.reference.required = bank;
            var label = $(form.elements.reference).closest('[data-billing-field]').find('label');
            label.text(bank ? 'Deposit reference *' : 'Deposit reference');
        }
        $(form).on('change', '[name=collector_type], [name=method]', update);
        $(form).on('reset', function () { window.setTimeout(update, 0); });
        update();
    });
});
