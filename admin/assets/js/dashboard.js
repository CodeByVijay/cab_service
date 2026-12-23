/**
 * VeloCab Admin Dashboard — Interactive Responsive SVG Charts & Date Filtering
 * Zero external charting CDN dependencies. Fully responsive with hover/tap tooltips.
 */
(function ($) {
  'use strict';

  var dataMap = window.VELOCAB_DASHBOARD_DATA || {};
  var currency = window.VELOCAB_CURRENCY || '₹';

  function formatMoney(num) {
    return currency + Number(num || 0).toLocaleString('en-IN');
  }

  function buildAreaChart(containerSelector, labels, values, options) {
    var $container = $(containerSelector);
    if (!$container.length || !values || !values.length) {
      return;
    }

    var w = 480;
    var h = 215;
    var padL = options.padL || 44;
    var padR = 16;
    var padT = 18;
    var padB = 34;
    var innerW = w - padL - padR;
    var innerH = h - padT - padB;
    var maxVal = Math.max.apply(null, values);
    var niceMax = maxVal === 0 ? 10 : Math.ceil(maxVal * 1.18);
    var gradId = options.gradId;
    var strokeColor = options.stroke;

    var points = [];
    for (var i = 0; i < values.length; i++) {
      var x = padL + (values.length === 1 ? innerW / 2 : (i / (values.length - 1)) * innerW);
      var y = padT + innerH - ((values[i] / niceMax) * innerH);
      points.push({ x: x, y: y, v: values[i], l: labels[i] });
    }

    var linePath = 'M ' + points[0].x.toFixed(1) + ' ' + points[0].y.toFixed(1);
    for (var j = 1; j < points.length; j++) {
      var prev = points[j - 1];
      var curr = points[j];
      var cx = ((prev.x + curr.x) / 2).toFixed(1);
      linePath += ' C ' + cx + ' ' + prev.y.toFixed(1) + ', ' + cx + ' ' + curr.y.toFixed(1) + ', ' + curr.x.toFixed(1) + ' ' + curr.y.toFixed(1);
    }

    var areaPath = linePath +
      ' L ' + points[points.length - 1].x.toFixed(1) + ' ' + (padT + innerH).toFixed(1) +
      ' L ' + points[0].x.toFixed(1) + ' ' + (padT + innerH).toFixed(1) + ' Z';

    var gridHtml = '';
    var steps = 4;
    for (var s = 0; s <= steps; s++) {
      var gv = Math.round((niceMax / steps) * s);
      var gy = padT + innerH - ((s / steps) * innerH);
      var labelText = options.isMoney ? (gv >= 1000 ? Math.round(gv / 1000) + 'k' : gv) : gv;
      gridHtml += '<line x1="' + padL + '" y1="' + gy.toFixed(1) + '" x2="' + (w - padR) + '" y2="' + gy.toFixed(1) + '" stroke="#E6ECEB" stroke-dasharray="4 4"/>';
      gridHtml += '<text x="' + (padL - 8) + '" y="' + (gy + 4).toFixed(1) + '" text-anchor="end" fill="#6E8082" font-size="11" font-family="Inter, sans-serif">' + labelText + '</text>';
    }

    var xLabelsHtml = '';
    var dotsHtml = '';
    for (var k = 0; k < points.length; k++) {
      var pt = points[k];
      xLabelsHtml += '<text x="' + pt.x.toFixed(1) + '" y="' + (h - 10) + '" text-anchor="middle" fill="#6E8082" font-size="11" font-family="Inter, sans-serif">' + pt.l + '</text>';
      var tipValue = options.isMoney ? formatMoney(pt.v) : (pt.v + ' bookings');
      dotsHtml += '<circle class="dash-chart-dot" cx="' + pt.x.toFixed(1) + '" cy="' + pt.y.toFixed(1) + '" r="5" fill="#FFFFFF" stroke="' + strokeColor + '" stroke-width="2.5" tabindex="0" role="img" aria-label="' + pt.l + ': ' + tipValue + '" data-tip="' + pt.l + ': ' + tipValue + '" data-px="' + ((pt.x / w) * 100).toFixed(2) + '" data-py="' + ((pt.y / h) * 100).toFixed(2) + '" style="cursor:pointer;"/>';
    }

    var svgHtml =
      '<div class="dash-chart-tooltip" aria-hidden="true"></div>' +
      '<svg class="dash-chart-svg" viewBox="0 0 ' + w + ' ' + h + '" preserveAspectRatio="xMidYMid meet">' +
        '<defs>' +
          '<linearGradient id="' + gradId + '" x1="0" y1="0" x2="0" y2="1">' +
            '<stop offset="0%" stop-color="' + strokeColor + '" stop-opacity="0.24"/>' +
            '<stop offset="100%" stop-color="' + strokeColor + '" stop-opacity="0.01"/>' +
          '</linearGradient>' +
        '</defs>' +
        gridHtml +
        '<path d="' + areaPath + '" fill="url(#' + gradId + ')"/>' +
        '<path d="' + linePath + '" fill="none" stroke="' + strokeColor + '" stroke-width="2.75" stroke-linecap="round"/>' +
        xLabelsHtml +
        dotsHtml +
      '</svg>';

    $container.html(svgHtml);

    var $tip = $container.find('.dash-chart-tooltip');
    $container.find('.dash-chart-dot').on('mouseenter focus click', function () {
      var $dot = $(this);
      $tip.text($dot.attr('data-tip'))
        .css({ left: $dot.attr('data-px') + '%', top: $dot.attr('data-py') + '%' })
        .addClass('is-visible');
    }).on('mouseleave blur', function () {
      $tip.removeClass('is-visible');
    });
  }

  function buildDonutChart(containerSelector, items, totalValue) {
    var $container = $(containerSelector);
    if (!$container.length || !items || !items.length) {
      return;
    }

    var r = 64;
    var c = 2 * Math.PI * r;
    var offset = 0;
    var arcs = '';
    var legend = '';

    for (var i = 0; i < items.length; i++) {
      var item = items[i];
      var frac = totalValue > 0 ? (item.value / totalValue) : 0;
      var dash = frac * c;
      arcs += '<circle cx="84" cy="84" r="' + r + '" fill="none" stroke="' + item.color + '" stroke-width="18" stroke-dasharray="' + dash.toFixed(2) + ' ' + c.toFixed(2) + '" stroke-dashoffset="' + (-offset).toFixed(2) + '"/>';
      offset += dash;

      var pct = totalValue > 0 ? Math.round(frac * 100) : 0;
      legend += '<div class="dash-legend-item">' +
        '<span class="dash-legend-item__left"><span class="dash-legend-dot" style="background:' + item.color + ';"></span><span>' + item.label + '</span></span>' +
        '<strong style="color:var(--adm-text);font-family:var(--adm-font-display);">' + item.value + ' <span style="font-size:0.72rem;color:var(--adm-muted);font-weight:500;">(' + pct + '%)</span></strong>' +
      '</div>';
    }

    var html =
      '<div class="dash-donut-wrap">' +
        '<svg viewBox="0 0 168 168" width="168" height="168" style="transform:rotate(-90deg);" role="img" aria-label="Booking status distribution">' +
          '<circle cx="84" cy="84" r="' + r + '" fill="none" stroke="#ECF1F0" stroke-width="18"/>' +
          arcs +
        '</svg>' +
        '<div class="dash-donut-center">' +
          '<span class="dash-donut-center__val">' + totalValue + '</span>' +
          '<span class="dash-donut-center__lbl">Total</span>' +
        '</div>' +
      '</div>' +
      '<div class="dash-legend">' + legend + '</div>';

    $container.html(html);
  }

  function buildServiceBars(containerSelector, items) {
    var $container = $(containerSelector);
    if (!$container.length || !items || !items.length) {
      return;
    }

    var html = '';
    for (var i = 0; i < items.length; i++) {
      var item = items[i];
      var itemCount = item.count !== undefined ? item.count : item.value;
      html += '<div class="dash-service-row">' +
        '<div class="dash-service-row__top">' +
          '<span class="dash-service-row__name">' + item.label + '</span>' +
          '<span class="dash-service-row__val">' + itemCount + ' (' + item.pct + '%)</span>' +
        '</div>' +
        '<div class="adm-progress">' +
          '<div class="adm-progress__bar" style="width:' + item.pct + '%;background:' + item.color + ';"></div>' +
        '</div>' +
      '</div>';
    }

    $container.html(html);
  }

  function renderRange(rangeKey) {
    var d = dataMap[rangeKey];
    if (!d) {
      return;
    }

    var isToday = rangeKey === 'today';
    $('#kpi-bookings-label').text(isToday ? "Today's Bookings" : (d.label + ' Bookings'));
    $('#kpi-revenue-label').text(isToday ? "Today's Revenue" : (d.label + ' Revenue'));
    $('#kpi-bookings-value').text(d.bookings);
    $('#kpi-bookings-trend').html('<i data-lucide="trending-up" style="width:13px;height:13px;" aria-hidden="true"></i> ' + d.bookings_trend);
    $('#kpi-revenue-value').text(formatMoney(d.revenue));
    $('#kpi-revenue-trend').html('<i data-lucide="trending-up" style="width:13px;height:13px;" aria-hidden="true"></i> ' + d.revenue_trend);
    $('#kpi-pending-value').text(d.pending_req);
    $('#kpi-vehicles-value').text(d.avail_vehicles + ' / ' + d.total_vehicles);

    $('#mini-confirmed').text(d.confirmed);
    $('#mini-upcoming').text(d.upcoming);
    $('#mini-ongoing').text(d.ongoing);
    $('#mini-drivers').text(d.avail_drivers);
    $('#mini-pending-pay').text(formatMoney(d.pending_pay));
    $('#mini-enquiries').text(d.new_enquiries);
    $('#crm-new-enquiries').text(d.new_enquiries);

    $('#pay-collected').text(formatMoney(d.collected_pay));
    $('#pay-outstanding').text(formatMoney(d.pending_pay));

    $('#chart-bookings-sub').text(d.subtitle);
    $('#chart-bookings-badge').text(d.label);
    $('#chart-revenue-badge').text(d.label);

    buildAreaChart('#chart-bookings-container', d.chart_labels, d.booking_series, {
      gradId: 'admBookingGrad',
      stroke: '#0B2B2E',
      isMoney: false,
      padL: 34
    });

    buildAreaChart('#chart-revenue-container', d.chart_labels, d.revenue_series, {
      gradId: 'admRevenueGrad',
      stroke: '#C85A17',
      isMoney: true,
      padL: 44
    });

    buildDonutChart('#chart-status-container', d.status_dist, d.bookings);
    buildServiceBars('#chart-service-container', d.service_dist);

    if (window.VeloCabAdmin && typeof window.VeloCabAdmin.renderIcons === 'function') {
      window.VeloCabAdmin.renderIcons();
    }
  }

  function initRangeSelector() {
    $(document).on('click', '.dash-range-btn', function () {
      var $btn = $(this);
      var range = $btn.attr('data-range');
      $('.dash-range-btn').removeClass('is-active');
      $btn.addClass('is-active');
      renderRange(range);
    });
  }

  function initBookingTabs() {
    $(document).on('click', '[data-booking-tab]', function () {
      var $tab = $(this);
      var key = $tab.attr('data-booking-tab');
      $('[data-booking-tab]').removeClass('is-active').attr('aria-selected', 'false');
      $tab.addClass('is-active').attr('aria-selected', 'true');
      $('[data-booking-pane]').prop('hidden', true);
      $('[data-booking-pane="' + key + '"]').prop('hidden', false);
    });
  }

  $(function () {
    initRangeSelector();
    initBookingTabs();
    renderRange('today');
  });
})(jQuery);
