(function () {
    'use strict';
    var form = document.querySelector('[data-payment-proof]');
    if (form) {
        var method = form.elements.method;
        var syncMark = function (input) {
            var label = input.closest('label');
            var mark = label && label.querySelector('[data-required-mark]');
            if (mark) { mark.hidden = !input.required; }
        };
        var update = function () {
            var selected = method.options[method.selectedIndex];
            form.elements.reference.required = selected.dataset.reference === '1';
            form.elements.proof.required = selected.dataset.image === '1';
            syncMark(form.elements.reference);
            syncMark(form.elements.proof);
        };
        method.addEventListener('change', update);
        form.addEventListener('reset', function () { window.setTimeout(update, 0); });
        update();
    }
    document.querySelectorAll('[data-payment-copy]').forEach(function (button) {
        button.addEventListener('click', function () {
            var status = document.querySelector('[data-payment-copy-status]');
            if (!navigator.clipboard) {
                status.textContent = 'Select the payment details above to copy them.';
                return;
            }
            navigator.clipboard.writeText(button.dataset.paymentCopy).then(function () {
                status.textContent = 'Payment details copied.';
            }, function () {
                status.textContent = 'Select the payment details above to copy them.';
            });
        });
    });
}());
