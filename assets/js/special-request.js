(function () {
  'use strict';
  var topic = document.getElementById('ct-subject');
  if (!topic) return;

  function sync() {
    var kind = topic.value;
    var shown = { stops: kind.indexOf('special-') === 0, train: kind === 'special-railway', flight: kind === 'special-airport' };
    Object.keys(shown).forEach(function (key) {
      var field = document.querySelector('[data-special-request="' + key + '"]');
      if (!field) return;
      var input = field.querySelector('input,textarea');
      field.hidden = !shown[key];
      field.style.display = shown[key] ? '' : 'none';
      input.disabled = !shown[key];
      input.required = shown[key] && key === 'train';
    });
  }

  topic.addEventListener('change', sync);
  topic.form.addEventListener('reset', function () { window.setTimeout(sync, 0); });
  sync();
})();
