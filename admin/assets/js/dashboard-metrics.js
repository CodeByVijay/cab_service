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
    if (range.finance) {
      ['net', 'collected', 'refunds', 'invoices', 'pending', 'methods', 'agreed', 'advance-due', 'advance-received',
        'advance-remaining', 'verification', 'final-due', 'retained'].forEach(function (key) {
        $('#finance-' + key).text(range.finance[key] || '—');
      });
      var list = $('#finance-trend').empty();
      $.each(range.finance.trend, function (date, values) {
        $('<li>').text(date + ' · ' + values.join(' · ')).appendTo(list);
      });
    }
  });
})(jQuery);
