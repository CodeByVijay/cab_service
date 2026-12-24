(function () {
  'use strict';
  var form = document.querySelector('[data-quotation-access]');
  var token = window.location.hash.slice(1);
  if (!form && /^[a-f0-9]{64}$/.test(token)) {
    var next = new URL(window.location.href);
    next.searchParams.set('open', 'new');
    window.location.replace(next.href);
    return;
  }
  if (form && /^[a-f0-9]{64}$/.test(token)) {
    form.elements.token.value = token;
    window.history.replaceState(null, '', window.location.pathname);
  }
})();
