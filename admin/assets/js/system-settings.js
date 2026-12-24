/**
 * JS/jQuery input coordination for Booking Settings and Integration Settings.
 */
(function ($) {
  'use strict';

  function syncMark(input) {
    if (!input) return;
    var wrap = input.closest('.adm-field');
    var label = wrap && wrap.querySelector('.adm-label');
    if (!label) return;
    var mark = label.querySelector('[data-required-mark]');
    if (!mark) return;
    mark.hidden = !input.required;
  }

  $(function () {
    // 1. Booking Settings coordination
    $('[data-booking-settings]').each(function () {
      var form = this;
      var $form = $(form);

      function sync() {
        var sameDay = Boolean(form.querySelector('[data-same-day-toggle]') && form.querySelector('[data-same-day-toggle]').checked);
        $form.find('[data-same-day-field]').each(function () {
          this.hidden = !sameDay;
          $(this).find(':input').each(function () {
            if (this.dataset.permissionLocked === '1') return;
            this.disabled = !sameDay;
            this.required = sameDay;
            syncMark(this);
          });
        });

        var modToggle = form.querySelector('[data-mod-toggle]');
        var reschedToggle = form.querySelector('[data-reschedule-toggle]');
        var modOn = Boolean(modToggle && modToggle.checked);
        if (reschedToggle && reschedToggle.dataset.permissionLocked !== '1') {
          reschedToggle.disabled = !modOn;
          if (!modOn) reschedToggle.checked = false;
        }
        var reschedOn = Boolean(reschedToggle && reschedToggle.checked);
        var needsNotice = modOn || reschedOn;
        $form.find('[data-mod-notice-field]').each(function () {
          this.hidden = !needsNotice;
          $(this).find(':input').each(function () {
            if (this.dataset.permissionLocked === '1') return;
            this.disabled = !needsNotice;
            this.required = needsNotice;
            syncMark(this);
          });
        });
      }

      $form.on('change.bsettings', 'input, select', sync);
      $form.on('reset.bsettings', function () { window.setTimeout(sync, 0); });
      sync();
    });

    // 2. Integration Settings (Google Maps / Distance) coordination
    $('[data-integration-settings]').each(function () {
      var form = this;
      var $form = $(form);

      function sync() {
        var mapsToggle = form.querySelector('[data-maps-enabled]');
        var mapsOn = Boolean(mapsToggle && mapsToggle.checked);
        var removeBrowser = form.querySelector('[data-remove-browser-key]');
        var browserInput = form.querySelector('[data-browser-key]');

        $form.find('[data-maps-section]').each(function () {
          this.hidden = !mapsOn;
          $(this).find(':input').each(function () {
            if (this.dataset.permissionLocked === '1') return;
            this.disabled = !mapsOn;
          });
        });

        if (browserInput && browserInput.dataset.permissionLocked !== '1') {
          var removing = Boolean(removeBrowser && removeBrowser.checked);
          browserInput.disabled = !mapsOn || removing;
          if (!mapsOn || removing) browserInput.value = '';
        }

        var distToggle = form.querySelector('[data-maps-distance-toggle]');
        var distGoogle = form.querySelector('[data-source-google]');
        var distOn = mapsOn && Boolean(distToggle && distToggle.checked);
        if (distGoogle && distGoogle.dataset.permissionLocked !== '1') {
          distGoogle.disabled = !distOn;
          if (!distOn) distGoogle.checked = false;
        }
      }

      $form.on('change.intsettings', 'input, select', sync);
      $form.on('reset.intsettings', function () { window.setTimeout(sync, 0); });
      sync();
    });
  });
})(jQuery);
