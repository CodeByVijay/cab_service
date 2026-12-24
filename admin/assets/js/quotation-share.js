(function ($) {
  'use strict';
  $(function () {
    $('[data-quotation-share]').each(function () {
      var block = this;
      var input = block.querySelector('[data-quotation-link]');
      var url = new URL(block.dataset.path, window.location.origin);
      url.hash = block.dataset.token;
      input.value = url.href;
      block.removeAttribute('data-token');
      $(block).find('[data-quotation-copy]').on('click', function () {
        input.select();
        if (navigator.clipboard) {
          navigator.clipboard.writeText(input.value).catch(function () { input.focus(); input.select(); });
        }
      });
      var phone = (block.dataset.mobile || '').replace(/[^0-9]/g, '');
      if (phone) {
        $(block).find('[data-quotation-whatsapp]').attr('href',
          'https://wa.me/' + phone + '?text=' + encodeURIComponent('Your cab quotation: ' + url.href)).prop('hidden', false);
      }
    });
  });
})(jQuery);
