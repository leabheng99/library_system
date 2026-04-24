<?php

declare(strict_types=1);

require_admin();
$pageTitle = 'អ្នកប្រើប្រាស់';

// Process Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_verify($_POST['csrf'] ?? null)) {
    flash_set('danger', t('សំណើមិនត្រឹមត្រូវ (CSRF)។'));
    redirect('/index.php?page=users');
  }

  $action = post_string('action');
  try {
    if ($action === 'add') {
      $password = (string)($_POST['password'] ?? '');
      if ($password === '') {
        throw new Exception(t('Password is required for new users.'));
      }
      $username = post_string('username');
      $new_user_id = create_user(
        $username,
        $password,
        post_string('role'),
        post_string('Class'),
        post_string('AcademicLevel')
      );

      // Handle photo upload
      if ($new_user_id > 0 && isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        update_user_photo($new_user_id, $username, $_FILES['photo']);
      }

      flash_set('success', t('បានបន្ថែមអ្នកប្រើប្រាស់ដោយជោគជ័យ។'));
    } elseif ($action === 'update') {
      $user_id = post_int('id');
      $username = post_string('username');
      update_user(
        $user_id,
        $username,
        post_string('role'),
        post_string('Class'),
        post_string('AcademicLevel'),
        (string)($_POST['password'] ?? '')
      );

      // Handle photo upload
      if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        update_user_photo($user_id, $username, $_FILES['photo']);
      }

      flash_set('success', t('បានកែប្រែអ្នកប្រើប្រាស់ដោយជោគជ័យ។'));
    } elseif ($action === 'delete') {
      delete_user(post_int('id'));
      flash_set('success', t('បានលុបអ្នកប្រើប្រាស់ដោយជោគជ័យ។'));
    }
  } catch (Throwable $e) {
    flash_set('danger', t('មានបញ្ហា៖ ') . $e->getMessage());
  }
  redirect('/index.php?page=users');
}

// Prepare Data for View
$users = get_all_users();
?>
<div class="card card-outline card-primary">
  <div class="card-header">
    <h3 class="card-title"><?= e(t('បញ្ជីអ្នកប្រើប្រាស់')) ?></h3>
    <div class="card-tools">
      <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalAdd">
        <i class="fas fa-plus mr-1"></i> <?= e(t('បន្ថែមអ្នកប្រើប្រាស់')) ?>
      </button>
    </div>
  </div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-bordered table-striped datatable">
        <thead>
          <tr>
            <th><?= e(t('រូបថត')) ?></th>
            <th><?= e(t('ឈ្មោះអ្នកប្រើ')) ?></th>
            <th><?= e(t('តួនាទី')) ?></th>
            <th><?= e(t('កម្រិតសិក្សា')) ?></th>
            <th><?= e(t('ទីកន្លែង')) ?></th>
            <th style="width:140px;"><?= e(t('សកម្មភាព')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u) : ?>
            <tr>
              <td class="text-center">
                <?php if (!empty($u['photo'])) : ?>
                  <img src="<?= e(BASE_URL) ?>/uploads/<?= e($u['photo']) ?>" class="img-circle elevation-2" style="width:35px; height:35px; object-fit:cover;" alt="User image">
                <?php else : ?>
                  <i class="fas fa-user-circle fa-2x text-secondary"></i>
                <?php endif; ?>
              </td>
              <td><?= e((string)$u['username']) ?></td>
              <td>
                <span class="badge badge-<?= ($u['role'] === 'Admin') ? 'danger' : 'info' ?>"><?= e($u['role']) ?></span>
              </td>
              <td><?= e((string)($u['AcademicLevel'] ?? 'N/A')) ?></td>
              <td><?= e((string)($u['Class'] ?? 'N/A')) ?></td>
              <td>
                <button class="btn btn-warning btn-sm" data-toggle="modal" data-target="#modalEdit" data-id="<?= e((string)$u['id']) ?>" data-username="<?= e((string)$u['username']) ?>" data-role="<?= e((string)$u['role']) ?>" data-class="<?= e((string)($u['Class'] ?? '')) ?>" data-academiclevel="<?= e((string)($u['AcademicLevel'] ?? '')) ?>" data-photo="<?= e((string)($u['photo'] ?? '')) ?>">
                  <i class="fas fa-edit"></i>
                </button>
                <form method="post" class="d-inline js-confirm-delete">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= e((string)$u['id']) ?>">
                  <button type="submit" class="btn btn-danger btn-sm">
                    <i class="fas fa-trash"></i>
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="modalAdd" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <form method="post" class="js-loading" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="add">
        <div class="modal-header">
          <h5 class="modal-title"><?= e(t('បន្ថែមអ្នកប្រើប្រាស់')) ?></h5>
          <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <div class="modal-body">
          <div class="form-group text-center mb-3">
            <label><?= e(t('រូបថត')) ?></label><br>
            <label for="addPhotoInput" style="cursor: pointer;" title="<?= e(t('ចុចដើម្បីជ្រើសរើសរូបថត')) ?>">
              <img id="addPhotoPreview" src="<?= e(BASE_URL) ?>/img/emtyuser.png" class="img-circle elevation-2" style="width: 100px; height: 100px; object-fit: cover;" alt="Default User Image">
            </label>
            <input type="file" id="addPhotoInput" class="d-none" name="photo" accept="image/jpeg, image/png, image/gif">
          </div>
          <hr>
          <div class="form-row">
            <div class="form-group col-md-6">
              <label><?= e(t('ឈ្មោះអ្នកប្រើ')) ?></label>
              <input type="text" class="form-control" name="username" required>
            </div>
            <div class="form-group col-md-6">
              <label><?= e(t('ពាក្យសម្ងាត់')) ?></label>
              <input type="password" class="form-control" name="password" required>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group col-md-4">
              <label><?= e(t('តួនាទី')) ?></label>
              <select class="form-control" name="role" required>
                <option value="User">User</option>
                <option value="Admin">Admin</option>
              </select>
            </div>
            <div class="form-group col-md-4">
              <label><?= e(t('កម្រិតសិក្សា (AcademicLevel)')) ?></label>
              <select class="form-control" name="AcademicLevel">
                <option value="">-- <?= e(t('ជ្រើសរើស')) ?> --</option>
                <option value="Primary">Primary</option>
                <option value="Secondary">Secondary</option>
                <option value="High School">High School</option>
                <option value="College">College</option>
              </select>
            </div>
            <div class="form-group col-md-4">
              <label><?= e(t('ថ្នាក់រៀន (Class)')) ?></label>
              <input type="text" class="form-control" name="Class">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal"><?= e(t('បោះបង់')) ?></button>
          <button type="submit" class="btn btn-primary"><?= e(t('រក្សាទុក')) ?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="modalEdit" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <form method="post" class="js-loading" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" id="edit_id">
        <div class="modal-header">
          <h5 class="modal-title"><?= e(t('កែប្រែអ្នកប្រើប្រាស់')) ?></h5>
          <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <div class="modal-body">
          <div class="form-group text-center mb-3">
            <label><?= e(t('រូបថតថ្មី')) ?></label><br>
            <label for="editPhotoInput" style="cursor: pointer;" title="<?= e(t('ចុចដើម្បីផ្លាស់ប្តូររូបថត')) ?>">
              <img id="edit_photo_preview" src="" class="img-circle elevation-2" style="width: 100px; height: 100px; object-fit: cover;" alt="User Image">
            </label>
            <input type="file" id="editPhotoInput" class="d-none" name="photo" accept="image/jpeg, image/png, image/gif">
            <small class="text-muted d-block mt-1"><?= e(t('ចុចលើរូបថតដើម្បីប្តូរ។ ទុកឱ្យនៅទំនេរប្រសិនបើមិនចង់ប្តូរ។')) ?></small>
          </div>
          <hr>
          <div class="form-row">
            <div class="form-group col-md-6">
              <label><?= e(t('ឈ្មោះអ្នកប្រើ')) ?></label>
              <input type="text" class="form-control" name="username" id="edit_username" required>
            </div>
            <div class="form-group col-md-6">
              <label><?= e(t('ពាក្យសម្ងាត់ថ្មី')) ?></label>
              <input type="password" class="form-control" name="password" placeholder="<?= e(t('ទុកឱ្យនៅទំនេរ ប្រសិនបើមិនចង់ប្តូរ')) ?>">
            </div>
          </div>
          <div class="form-row">
            <div class="form-group col-md-4">
              <label><?= e(t('តួនាទី')) ?></label>
              <select class="form-control" name="role" id="edit_role" required>
                <option value="User">User</option>
                <option value="Admin">Admin</option>
              </select>
            </div>
            <div class="form-group col-md-4">
              <label><?= e(t('កម្រិតសិក្សា (Study In)')) ?></label>
              <select class="form-control" name="AcademicLevel" id="edit_AcademicLevel">
                <option value="">-- <?= e(t('ជ្រើសរើស')) ?> --</option>
                <option value="Primary">Primary</option>
                <option value="Secondary">Secondary</option>
                <option value="High School">High School</option>
                <option value="College">College</option>
              </select>
            </div>
            <div class="form-group col-md-4">
              <label><?= e(t('ថ្នាក់រៀន (Class)')) ?></label>
              <input type="text" class="form-control" name="Class" id="edit_Class">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal"><?= e(t('បោះបង់')) ?></button>
          <button type="submit" class="btn btn-primary"><?= e(t('រក្សាទុក')) ?></button>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
  window.addEventListener('load', function() {
    if (!window.jQuery) return;
    $('#modalEdit').on('show.bs.modal', function(event) {
      var button = $(event.relatedTarget);
      $('#edit_id').val(button.data('id'));
      $('#edit_username').val(button.data('username'));
      $('#edit_role').val(button.data('role'));
      // New fields
      $('#edit_Class').val(button.data('class'));
      $('#edit_AcademicLevel').val(button.data('academiclevel'));

      var photo = button.data('photo');
      var baseUrl = '<?= e(BASE_URL) ?>';
      var imgSrc = photo ? baseUrl + '/uploads/' + photo : baseUrl + '/img/emtyuser.png';
      $('#edit_photo_preview').attr('src', imgSrc);
    });

    // Live preview for Add Modal
    $('#addPhotoInput').on('change', function() {
      if (this.files && this.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
          $('#addPhotoPreview').attr('src', e.target.result);
        }
        reader.readAsDataURL(this.files[0]);
      } else {
        $('#addPhotoPreview').attr('src', '<?= e(BASE_URL) ?>/img/emtyuser.png');
      }
    });

    // Live preview for Edit Modal
    $('#editPhotoInput').on('change', function() {
      if (this.files && this.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
          $('#edit_photo_preview').attr('src', e.target.result);
        }
        reader.readAsDataURL(this.files[0]);
      }
    });
  });
</script>