(function ($) {
  'use strict';
  $(document).on('click', '.dash-range-btn', function () {
    var ranges = window.VELOCAB_DASHBOARD_DATA || {};
    var range = ranges[$(this).attr('data-range')];
    if (!range) { return; }
    $('#crm-conversion-badge, #crm-conversion-value').text(range.conversion_rate + '%');
    $('#crm-conversion-bar').css('width', range.conversion_rate + '%');
    $('#crm-converted-pending').text(range.converted + ' / ' + range.pending_enquiries);
    $('#live-completed').text(range.completed);
    $('#live-cancelled').text(range.cancelled);
  });
})(jQuery);
