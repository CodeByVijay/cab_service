jQuery(function ($) {
    function refresh(input) {
        if (input.tagName === 'SELECT' && window.VeloCabAdmin) window.VeloCabAdmin.refreshSelect(input);
    }
    $('#crm-form').each(function () {
        var form = $(this);
        var fields = ['company_legal_name','gstin','pan','registered_address','billing_address','contact_person','accounts_email','corporate_code','payment_terms_days','billing_period','credit_limit','credit_status'];
        function update() {
            var corporate = form.find('[name=customer_type]').val() === 'corporate';
            fields.forEach(function (name) {
                var input = form.find('[name=' + name + ']');
                var active = corporate;
                input.closest('.adm-field').prop('hidden', !active);
                input.prop('disabled', !active || input.attr('data-permission-locked') === '1');
                if (input[0]) refresh(input[0]);
            });
        }
        form.on('change', '[name=customer_type],[name=credit_status]', update).on('reset', function () { setTimeout(update, 0); });
        update();
    });
    $('[data-corporate-booking]').each(function () {
        var group = $(this), form = group.closest('form');
        var customer = form.find('[name=customer_id]');
        var contact = group.find('[name=corporate_contact_id]');
        var options = contact.find('option').clone();
        function update() {
            var active = !customer.length || customer.find(':selected').attr('data-customer-type') === 'corporate';
            group.prop('hidden', !active);
            group.find(':input').each(function () { this.disabled = !active || this.dataset.permissionLocked === '1'; });
            var advance = active && group.find('[name=payment_arrangement]').val() === 'partial';
            group.find('[data-corporate-advance]').prop('hidden', !advance).find(':input').prop({disabled: !advance, required: advance});
            group.find('[name=payment_arrangement]').prop('required', active);
            if (customer.length) {
                var value = contact.val();
                contact.empty().append(options.filter(function () { return !this.value || this.dataset.customer === customer.val(); }).clone()).val(value);
                if (!contact.val()) contact.val('');
            }
            group.find('select').each(function () { refresh(this); });
        }
        customer.on('change', function () {
            group.find('input').val(''); contact.val('');group.find('[name=payment_arrangement]').val('immediate');update();
        });
        form.on('change', '[name=payment_arrangement]', update).on('reset', function () { setTimeout(update, 0); });update();
    });
    $('[data-corporate-allocation]').each(function () {
        var form = $(this);
        function update() {
            var manual = form.find('[name=allocation_mode]').val() === 'manual';
            form.find('[data-manual-allocations]').prop('hidden', !manual).find(':input').prop('disabled', !manual);
        }
        form.on('change', '[name=allocation_mode]', update).on('reset', function () { setTimeout(update, 0); });update();
    });
});
