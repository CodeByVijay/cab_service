/**
 * JS/jQuery coordination for Notification Settings, Message Templates,
 * Email Configuration, and WhatsApp Configuration.
 */
(function ($) {
  'use strict';

  function refreshSelect(el) {
    if (el && el.tagName === 'SELECT' && window.VeloCabAdmin) {
      window.VeloCabAdmin.refreshSelect(el);
    }
  }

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
    // 1. Notification Settings: global/channel toggles & per-event timing
    $('[data-notif-settings]').each(function () {
      var form = this;
      var $form = $(form);
      function sync() {
        var globalOn = Boolean(form.elements.global_enabled && form.elements.global_enabled.checked);
        $form.find('[data-channel-toggle]').each(function () {
          if (this.dataset.permissionLocked === '1') return;
          this.disabled = !globalOn && this.name !== 'in_app_enabled';
        });
        $form.find('[data-event-row]').each(function () {
          var $row = $(this);
          var timing = $row.find('[data-event-timing]').val();
          var $delay = $row.find('[data-event-delay]');
          var scheduled = timing === 'scheduled';
          $delay.prop('disabled', !scheduled).prop('required', scheduled);
          $delay.closest('[data-delay-wrap]').prop('hidden', !scheduled);
        });
      }
      $form.on('change.notif', 'input, select', sync);
      $form.on('reset.notif', function () { window.setTimeout(sync, 0); });
      sync();
    });

    // 2. Message Templates: channel-dependent fields & variable insertion
    $('[data-template-form]').each(function () {
      var form = this;
      var $form = $(form);
      var channel = form.elements.channel;

      function sync() {
        var ch = channel ? channel.value : '';
        var isEmail = ch === 'email';
        var isWhatsapp = ch === 'whatsapp';

        $form.find('[data-tpl-field]').each(function () {
          var scope = this.dataset.tplField;
          var show = (scope === 'email' && isEmail) || (scope === 'whatsapp' && isWhatsapp);
          this.hidden = !show;
          $(this).find(':input').each(function () {
            this.disabled = !show;
            if (this.name === 'subject') {
              this.required = show && isEmail;
              syncMark(this);
            }
            refreshSelect(this);
          });
        });
      }

      $form.on('click.tpl', '[data-insert-var]', function () {
        var token = '{{' + this.dataset.insertVar + '}}';
        var target = form.elements.body;
        if (!target) return;
        var start = target.selectionStart || 0;
        var end = target.selectionEnd || 0;
        var val = target.value;
        target.value = val.slice(0, start) + token + val.slice(end);
        target.focus();
        target.setSelectionRange(start + token.length, start + token.length);
      });

      $form.on('change.tpl', '[name=channel]', sync);
      $form.on('reset.tpl', function () { window.setTimeout(sync, 0); });
      sync();
    });

    // 3. Email Configuration: SMTP auth, encryption port suggestion & password remove
    $('[data-email-config]').each(function () {
      var form = this;
      var $form = $(form);
      var portTouched = false;
      var encPorts = { none: '25', ssl: '465', tls: '587' };

      function sync() {
        var enabled = Boolean(form.elements.enabled && form.elements.enabled.checked);
        var auth = Boolean(form.elements.auth_enabled && form.elements.auth_enabled.checked);
        var removePw = Boolean(form.elements.remove_password && form.elements.remove_password.checked);

        if (form.elements.host) {
          form.elements.host.required = enabled;
          syncMark(form.elements.host);
        }
        if (form.elements.sender_email) {
          form.elements.sender_email.required = enabled;
          syncMark(form.elements.sender_email);
        }

        $form.find('[data-smtp-auth-field]').each(function () {
          this.hidden = !auth;
          $(this).find(':input').each(function () {
            if (this.dataset.permissionLocked === '1') return;
            this.disabled = !auth;
          });
        });

        if (form.elements.password && form.elements.password.dataset.permissionLocked !== '1') {
          form.elements.password.disabled = !auth || removePw;
          if (!auth || removePw) form.elements.password.value = '';
        }
      }

      $form.on('input.email', '[name=port]', function () { portTouched = true; });
      $form.on('change.email', '[name=encryption]', function () {
        if (!portTouched && form.elements.port && encPorts[this.value]) {
          form.elements.port.value = encPorts[this.value];
        }
      });
      $form.on('change.email', 'input, select', sync);
      $form.on('reset.email', function () { portTouched = false; window.setTimeout(sync, 0); });
      sync();
    });

    // 4. WhatsApp Configuration: provider-specific & auth credential coordination
    $('[data-whatsapp-config]').each(function () {
      var form = this;
      var $form = $(form);

      function sync() {
        var enabled = Boolean(form.elements.enabled && form.elements.enabled.checked);
        var provider = form.elements.provider ? form.elements.provider.value : 'meta_cloud';
        var isMeta = provider === 'meta_cloud';
        var authType = form.elements.auth_type ? form.elements.auth_type.value : 'bearer_token';
        var needsCred = authType !== 'none';
        var removeCred = Boolean(form.elements.remove_credential && form.elements.remove_credential.checked);
        var removeVerify = Boolean(form.elements.remove_verify_token && form.elements.remove_verify_token.checked);

        if (form.elements.api_base_url) {
          form.elements.api_base_url.required = enabled;
          syncMark(form.elements.api_base_url);
        }

        $form.find('[data-wa-provider]').each(function () {
          var target = this.dataset.waProvider;
          var show = target === 'meta_cloud' ? isMeta : (target === 'compatible_api' ? !isMeta : true);
          this.hidden = !show;
          $(this).find(':input').each(function () {
            if (this.dataset.permissionLocked === '1') return;
            this.disabled = !show;
            if (this.name === 'phone_number_id') {
              this.required = show && enabled && isMeta;
              syncMark(this);
            }
            if (this.name === 'payload_template_json') {
              this.required = show && enabled && !isMeta;
              syncMark(this);
            }
          });
        });

        $form.find('[data-wa-cred-field]').each(function () {
          this.hidden = !needsCred;
          $(this).find(':input').each(function () {
            if (this.dataset.permissionLocked === '1') return;
            this.disabled = !needsCred;
          });
        });

        if (form.elements.credential && form.elements.credential.dataset.permissionLocked !== '1') {
          form.elements.credential.disabled = !needsCred || removeCred;
          if (!needsCred || removeCred) form.elements.credential.value = '';
        }
        if (form.elements.verify_token && form.elements.verify_token.dataset.permissionLocked !== '1') {
          form.elements.verify_token.disabled = removeVerify;
          if (removeVerify) form.elements.verify_token.value = '';
        }
      }

      $form.on('change.wa', 'input, select', sync);
      $form.on('reset.wa', function () { window.setTimeout(sync, 0); });
      sync();
    });
  });
})(jQuery);
