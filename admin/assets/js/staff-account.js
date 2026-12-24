/**
 * Admin Users, Roles & Permissions, and My Account JS/jQuery coordination.
 */
(function ($) {
  'use strict';

  function renderIcons() {
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  }

  // Password visibility toggles (reuses [data-toggle-password] pattern from auth.js)
  $(document).on('click.staff', '[data-toggle-password]', function () {
    var $btn = $(this);
    var $input = $($btn.attr('data-toggle-password'));
    if (!$input.length) return;
    var show = $input.attr('type') === 'password';
    $input.attr('type', show ? 'text' : 'password');
    $btn.attr('aria-label', show ? 'Hide password' : 'Show password');
    $btn.attr('aria-pressed', show ? 'true' : 'false');
    $btn.html('<i data-lucide="' + (show ? 'eye-off' : 'eye') + '" aria-hidden="true"></i>');
    renderIcons();
  });

  // Admin user form: toggle optional password reset section in Edit mode
  function syncStaffForm(form) {
    var toggle = form.querySelector('[data-reset-password-toggle]');
    var section = form.querySelector('[data-reset-password-fields]');
    if (!toggle || !section) return;
    var active = Boolean(toggle.checked);
    section.hidden = !active;
    $(section).find(':input').each(function () {
      this.disabled = !active;
      if (this.type === 'password') {
        this.required = active;
      }
      if (!active && this.type === 'password') {
        this.value = '';
      }
    });
  }

  $(function () {
    $('[data-staff-form]').each(function () {
      var form = this;
      syncStaffForm(form);
      $(form).on('change.staff', '[data-reset-password-toggle]', function () {
        syncStaffForm(form);
      }).on('reset.staff', function () {
        window.setTimeout(function () { syncStaffForm(form); }, 0);
      });
    });

    // Roles & Permissions matrix coordination
    $('[data-role-matrix]').each(function () {
      var form = this;
      var $form = $(form);
      var $search = $form.find('[data-perm-search]');
      var $total = $form.find('[data-perm-total]');

      function syncModule($module) {
        var $boxes = $module.find('.js-perm-cb');
        var $checked = $boxes.filter(':checked');
        var $all = $module.find('.js-module-all');
        var $count = $module.find('[data-module-count]');
        if ($count.length) {
          $count.text($checked.length + ' / ' + $boxes.length);
        }
        if ($all.length && !$all.prop('disabled')) {
          var count = $checked.length;
          var total = $boxes.length;
          $all.prop('checked', total > 0 && count === total);
          $all.prop('indeterminate', count > 0 && count < total);
        }
      }

      function syncAll() {
        var totalBoxes = 0;
        var totalChecked = 0;
        $form.find('[data-perm-module]').each(function () {
          var $module = $(this);
          syncModule($module);
          var $boxes = $module.find('.js-perm-cb');
          totalBoxes += $boxes.length;
          totalChecked += $boxes.filter(':checked').length;
        });
        if ($total.length) {
          $total.text(totalChecked + ' of ' + totalBoxes + ' selected');
        }
      }

      function filterPermissions() {
        var q = $.trim($search.val() || '').toLowerCase();
        $form.find('[data-perm-module]').each(function () {
          var $module = $(this);
          var visibleCount = 0;
          $module.find('[data-perm-item]').each(function () {
            var $item = $(this);
            var text = ($item.data('perm-text') || '').toString().toLowerCase();
            var match = q === '' || text.indexOf(q) !== -1;
            $item.prop('hidden', !match);
            if (match) visibleCount++;
          });
          $module.prop('hidden', q !== '' && visibleCount === 0);
          if (q !== '' && visibleCount > 0) {
            $module.prop('open', true);
          }
        });
      }

      $form.on('change.perm', '.js-perm-cb', function () {
        syncModule($(this).closest('[data-perm-module]'));
        syncAll();
      });

      $form.on('change.perm', '.js-module-all', function () {
        var $module = $(this).closest('[data-perm-module]');
        var checked = Boolean(this.checked);
        $module.find('.js-perm-cb').each(function () {
          if (this.disabled || this.dataset.permissionLocked === '1') return;
          this.checked = checked;
        });
        syncAll();
      });

      $form.on('click.perm', '[data-module-select]', function () {
        var $module = $(this).closest('[data-perm-module]');
        $module.find('.js-perm-cb').each(function () {
          if (this.disabled || this.dataset.permissionLocked === '1') return;
          this.checked = true;
        });
        syncAll();
      });

      $form.on('click.perm', '[data-module-clear]', function () {
        var $module = $(this).closest('[data-perm-module]');
        $module.find('.js-perm-cb').each(function () {
          if (this.disabled || this.dataset.permissionLocked === '1') return;
          this.checked = false;
        });
        syncAll();
      });

      $form.on('click.perm', '[data-perm-select-all]', function () {
        $form.find('.js-perm-cb').each(function () {
          if (this.disabled || this.dataset.permissionLocked === '1') return;
          this.checked = true;
        });
        syncAll();
      });

      $form.on('click.perm', '[data-perm-clear-all]', function () {
        $form.find('.js-perm-cb').each(function () {
          if (this.disabled || this.dataset.permissionLocked === '1') return;
          this.checked = false;
        });
        syncAll();
      });

      $search.on('input.perm', filterPermissions);

      $form.on('reset.perm', function () {
        window.setTimeout(function () {
          $search.val('');
          filterPermissions();
          syncAll();
        }, 0);
      });

      syncAll();
    });

    // Change Password strength hint & match feedback
    var $newPw = $('#cpw-new');
    var $confirmPw = $('#cpw-confirm');
    var $bar = $('#cpw-bar');
    var $hint = $('#cpw-hint');
    var $match = $('#cpw-match');
    function updatePasswordHints() {
      if (!$newPw.length) return;
      var len = $newPw.val().length;
      if ($bar.length) {
        var pct = Math.min(100, Math.round((len / 16) * 100));
        $bar.css('width', pct + '%');
        $bar.attr('class', 'adm-progress__bar ' + (len >= 12 ? 'adm-progress__bar--success' : (len >= 8 ? 'adm-progress__bar--warning' : '')));
      }
      if ($hint.length) {
        $hint.text(len === 0 ? 'Enter at least 8 characters (max 72 bytes).' : (len < 8 ? 'Too short (' + len + '/8 min).' : (len >= 12 ? 'Strong length (' + len + ' chars).' : 'Acceptable length (' + len + ' chars).')));
      }
      if ($match.length && $confirmPw.length) {
        var cf = $confirmPw.val();
        $match.text(cf === '' ? '' : ($newPw.val() === cf ? 'Passwords match.' : 'Passwords do not match.'));
      }
    }
    $newPw.on('input.staff', updatePasswordHints);
    $confirmPw.on('input.staff', updatePasswordHints);
    updatePasswordHints();
  });
})(jQuery);
