      </div>
    </section>
  </div>

  <footer class="main-footer">
    <strong><?= date('Y') ?> &copy; <?= e(APP_NAME) ?></strong>
    <div class="float-right d-none d-sm-inline-block">
      <b>Version</b> 1.0
    </div>
  </footer>
</div>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- DataTables -->
<script src="https://cdn.jsdelivr.net/npm/datatables.net@1.13.10/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/datatables.net-bs4@1.13.10/js/dataTables.bootstrap4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/datatables.net-responsive@2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/datatables.net-responsive-bs4@2.5.0/js/responsive.bootstrap4.min.js"></script>

<!-- DataTables Buttons (Print/Excel/PDF) -->
<script src="https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/pdfmake@0.2.10/build/pdfmake.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/pdfmake@0.2.10/build/vfs_fonts.js"></script>
<script src="https://cdn.jsdelivr.net/npm/html2pdf.js@0.10.1/dist/html2pdf.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/datatables.net-buttons@2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/datatables.net-buttons-bs4@2.4.2/js/buttons.bootstrap4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/datatables.net-buttons@2.4.2/js/buttons.print.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/datatables.net-buttons@2.4.2/js/buttons.html5.min.js"></script>

<script>
window.LMS_BASE_URL = <?= json_encode(BASE_URL) ?>;
window.LMS_LANG = {
  search: <?= json_encode(t('ស្វែងរក:')) ?>,
  lengthMenu: <?= json_encode(t('បង្ហាញ _MENU_ ជួរ')) ?>,
  info: <?= json_encode(t('បង្ហាញ _START_ ដល់ _END_ នៃ _TOTAL_ ជួរ')) ?>,
  infoEmpty: <?= json_encode(t('គ្មានទិន្នន័យ')) ?>,
  zeroRecords: <?= json_encode(t('រកមិនឃើញទិន្នន័យ')) ?>,
  paginate: {
    previous: <?= json_encode(t('ក្រោយ')) ?>,
    next: <?= json_encode(t('បន្ទាប់')) ?>
  },
  print: <?= json_encode(t('<i class="fas fa-print mr-1"></i> បោះពុម្ព')) ?>,
  confirmDeleteTitle: <?= json_encode(t('បញ្ជាក់ការលុប')) ?>,
  confirmDeleteText: <?= json_encode(t('តើអ្នកប្រាកដជាចង់លុបទិន្នន័យនេះមែនទេ?')) ?>,
  btnDelete: <?= json_encode(t('លុប')) ?>,
  btnCancel: <?= json_encode(t('បោះបង់')) ?>,
  pdfError1: <?= json_encode(t('មិនអាចបង្កើត PDF បានទេ។ សូមពិនិត្យអ៊ីនធឺណិត ហើយសាកល្បងម្តងទៀត។')) ?>,
  pdfError2: <?= json_encode(t('បង្កើត PDF បរាជ័យ។ សូមសាកល្បងម្តងទៀត។')) ?>,
  kingdom: <?= json_encode(t('ព្រះរាជាណាចក្រកម្ពុជា')) ?>,
  nation: <?= json_encode(t('ជាតិ សាសនា ព្រះមហាក្សត្រ')) ?>,
  dept: <?= json_encode(t('មន្ទីរអប់រំ យុវជន និងកីឡា ខេត្ដកំពង់ធំ')) ?>,
  school: <?= json_encode(t('វិទ្យាល័យ ហ៊ុន សែន បល្ល័ង្ក')) ?>,
  report: <?= json_encode(t('របាយការណ៍សៀវភៅ')) ?>
};
</script>
<script src="<?= e(BASE_URL) ?>/assets/js/ib-loading.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>
