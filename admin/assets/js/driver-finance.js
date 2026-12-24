jQuery(function ($) {
    $('[data-driver-finance]').each(function () {
        var form = this;
        var request;
        function update() {
            var select = form.elements.method;
            var direction = form.elements.direction;
            if (direction) {
                var cash = select.querySelector('[value=cash]');
                cash.disabled = direction.value === 'to-company';
                if (cash.disabled && select.value === 'cash') select.value = 'bank';
                if (window.VeloCabAdmin) window.VeloCabAdmin.refreshSelect(select);
            }
            var method = select.value;
            form.elements.reference.required = method !== 'cash' && method !== 'other';
            $(form.elements.reference).closest('[data-billing-field]').find('label').text(
                form.elements.reference.required ? 'Reference *' : 'Reference'
            );
            var booking = form.elements.booking_id;
            if (booking) {
                Array.prototype.forEach.call(booking.options, function (option) {
                    option.hidden = Boolean(option.value && option.dataset.driver !== form.elements.driver_id.value);
                    option.disabled = option.hidden;
                });
                if (booking.selectedOptions.length && booking.selectedOptions[0].hidden) {booking.value = '';}
                if (window.VeloCabAdmin) {window.VeloCabAdmin.refreshSelect(booking);}
            }
            if (form.dataset.balanceUrl) {
                if (request) request.abort();
                var output = form.querySelector('[data-driver-available]');
                output.hidden = true;
                var driver = form.elements.driver_id.value;
                var currency = form.elements.currency.value.trim().toUpperCase();
                if (driver && /^[A-Z]{3}$/.test(currency)) {
                    request = $.getJSON(form.dataset.balanceUrl, {driver: driver, currency: currency}).done(function (data) {
                        output.textContent = 'Available ' + currency + ' ' + data[direction.value];
                        output.hidden = false;
                    });
                }
            }
        }
        $(form).on('change', '[name=driver_id], [name=method], [name=direction], [name=currency]', update);
        $(form).on('reset', function () { window.setTimeout(update, 0); });
        update();
    });
});

jQuery(function ($) {
    $('[data-expense-funding]').each(function () {
        var form = this;
        var treatments = JSON.parse(form.dataset.expenseFunding);
        function update() {
            var funding = form.elements.funding;
            var direct = treatments[form.elements.code.value] === 'direct';
            Array.prototype.forEach.call(funding.options, function (option) {
                option.disabled = direct ? option.value !== 'customer' : option.value === 'customer';
            });
            if (direct) funding.value = 'customer';
            else if (funding.value === 'customer') funding.value = 'company';
            var agreement = form.elements.vendor_agreement_id;
            if (agreement) {
                var vendorPaid = funding.value === 'vendor';
                agreement.disabled = !vendorPaid;
                agreement.required = vendorPaid;
                if (!vendorPaid) agreement.value = '';
                $(agreement).closest('[data-billing-field]').prop('hidden', !vendorPaid).find('label').text(vendorPaid ? 'Vendor trip agreement *' : 'Vendor trip agreement');
                if (window.VeloCabAdmin) window.VeloCabAdmin.refreshSelect(agreement);
            }
            var driver = form.elements.driver_id;
            var needsDriver = funding.value === 'driver' || funding.value === 'advance';
            driver.disabled = !needsDriver;
            driver.required = needsDriver;
            if (!needsDriver) driver.value = '';
            var field = $(driver).closest('[data-billing-field]').prop('hidden', !needsDriver);
            field.find('label').text(needsDriver ? 'Assigned driver *' : 'Assigned driver');
            if (window.VeloCabAdmin) {
                window.VeloCabAdmin.refreshSelect(funding);
                window.VeloCabAdmin.refreshSelect(driver);
            }
        }
        $(form).on('change', '[name=code], [name=funding]', update);
        $(form).on('reset', function () { window.setTimeout(update, 0); });
        update();
    });
    $('[data-expense-review], [data-finance-review]').each(function () {
        var form = this;
        $(form).on('submit', function (event) {
            var action = event.originalEvent.submitter;
            var amount = form.elements.approved_amount;
            var reason = form.elements.review_reason || form.elements.reason;
            var needsReason = action && ['reject', 'rejected', 'reverse'].indexOf(action.value) !== -1;
            needsReason = needsReason || Boolean(amount && amount.value &&
                Math.round(Number(amount.value) * 100) < Number(form.dataset.expenseReview));
            if (needsReason && !reason.value.trim()) {
                event.preventDefault();
                reason.setCustomValidity('Enter a reason for this decision.');
                reason.reportValidity();
            }
        });
        $(form).on('input', 'textarea', function () { this.setCustomValidity(''); });
    });
});
