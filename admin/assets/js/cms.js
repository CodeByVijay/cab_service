(function ($) {
  'use strict';

  function coordinate(form) {
    if (form.dataset.cmsForm === 'menu' && form.elements.link_type) {
      var internal = form.elements.link_type.value === 'internal';
      var fields = { route: internal, url: !internal, parent_id: form.elements.placement.value === 'header' };
      $.each(fields, function (key, enabled) {
        var input = form.elements[key];
        if (!input) return;
        input.closest('[data-billing-field]').hidden = !enabled;
        input.disabled = !enabled;
        input.required = enabled && key !== 'parent_id';
        if (!enabled) input.value = '';
        if (input.tagName === 'SELECT' && window.VeloCabAdmin) window.VeloCabAdmin.refreshSelect(input);
      });
    }
    $(form).find('[data-cms-media]').each(function () {
      var choice = this.querySelector('select');
      var preview = this.querySelector('img');
      var option = choice.options[choice.selectedIndex];
      var src = option && option.dataset.preview;
      preview.hidden = !src;
      if (src) preview.src = src;
      else preview.removeAttribute('src');
    });
  }

  $(function () {
    $('[data-cms-form]').each(function () {
      var form = this;
      coordinate(form);
      $(form).on('change.cms', function () { coordinate(form); }).on('reset.cms', function () {
        window.setTimeout(function () {
          $(form).find('select').each(function () { window.VeloCabAdmin.refreshSelect(this); });
          coordinate(form);
        }, 0);
      }).on('submit.cms', function (event) {
        if (form.dataset.submitting) { event.preventDefault(); return; }
        form.dataset.submitting = 'yes';
        form.setAttribute('aria-busy', 'true');
      });
    });
    $('[data-cms-width]').on('click.cms', function () {
      var mobile = this.dataset.cmsWidth === 'mobile';
      $('[data-cms-preview]').toggleClass('is-mobile', mobile).find('img[data-mobile]').each(function () {
        this.src = mobile ? this.dataset.mobile : this.dataset.desktop;
      });
      $('[data-mobile-copy]').each(function () {
        this.textContent = mobile ? this.dataset.mobileCopy : this.dataset.desktopCopy;
      });
    });
  });
})(jQuery);
