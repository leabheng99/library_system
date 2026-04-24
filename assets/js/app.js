/* global $, Swal */
(function () {
  'use strict';

  function showLoading(show) {
    if (window.iBLoading) {
      if (show) window.iBLoading.show();
      else window.iBLoading.hide();
      return;
    }
  }

  window.LMS = {
    loading: showLoading
  };

  function slugifyFileName(input) {
    var text = String(input || '').trim();
    if (!text) return 'report';
    return text
      .replace(/[^\w\u1780-\u17FF\s-]/g, '')
      .replace(/\s+/g, '-')
      .toLowerCase();
  }

  function getReportFileKey(pane) {
    var id = (pane.attr('id') || '').toLowerCase();
    if (id.indexOf('books') !== -1) return 'books-report';
    if (id.indexOf('borrowed') !== -1) return 'borrowed-report';
    if (id.indexOf('returned') !== -1) return 'returned-report';
    if (id.indexOf('categories') !== -1) return 'categories-report';
    return 'report';
  }

  function buildPdfWrapper(dt) {
    var pane = $(dt.table().container()).closest('.tab-pane');
    var exportData = dt.buttons.exportData({
      modifier: {
        search: 'applied',
        order: 'applied'
      }
    });

    var wrapper = document.createElement('div');
    wrapper.style.padding = '10px';
    wrapper.style.background = '#fff';
    wrapper.style.fontFamily = '"Khmer OS Battambang","Battambang",sans-serif';

    var header = pane.find('.kh-report-header').first()[0];
    if (header) wrapper.appendChild(header.cloneNode(true));

    var table = document.createElement('table');
    table.style.width = '100%';
    table.style.borderCollapse = 'collapse';
    table.style.fontSize = '12px';

    var thead = document.createElement('thead');
    var headTr = document.createElement('tr');
    (exportData.header || []).forEach(function (text) {
      var th = document.createElement('th');
      th.textContent = text;
      th.style.border = '1px solid #444';
      th.style.padding = '6px';
      th.style.background = '#f2f2f2';
      th.style.fontWeight = '700';
      th.style.textAlign = 'left';
      headTr.appendChild(th);
    });
    thead.appendChild(headTr);
    table.appendChild(thead);

    var tbody = document.createElement('tbody');
    (exportData.body || []).forEach(function (row) {
      var tr = document.createElement('tr');
      row.forEach(function (cell) {
        var td = document.createElement('td');
        td.textContent = String(cell).replace(/<[^>]*>/g, '');
        td.style.border = '1px solid #444';
        td.style.padding = '6px';
        td.style.verticalAlign = 'top';
        tr.appendChild(td);
      });
      tbody.appendChild(tr);
    });
    table.appendChild(tbody);
    wrapper.appendChild(table);

    return {
      pane: pane,
      wrapper: wrapper,
      columns: (exportData.header || []).length
    };
  }

  function exportTableToPdf(dt) {
    if (typeof window.html2pdf === 'undefined') {
      alert(window.LMS_LANG ? window.LMS_LANG.pdfError1 : 'មិនអាចបង្កើត PDF បានទេ។ សូមពិនិត្យអ៊ីនធឺណិត ហើយសាកល្បងម្តងទៀត។');
      return;
    }

    var data = buildPdfWrapper(dt);
    var activeLabel = data.pane.find('.kh-report-line.title').first().text() || '';
    var reportKey = getReportFileKey(data.pane);
    var stamp = new Date().toISOString().slice(0, 10);
    var prettyPart = slugifyFileName(activeLabel);
    var filename = (prettyPart ? prettyPart + '-' : '') + reportKey + '-' + stamp + '.pdf';
    var orientation = data.columns > 6 ? 'landscape' : 'portrait';

    var mount = document.createElement('div');
    mount.style.position = 'fixed';
    mount.style.left = '0';
    mount.style.top = '0';
    mount.style.width = '1200px';
    mount.style.maxWidth = '1200px';
    mount.style.opacity = '0';
    mount.style.pointerEvents = 'none';
    mount.style.zIndex = '-1';
    mount.style.background = '#fff';
    mount.appendChild(data.wrapper);
    document.body.appendChild(mount);
    showLoading(true);

    window.html2pdf()
      .set({
        filename: filename,
        margin: [8, 8, 8, 8],
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 1.8, useCORS: true, letterRendering: true },
        jsPDF: { unit: 'mm', format: 'a4', orientation: orientation },
        pagebreak: { mode: ['avoid-all', 'css', 'legacy'] }
      })
      .from(data.wrapper)
      .save()
      .catch(function () {
        alert(window.LMS_LANG ? window.LMS_LANG.pdfError2 : 'បង្កើត PDF បរាជ័យ។ សូមសាកល្បងម្តងទៀត។');
      })
      .finally(function () {
        showLoading(false);
        if (mount && mount.parentNode) {
          mount.parentNode.removeChild(mount);
        }
      });
  }

  $(function () {
    // Activate Bootstrap tooltips
    $('[data-toggle="tooltip"]').tooltip();

    // DataTables default setup (if table has .datatable)
    if ($.fn.DataTable) {
      // Prevent DataTables from showing alert popups on error
      $.fn.dataTable.ext.errMode = 'none';

      $('.datatable').DataTable({
        responsive: true,
        autoWidth: false,
        pageLength: 10,
        language: {
          search: window.LMS_LANG ? window.LMS_LANG.search : 'ស្វែងរក:',
          lengthMenu: window.LMS_LANG ? window.LMS_LANG.lengthMenu : 'បង្ហាញ _MENU_ ជួរ',
          info: window.LMS_LANG ? window.LMS_LANG.info : 'បង្ហាញ _START_ ដល់ _END_ នៃ _TOTAL_ ជួរ',
          infoEmpty: window.LMS_LANG ? window.LMS_LANG.infoEmpty : 'គ្មានទិន្នន័យ',
          zeroRecords: window.LMS_LANG ? window.LMS_LANG.zeroRecords : 'រកមិនឃើញទិន្នន័យ',
          paginate: window.LMS_LANG ? window.LMS_LANG.paginate : { previous: 'ក្រោយ', next: 'បន្ទាប់' }
        }
      });

      // DataTables with export buttons (if table has .datatable-export)
      var baseUrl = (window.LMS_BASE_URL || '').replace(/\/$/, '');
      $('.datatable-export').DataTable({
        responsive: true,
        autoWidth: false,
        pageLength: 10,
        dom: 'Bfrtip',
        buttons: [
          {
            extend: 'print',
            text: window.LMS_LANG ? window.LMS_LANG.print : '<i class="fas fa-print mr-1"></i> បោះពុម្ព',
            className: 'btn-primary',
            title: '',
            messageTop:
              '<div class="kh-print-head">' +
                '<div class="wrap">' +
                '<div class="row-top">' +
                  '<div><img src="' + window.location.origin + baseUrl + '/img/logo/logo.png" style="width:66px;height:auto;" alt="Logo"></div>' +
                  '<div>' +
                    '<div class="line top">' + (window.LMS_LANG ? window.LMS_LANG.kingdom : 'ព្រះរាជាណាចក្រកម្ពុជា') + '</div>' +
                    '<div class="line mid">' + (window.LMS_LANG ? window.LMS_LANG.nation : 'ជាតិ សាសនា ព្រះមហាក្សត្រ') + '</div>' +
                  '</div>' +
                '</div>' +
                '<div class="line lib">' + (window.LMS_LANG ? window.LMS_LANG.dept : 'មន្ទីរអប់រំ យុវជន និងកីឡា ខេត្ដកំពង់ធំ') + '</div>' +
                '<div class="line school">' + (window.LMS_LANG ? window.LMS_LANG.school : 'វិទ្យាល័យ ហ៊ុន សែន បល្ល័ង្ក') + '</div>' +
                '<div class="line rpt">' + (window.LMS_LANG ? window.LMS_LANG.report : 'របាយការណ៍សៀវភៅ') + '</div>' +
                '</div>' +
              '</div>',
            customize: function (win) {
              var css = '' +
                '<style>' +
                '@page{size:auto;margin:12mm;}' +
                'body{font-family:"Khmer OS Battambang","Battambang",sans-serif !important;}' +
                '.kh-print-head{ margin-bottom:12px; line-height:1.35; }' +
                '.kh-print-head .wrap{max-width:none;width:100%;margin:0;}' +
                '.kh-print-head .row-top{position:relative;display:flex;align-items:flex-start;width:100%;max-width:none;min-height:78px;margin:0;}' +
                '.kh-print-head .row-top > div:first-child{width:86px;z-index:2;margin-left:82px;}' +
                '.kh-print-head .row-top > div:last-child{position:absolute;left:0;right:0;top:0;z-index:1;}' +
                '.kh-print-head .line{' +
                  'font-family:"Khmer OS Moul Light","Moul","Khmer OS Battambang","Battambang",sans-serif !important;' +
                  'color:#000; font-weight:400;' +
                '}' +
                '.kh-print-head .top{font-size:19px;text-align:center;width:100%;}' +
                '.kh-print-head .mid{font-size:18px;text-align:center;width:100%;}' +
                '.kh-print-head .school, .kh-print-head .lib{font-size:19px !important; text-align:left; max-width:700px; margin:2px 0 0; padding-left:0;}' +
                '.kh-print-head .rpt{font-size:20px; margin-top:6px; text-align:center; width:100%;}' +
                'table{width:100% !important; border-collapse:collapse !important;}' +
                'table th, table td{border:1px solid #444 !important; padding:6px !important;}' +
                '</style>';
              $(win.document.head).append(css);
            }
          },
          {
            extend: 'excelHtml5',
            text: '<i class="fas fa-file-excel mr-1"></i> Excel',
            className: 'btn-success'
          },
          {
            text: '<i class="fas fa-file-pdf mr-1"></i> PDF',
            className: 'btn-danger',
            action: function (e, dt) {
              exportTableToPdf(dt);
            }
          }
        ],
        language: {
          search: window.LMS_LANG ? window.LMS_LANG.search : 'ស្វែងរក:',
          lengthMenu: window.LMS_LANG ? window.LMS_LANG.lengthMenu : 'បង្ហាញ _MENU_ ជួរ',
          info: window.LMS_LANG ? window.LMS_LANG.info : 'បង្ហាញ _START_ ដល់ _END_ នៃ _TOTAL_ ជួរ',
          infoEmpty: window.LMS_LANG ? window.LMS_LANG.infoEmpty : 'គ្មានទិន្នន័យ',
          zeroRecords: window.LMS_LANG ? window.LMS_LANG.zeroRecords : 'រកមិនឃើញទិន្នន័យ',
          paginate: window.LMS_LANG ? window.LMS_LANG.paginate : { previous: 'ក្រោយ', next: 'បន្ទាប់' }
        }
      });
    }

    // Confirm delete (forms with .js-confirm-delete)
    $(document).on('submit', 'form.js-confirm-delete', function (e) {
      e.preventDefault();
      var form = this;

      if (typeof Swal === 'undefined') {
        if (confirm(window.LMS_LANG ? window.LMS_LANG.confirmDeleteText : 'តើអ្នកប្រាកដជាចង់លុបទិន្នន័យនេះមែនទេ?')) {
          showLoading(true);
          form.submit();
        } else {
          showLoading(true);
          setTimeout(function () {
            showLoading(false);
          }, 250);
        }
        return;
      }

      Swal.fire({
        icon: 'warning',
        title: window.LMS_LANG ? window.LMS_LANG.confirmDeleteTitle : 'បញ្ជាក់ការលុប',
        text: window.LMS_LANG ? window.LMS_LANG.confirmDeleteText : 'តើអ្នកប្រាកដជាចង់លុបទិន្នន័យនេះមែនទេ?',
        showCancelButton: true,
        confirmButtonText: window.LMS_LANG ? window.LMS_LANG.btnDelete : 'លុប',
        cancelButtonText: window.LMS_LANG ? window.LMS_LANG.btnCancel : 'បោះបង់'
      }).then(function (result) {
        if (result.isConfirmed) {
          showLoading(true);
          form.submit();
        } else if (result.dismiss === Swal.DismissReason.cancel) {
          showLoading(true);
          setTimeout(function () {
            showLoading(false);
          }, 250);
        }
      });
    });

    // Global loading on any form submit (opt-in with .js-loading)
    $(document).on('submit', 'form.js-loading', function () {
      showLoading(true);
    });
  });
})();
