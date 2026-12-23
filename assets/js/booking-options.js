document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var $ = window.jQuery;
  $(function () {
    var $form = $('#cab-booking-form');
    if (!$form.length) { return; }
    var $city = $('#bf-city');
    var $from = $('#bf-from');
    var $to = $('#bf-to');
    var $cityId = $('#bf-city-id');
    var $fromId = $('#bf-from-id');
    var $toId = $('#bf-to-id');
    var locationMap = $form.data('location-map') || {};
    var allCities = $city.attr('data-city-options');
    var serviceLocations = $form.data('service-locations');
    var $terminal = $('#bf-terminal');
    var $packages = $('#bf-package');
    var terminals = $terminal.find('option').clone();
    var packages = $packages.find('option').clone();

    function resolveLocationId(text) {
      var key = $.trim(String(text || '')).toLowerCase();
      return key && Object.prototype.hasOwnProperty.call(locationMap, key) ? String(locationMap[key]) : '';
    }

    function updateOptions($select, options, field, selection, extra) {
      var keep = $select.val();
      $select.empty().append(options.filter(function () {
        return !this.value || (selection !== '' && $(this).attr(field) === selection && (!extra || extra(this)));
      }).clone()).val(keep);
      if (!$select.val()) { $select.val(''); }
    }

    function sync() {
      var mode = $('#booking-service-input').val();
      var date = $('#bf-date').val();
      var direction = $form.find('[name=airport_mode]:checked').val();
      var cityId = resolveLocationId($city.val());
      $cityId.val(cityId);
      $fromId.val(resolveLocationId($from.val()));
      $toId.val(resolveLocationId($to.val()));
      updateOptions($terminal, terminals, 'data-airport', $('#bf-airport').val(), function (option) {
        var transfer = $(option).attr('data-transfers');
        return transfer === 'both' || transfer === direction;
      });
      updateOptions($packages, packages, 'data-location-id', cityId, function (option) {
        var $option = $(option);
        return !date || ($option.attr('data-starts') <= date && (!$option.attr('data-ends') || $option.attr('data-ends') >= date));
      });
      if (!cityId) { $packages.val(''); }
      $from.attr('data-city-options', JSON.stringify(serviceLocations[mode] || []));
      $city.attr('data-city-options', mode === 'airport' ? allCities : JSON.stringify(serviceLocations[mode] || []));
      $form.find('.booking-field[data-modes]').each(function () {
        var visible = $(this).attr('data-modes').split(' ').indexOf(mode) !== -1;
        $(this).find(':input').prop('disabled', !visible);
      });
    }
    $form.on('input change', '#bf-city, #bf-from, #bf-to, #bf-airport, #bf-date, [name=airport_mode]', sync);
    $('#booking-widget').on('click', '.booking-tab', function () { window.setTimeout(sync, 0); });
    $form.on('reset', function () { window.setTimeout(sync, 0); });
    sync();
  });
});
