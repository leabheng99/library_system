/* global $, Swal */
(function () {
  'use strict';

  function showLoading(show) {
    var el = document.getElementById('lmsLoading');
    if (!el) return;
    if (show) el.classList.add('show');
    else el.classList.remove('show');
  }

  window.LMS = {
    loading: showLoading
  };

  $(function () {
    $('[data-toggle="tooltip"]').tooltip();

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

      $('.datatable-export').DataTable({
        responsive: true,
        autoWidth: false,
        pageLength: 10,
        dom: 'Bfrtip',
        buttons: [
          { extend: 'print', text: 'បោះពុម្ព' },
          { extend: 'excelHtml5', text: 'Excel' },
          { extend: 'pdfHtml5', text: 'PDF' }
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

    $(document).on('submit', 'form.js-confirm-delete', function (e) {
      e.preventDefault();
      var form = this;

      if (typeof Swal === 'undefined') {
        if (confirm(window.LMS_LANG ? window.LMS_LANG.confirmDeleteText : 'តើអ្នកប្រាកដជាចង់លុបទិន្នន័យនេះមែនទេ?')) form.submit();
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
        if (result.isConfirmed) form.submit();
      });
    });

    $(document).on('submit', 'form.js-loading', function () {
      showLoading(true);
    });
  });
})();
