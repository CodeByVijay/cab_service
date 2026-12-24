/**
 * VeloCab Admin Shared Module Interactions
 * Search, status filtering, sorting, conditional forms, local image previews,
 * fare calculator, unsaved-changes guard & confirmation dialogs.
 */
(function ($) {
  'use strict';

  var formDirty = false;

  function toast(msg) {
    if (window.VeloCabAdmin && typeof window.VeloCabAdmin.toast === 'function') {
      window.VeloCabAdmin.toast(msg);
    }
  }

  /* ---- Modern DataTable Engine: Search, Filters, Active Chips, Sort, Page Size & Pagination ---- */
  function initListFiltering() {
    $('[data-list-root]').each(function () {
      var $root = $(this);
      var $search = $root.find('[data-list-search]');
      var $filters = $root.find('[data-list-filter]');
      var $items = $root.find('[data-list-item]');
      var $empty = $root.find('[data-list-empty]');
      var $count = $root.find('[data-list-count]');
      var $toolbar = $root.find('.mod-toolbar').first();
      var $pagination = $root.find('.mod-pagination').first();
      var state = { page: 1, pageSize: 10 };

      // Auto-inject search clear (×) button inside .mod-search
      var $clearBtn = null;
      if ($search.length) {
        $clearBtn = $('<button type="button" class="mod-search__clear" aria-label="Clear search" hidden>&times;</button>');
        $search.after($clearBtn);
        $clearBtn.on('click', function () {
          $search.val('').focus();
          state.page = 1;
          apply();
        });
      }

      // Inject Active Filter Chips bar automatically after toolbar
      var $chipsBar = $('<div class="mod-active-filters" hidden></div>');
      if ($toolbar.length) {
        $toolbar.after($chipsBar);
      }

      // Ensure Pagination bar has Page Size selector (10, 25, 50, 100) + Prev/Numbers/Next
      var $sizeSelect = null;
      var $pageBtns = null;
      if ($pagination.length) {
        $sizeSelect = $('<select aria-label="Rows per page">' +
          '<option value="10" selected>10 / page</option>' +
          '<option value="25">25 / page</option>' +
          '<option value="50">50 / page</option>' +
          '<option value="100">100 / page</option>' +
          '</select>');
        var $sizeWrap = $('<div class="mod-page-size"></div>').append($sizeSelect);
        $pageBtns = $pagination.find('.mod-pagination__btns');
        if (!$pageBtns.length) {
          $pageBtns = $('<div class="mod-pagination__btns"></div>');
          $pagination.append($pageBtns);
        }
        $pageBtns.before($sizeWrap);
      }

      function renderChips(q) {
        $chipsBar.empty();
        var hasAny = false;

        if (q !== '') {
          hasAny = true;
          var $sc = $('<span class="mod-chip"></span>').text('Search: "' + q + '" ');
          $sc.append($('<button type="button" aria-label="Remove search filter">&times;</button>').on('click', function () {
            $search.val('');
            state.page = 1;
            apply();
          }));
          $chipsBar.append($sc);
        }

        $filters.each(function () {
          var $f = $(this);
          var val = $.trim($f.val() || '');
          if (val !== '' && val.toLowerCase() !== 'all') {
            hasAny = true;
            var labelText = $f.find('option:selected').text() || val;
            var $fc = $('<span class="mod-chip"></span>').text(labelText + ' ');
            $fc.append($('<button type="button" aria-label="Remove filter">&times;</button>').on('click', function () {
              $f.val('all');
              state.page = 1;
              apply();
            }));
            $chipsBar.append($fc);
          }
        });

        if (hasAny) {
          $chipsBar.append($('<button type="button" class="mod-clear-all">Clear all filters</button>').on('click', function () {
            $search.val('');
            $filters.val('all');
            state.page = 1;
            apply();
          }));
        }

        $chipsBar.prop('hidden', !hasAny);
      }

      function apply() {
        // Re-query items in case table rows were sorted
        $items = $root.find('[data-list-item]');
        var q = $.trim($search.val() || '').toLowerCase();
        var orderedUids = [];
        var seenUid = {};
        var matchedMap = {};

        $items.each(function (idx) {
          var $el = $(this);
          var uid = $el.attr('data-uid') || ('row-' + idx);
          var text = ($el.text() || '').toLowerCase();
          var ok = (q === '' || text.indexOf(q) !== -1);

          $filters.each(function () {
            var $f = $(this);
            var key = $f.attr('data-list-filter');
            var val = $.trim($f.val() || '').toLowerCase();
            if (val !== '' && val !== 'all') {
              var itemVal = String($el.attr('data-' + key) || '').toLowerCase();
              if (itemVal !== val) {
                ok = false;
              }
            }
          });

          if (ok) {
            matchedMap[uid] = true;
            if (!seenUid[uid]) {
              seenUid[uid] = true;
              orderedUids.push(uid);
            }
          }
        });

        var total = orderedUids.length;
        var totalPages = Math.max(1, Math.ceil(total / state.pageSize));
        if (state.page > totalPages) {
          state.page = totalPages;
        }

        var startIdx = (state.page - 1) * state.pageSize;
        var endIdx = Math.min(total, startIdx + state.pageSize);
        var pageUids = {};
        for (var i = startIdx; i < endIdx; i++) {
          pageUids[orderedUids[i]] = true;
        }

        $items.each(function (idx) {
          var $el = $(this);
          var uid = $el.attr('data-uid') || ('row-' + idx);
          $el.toggle(!!matchedMap[uid] && !!pageUids[uid]);
        });

        $empty.toggle(total === 0);

        if ($count.length) {
          if (total === 0) {
            $count.text('Showing 0 of 0 records');
          } else {
            $count.text('Showing ' + (startIdx + 1) + '–' + endIdx + ' of ' + total + ' records');
          }
        }

        if ($pageBtns && $pageBtns.length) {
          $pageBtns.empty();
          var $prev = $('<button type="button" class="mod-page-btn" aria-label="Previous page">&laquo;</button>')
            .prop('disabled', state.page <= 1)
            .on('click', function () { state.page--; apply(); });
          $pageBtns.append($prev);

          for (var p = 1; p <= totalPages; p++) {
            (function (pg) {
              $pageBtns.append(
                $('<button type="button" class="mod-page-btn"></button>')
                  .text(pg)
                  .toggleClass('is-active', pg === state.page)
                  .on('click', function () { state.page = pg; apply(); })
              );
            })(p);
          }

          var $next = $('<button type="button" class="mod-page-btn" aria-label="Next page">&raquo;</button>')
            .prop('disabled', state.page >= totalPages)
            .on('click', function () { state.page++; apply(); });
          $pageBtns.append($next);
        }

        renderChips(q);
        if ($clearBtn) {
          $clearBtn.prop('hidden', q === '');
        }
      }

      $search.on('input', function () { state.page = 1; apply(); });
      $filters.on('change', function () { state.page = 1; apply(); });
      if ($sizeSelect) {
        $sizeSelect.on('change', function () {
          state.pageSize = parseInt($sizeSelect.val(), 10) || 10;
          state.page = 1;
          apply();
        });
      }
      $root.data('modApplyList', apply);
      apply();
    });
  }

  /* ---- Smart Column Sort (Desktop Table — Numeric & Text Aware) ---- */
  function initTableSort() {
    $(document).on('click', 'th[data-sort-col]', function () {
      var $th = $(this);
      var colIdx = $th.index();
      var $table = $th.closest('table');
      var $tbody = $table.find('tbody');
      var dir = $th.attr('data-sort-dir') === 'asc' ? 'desc' : 'asc';
      $table.find('th[data-sort-col]').removeAttr('data-sort-dir');
      $th.attr('data-sort-dir', dir);

      var rows = $tbody.find('tr').get();
      rows.sort(function (a, b) {
        var rawA = $(a).children('td').eq(colIdx).text().trim();
        var rawB = $(b).children('td').eq(colIdx).text().trim();
        var numA = parseFloat(rawA.replace(/[₹,\s]/g, ''));
        var numB = parseFloat(rawB.replace(/[₹,\s]/g, ''));
        if (!isNaN(numA) && !isNaN(numB) && /^[₹\d.,\s-]+$/.test(rawA.split('\n')[0])) {
          return dir === 'asc' ? numA - numB : numB - numA;
        }
        var A = rawA.toLowerCase();
        var B = rawB.toLowerCase();
        if (A < B) { return dir === 'asc' ? -1 : 1; }
        if (A > B) { return dir === 'asc' ? 1 : -1; }
        return 0;
      });
      $.each(rows, function (_, row) { $tbody.append(row); });

      var $root = $th.closest('[data-list-root]');
      if ($root.length && typeof $root.data('modApplyList') === 'function') {
        $root.data('modApplyList')();
      }
    });
  }

  /* ---- Conditional Fields for Create Booking (5 Service Modes) ---- */
  function initBookingServiceForm() {
    var $form = $('#adm-create-booking-form');
    if (!$form.length) {
      return;
    }

    function syncService() {
      var mode = $('#bk-service').val();
      $form.find('[data-show-for]').each(function () {
        var $field = $(this);
        var allowed = ($field.attr('data-show-for') || '').split(',');
        var show = allowed.indexOf(mode) !== -1;
        $field.toggle(show);
        $field.find('input, select, textarea').prop('disabled', !show);
      });
      recalcFare();
    }

    function recalcFare() {
      var baseMap = {
        'one-way': 2450,
        'round-trip': 4800,
        'in-city': 650,
        'hourly': 2400,
        'airport': 950
      };
      var catMult = {
        'Hatchback': 0.85,
        'Sedan': 1.0,
        'SUV': 1.35,
        'Premium SUV': 1.65,
        'Luxury Sedan': 2.5,
        'Tempo Traveller': 2.8
      };
      var mode = $('#bk-service').val() || 'one-way';
      var cat = $('#bk-category').val() || 'Sedan';
      var base = Math.round((baseMap[mode] || 2000) * (catMult[cat] || 1));
      var extra = Math.max(0, parseInt($('#bk-extra').val() || '0', 10));
      var disc = Math.max(0, parseInt($('#bk-discount').val() || '0', 10));
      var sub = Math.max(0, base + extra - disc);
      var tax = Math.round(sub * 0.05);
      var total = sub + tax;

      $('#calc-base').text('₹' + base.toLocaleString('en-IN'));
      $('#calc-extra').text('₹' + extra.toLocaleString('en-IN'));
      $('#calc-disc').text('-₹' + disc.toLocaleString('en-IN'));
      $('#calc-tax').text('₹' + tax.toLocaleString('en-IN'));
      $('#calc-total').text('₹' + total.toLocaleString('en-IN'));
    }

    $('#bk-service, #bk-category').on('change', syncService);
    $('#bk-extra, #bk-discount').on('input', recalcFare);
    syncService();
  }

  /* ---- Local File / Image Upload Previews (Shared Across Upload Forms) ---- */
  function formatFileSize(bytes) {
    if (!bytes || bytes < 1024) {
      return (bytes || 0) + ' B';
    }
    if (bytes < 1024 * 1024) {
      return (bytes / 1024).toFixed(1) + ' KB';
    }
    return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
  }

  function initImagePreviews() {
    $(document).on('change', '[data-image-preview]', function () {
      var input = this;
      var target = $(input).attr('data-image-preview');
      var $box = $(target);
      var $zone = $(input).closest('.mod-upload-zone');
      var $selected = $zone.find('[data-file-meta]');
      var $clear = $zone.find('[data-file-clear]');
      if (!$box.length) {
        return;
      }
      $box.empty();

      if (!input.files || !input.files.length) {
        $selected.text('').prop('hidden', true);
        $clear.prop('hidden', true);
        return;
      }

      var names = [];
      for (var i = 0; i < input.files.length; i++) {
        names.push(input.files[i].name + ' (' + formatFileSize(input.files[i].size) + ')');
      }
      if ($selected.length) {
        $selected.text(names.join(', ')).prop('hidden', false);
      }
      if ($clear.length) {
        $clear.prop('hidden', false);
      }

      for (var j = 0; j < Math.min(input.files.length, 6); j++) {
        var file = input.files[j];
        if (file.type && file.type.indexOf('image/') === 0 && window.URL && window.URL.createObjectURL) {
          var url = window.URL.createObjectURL(file);
          $box.append($('<img>', { src: url, alt: file.name }));
        } else {
          $box.append($('<span class="mod-upload-file-chip"></span>').text(file.name + ' · ' + formatFileSize(file.size)));
        }
      }
    });

    $(document).on('click', '[data-file-clear]', function () {
      var $zone = $(this).closest('.mod-upload-zone');
      var $input = $zone.find('input[type="file"]');
      $input.val('');
      $input.trigger('change');
    });

    $(document).on('dragover dragenter', '.mod-upload-zone', function (e) {
      e.preventDefault();
      $(this).addClass('is-dragover');
    }).on('dragleave dragend drop', '.mod-upload-zone', function () {
      $(this).removeClass('is-dragover');
    });
  }

  /* ---- Demo Form Validation & Honest UI-Only Save Feedback ---- */
  function initDemoForms() {
    $('form[data-demo-form]').on('input change', function () {
      formDirty = true;
    }).on('submit', function (e) {
      e.preventDefault();
      var $f = $(this);
      var firstInvalid = null;

      $f.find('[required]').each(function () {
        var $el = $(this);
        if ($el.prop('disabled')) {
          return;
        }
        var val = $.trim($el.val() || '');
        var empty = val === '';
        $el.css('border-color', empty ? 'var(--adm-danger)' : '');
        $el.closest('.adm-field').toggleClass('is-invalid', empty);
        if (empty && !firstInvalid) {
          firstInvalid = $el;
        }
      });

      if (firstInvalid) {
        firstInvalid.focus();
        toast('Please fill in all required fields.');
        return;
      }

      formDirty = false;
      toast('Form validated.');
    });

    window.addEventListener('beforeunload', function (e) {
      if (formDirty) {
        e.preventDefault();
        e.returnValue = '';
      }
    });
  }

  /* ---- Action Confirmation Triggers ---- */
  function initConfirmActions() {
    $(document).on('click', '[data-demo-action]', function () {
      var label = $(this).attr('data-demo-action') || 'Action';
      var detail = $(this).attr('data-demo-detail') || 'No record was changed.';
      if (window.VeloCabAdmin && typeof window.VeloCabAdmin.preview === 'function') {
        $('#adm-preview-modal-title').text(label);
        $('#adm-preview-modal-text').text(detail);
        $('#adm-preview-modal').addClass('is-open').attr('aria-hidden', 'false');
      } else {
        toast(label);
      }
    });
  }

  /* ---- Tabs Switcher ---- */
  function initModuleTabs() {
    $(document).on('click', '[data-mod-tab]', function () {
      var $btn = $(this);
      var key = $btn.attr('data-mod-tab');
      var $wrap = $btn.closest('[data-mod-tabs-root]');
      $wrap.find('[data-mod-tab]').removeClass('is-active').attr('aria-selected', 'false');
      $btn.addClass('is-active').attr('aria-selected', 'true');
      $wrap.find('[data-mod-pane]').prop('hidden', true);
      $wrap.find('[data-mod-pane="' + key + '"]').prop('hidden', false);
    });
  }

  $(function () {
    initListFiltering();
    initTableSort();
    initBookingServiceForm();
    initImagePreviews();
    initDemoForms();
    initConfirmActions();
    initModuleTabs();
  });
})(jQuery);
