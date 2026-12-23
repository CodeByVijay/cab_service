/**
 * VeloCab Admin Authentication UI Interactions
 * Scope: client-side validation, password visibility, page transitions and animation pausing.
 */
(function ($) {
  'use strict';

  var prefersReducedMotion = window.matchMedia &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function renderIcons() {
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  }

  function isValidEmail(value) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value);
  }

  function setFieldError($field, message) {
    var $error = $field.find('.adm-field-error');
    var $input = $field.find('.adm-input');

    if (message) {
      $field.removeClass('is-valid').addClass('is-invalid');
      $input.attr('aria-invalid', 'true');
      $error
        .html('<i data-lucide="alert-circle" aria-hidden="true"></i><span></span>')
        .find('span').text(message);
      $error.addClass('is-visible');
      renderIcons();
    } else {
      $field.removeClass('is-invalid');
      $input.removeAttr('aria-invalid');
      $error.removeClass('is-visible').empty();
    }
  }

  function markFieldValid($field) {
    setFieldError($field, '');
    $field.addClass('is-valid');
  }

  function validateIdentifier($input) {
    var value = $.trim($input.val());
    var $field = $input.closest('.adm-field');

    if (value === '') {
      setFieldError($field, 'Please enter your username or email address.');
      return false;
    }

    if (value.indexOf('@') !== -1 && !isValidEmail(value)) {
      setFieldError($field, 'Please enter a valid email address.');
      return false;
    }

    if (value.length < 3) {
      setFieldError($field, 'Username or email must be at least 3 characters.');
      return false;
    }

    markFieldValid($field);
    return true;
  }

  function validatePassword($input) {
    var value = $input.val();
    var $field = $input.closest('.adm-field');

    if ($.trim(value) === '') {
      setFieldError($field, 'Please enter your password.');
      return false;
    }

    if (value.length < 6) {
      setFieldError($field, 'Password must be at least 6 characters.');
      return false;
    }

    markFieldValid($field);
    return true;
  }

  function validateEmail($input) {
    var value = $.trim($input.val());
    var $field = $input.closest('.adm-field');

    if (value === '') {
      setFieldError($field, 'Please enter your registered email address.');
      return false;
    }

    if (!isValidEmail(value)) {
      setFieldError($field, 'Please enter a valid email address (e.g. admin@company.com).');
      return false;
    }

    markFieldValid($field);
    return true;
  }

  function hideFeedback() {
    $('#adm-form-feedback').prop('hidden', true);
  }

  function initPasswordToggle() {
    $(document).on('click', '[data-toggle-password]', function () {
      var $btn = $(this);
      var targetSelector = $btn.attr('data-toggle-password');
      var $input = $(targetSelector);

      if (!$input.length) {
        return;
      }

      var isHidden = $input.attr('type') === 'password';
      $input.attr('type', isHidden ? 'text' : 'password');
      $btn.attr('aria-label', isHidden ? 'Hide password' : 'Show password');
      $btn.attr('aria-pressed', isHidden ? 'true' : 'false');
      $btn.html('<i data-lucide="' + (isHidden ? 'eye-off' : 'eye') + '" aria-hidden="true"></i>');
      renderIcons();

      // Keep focus on the button/input cleanly without jumping caret on mobile
      if (document.activeElement !== $input[0]) {
        $btn.focus();
      }
    });
  }

  function initAuthFlash() {
    $('[data-auth-flash]').each(function () {
      var $flash = $(this);
      var $dismiss = $flash.find('[data-dismiss-auth-flash]');
      var timer;

      function dismiss() {
        window.clearTimeout(timer);
        if (document.activeElement === $dismiss[0]) {
          $('#login-identifier').trigger('focus');
        }
        $flash.stop(true).slideUp(prefersReducedMotion ? 0 : 200, function () {
          $flash.remove();
        });
      }

      $dismiss.on('click', dismiss);
      if ($flash.hasClass('adm-alert--success')) {
        timer = window.setTimeout(dismiss, 5000);
      }

      $('#adm-login-form').one('submit', function () {
        window.clearTimeout(timer);
        $flash.stop(true).remove();
      });
    });
  }

  function initForms() {
    var $loginForm = $('#adm-login-form');
    if ($loginForm.length) {
      var $idInput = $('#login-identifier');
      var $pwInput = $('#login-password');

      $idInput.on('blur', function () {
        if ($.trim($idInput.val()) !== '') {
          validateIdentifier($idInput);
        }
      }).on('input', function () {
        hideFeedback();
        if ($idInput.closest('.adm-field').hasClass('is-invalid')) {
          validateIdentifier($idInput);
        }
      });

      $pwInput.on('blur', function () {
        if ($pwInput.val() !== '') {
          validatePassword($pwInput);
        }
      }).on('input', function () {
        hideFeedback();
        if ($pwInput.closest('.adm-field').hasClass('is-invalid')) {
          validatePassword($pwInput);
        }
      });

      $loginForm.on('submit', function (event) {
        hideFeedback();

        var isIdOk = validateIdentifier($idInput);
        var isPwOk = validatePassword($pwInput);

        if (!isIdOk) {
          event.preventDefault();
          $idInput.focus();
          return;
        }
        if (!isPwOk) {
          event.preventDefault();
          $pwInput.focus();
          return;
        }

      });
    }

    var $forgotForm = $('#adm-forgot-form');
    if ($forgotForm.length) {
      var $emailInput = $('#forgot-email');

      $emailInput.on('blur', function () {
        if ($.trim($emailInput.val()) !== '') {
          validateEmail($emailInput);
        }
      }).on('input', function () {
        hideFeedback();
        if ($emailInput.closest('.adm-field').hasClass('is-invalid')) {
          validateEmail($emailInput);
        }
      });

      $forgotForm.on('submit', function (event) {
        hideFeedback();

        if (!validateEmail($emailInput)) {
          event.preventDefault();
          $emailInput.focus();
          return;
        }

      });
    }
  }

  function initSmoothAuthNavigation() {
    if (prefersReducedMotion) {
      return;
    }

    var $shell = $('[data-auth-shell]');
    $(document).on('click', '[data-auth-nav]', function (event) {
      var href = $(this).attr('href');
      if (!href || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
      }

      event.preventDefault();
      $shell.addClass('is-leaving');
      window.setTimeout(function () {
        window.location.href = href;
      }, 170);
    });

    // Ensure browser back-forward cache restores visible state
    window.addEventListener('pageshow', function () {
      $shell.removeClass('is-leaving');
    });
  }

  function initVisibilityPause() {
    function syncVisibility() {
      $('body').toggleClass('is-tab-hidden', document.hidden);
    }
    document.addEventListener('visibilitychange', syncVisibility);
    syncVisibility();
  }

  $(function () {
    renderIcons();
    initPasswordToggle();
    initAuthFlash();
    initForms();
    initSmoothAuthNavigation();
    initVisibilityPause();
  });
})(jQuery);
