jQuery(function ($) {
    $('[data-vendor-finance]').each(function () {
        var form = this;
        function update() {
            var adjustment = ['increase', 'decrease'].indexOf(form.elements.transaction_type.value) !== -1;
            var method = form.elements.method;
            $(method).closest('[data-billing-field]').prop('hidden', adjustment);
            method.disabled = adjustment;
            method.required = !adjustment;
            var reference = form.elements.reference;
            reference.disabled = adjustment;
            reference.required = !adjustment && ['cash', 'other'].indexOf(method.value) === -1;
            $(reference).closest('[data-billing-field]').prop('hidden', adjustment).find('label').text(reference.required ? 'Transaction reference *' : 'Transaction reference');
            form.elements.booking_id.required = adjustment;
            $(form.elements.booking_id).closest('[data-billing-field]').find('label').text(adjustment ? 'Booking ID *' : 'Booking ID (optional)');
        }
        $(form).on('change', '[name=transaction_type], [name=method]', update);
        $(form).on('reset', function () { window.setTimeout(update, 0); });
        update();
    });
});
