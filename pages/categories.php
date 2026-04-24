<?php
declare(strict_types=1);

$pageTitle = 'ប្រភេទសៀវភៅ';
$isAdmin = ((current_user()['role'] ?? '') === 'Admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        flash_set('danger', t('សំណើមិនត្រឹមត្រូវ (CSRF)។'));
        redirect('/index.php?page=categories');
    }

    if (!$isAdmin) {
        flash_set('danger', t('អ្នកមិនមានសិទ្ធិអនុវត្តសកម្មភាពនេះទេ។'));
        redirect('/index.php?page=categories');
    }

    $action = post_string('action');

    try {
        if ($action === 'add') {
            $name = post_string('name');
            $desc = post_string('description');

            $photoName = null;
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $imgInfo = getimagesize($_FILES['photo']['tmp_name']);
                if ($imgInfo && in_array($imgInfo['mime'], ['image/jpeg', 'image/png', 'image/gif', 'image/webp'])) {
                    $ext = image_type_to_extension($imgInfo[2], true);
                    $photoName = 'cat_' . time() . '_' . bin2hex(random_bytes(4)) . $ext;
                    $dir = __DIR__ . '/../assets/images/';
                    if (!is_dir($dir)) mkdir($dir, 0755, true);
                    move_uploaded_file($_FILES['photo']['tmp_name'], $dir . $photoName);
                }
            }

            $stmt = db()->prepare('INSERT INTO book_categories (name, description, photo) VALUES (?,?,?)');
            $stmt->bind_param('sss', $name, $desc, $photoName);
            $stmt->execute();
            $stmt->close();
            flash_set('success', t('បានបន្ថែមប្រភេទដោយជោគជ័យ។'));
        } elseif ($action === 'update') {
            $id = post_int('id');
            $name = post_string('name');
            $desc = post_string('description');

            $stmt = db()->prepare('SELECT photo FROM book_categories WHERE id=?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $currentPhoto = $stmt->get_result()->fetch_assoc()['photo'] ?? null;
            $stmt->close();

            $photoName = $currentPhoto;
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $imgInfo = getimagesize($_FILES['photo']['tmp_name']);
                if ($imgInfo && in_array($imgInfo['mime'], ['image/jpeg', 'image/png', 'image/gif', 'image/webp'])) {
                    $ext = image_type_to_extension($imgInfo[2], true);
                    $photoName = 'cat_' . time() . '_' . bin2hex(random_bytes(4)) . $ext;
                    $dir = __DIR__ . '/../assets/images/';
                    if (!is_dir($dir)) mkdir($dir, 0755, true);
                    if (move_uploaded_file($_FILES['photo']['tmp_name'], $dir . $photoName)) {
                        if ($currentPhoto && file_exists($dir . $currentPhoto)) {
                            @unlink($dir . $currentPhoto);
                        }
                    } else {
                        $photoName = $currentPhoto;
                    }
                }
            }

            $stmt = db()->prepare('UPDATE book_categories SET name=?, description=?, photo=? WHERE id=?');
            $stmt->bind_param('sssi', $name, $desc, $photoName, $id);
            $stmt->execute();
            $stmt->close();
            flash_set('success', t('បានកែប្រែប្រភេទដោយជោគជ័យ។'));
        } elseif ($action === 'delete') {
            $id = post_int('id');

            $stmt = db()->prepare('SELECT photo FROM book_categories WHERE id=?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $photo = $stmt->get_result()->fetch_assoc()['photo'] ?? null;
            $stmt->close();

            $stmt = db()->prepare('DELETE FROM book_categories WHERE id=?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();

            if ($photo) {
                $dir = __DIR__ . '/../assets/images/';
                if (file_exists($dir . $photo)) {
                    @unlink($dir . $photo);
                }
            }

            flash_set('success', t('បានលុបប្រភេទដោយជោគជ័យ។'));
        }
    } catch (Throwable $e) {
        flash_set('danger', t('មិនអាចរក្សាទុកបានទេ។ ប្រសិនបើប្រភេទនេះត្រូវបានប្រើដោយសៀវភៅ សូមលុបសៀវភៅជាមុន។'));
    }
    redirect('/index.php?page=categories');
}

$baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
$categories = [];
$res = db()->query('SELECT * FROM book_categories ORDER BY id DESC');
while ($r = $res->fetch_assoc()) $categories[] = $r;
?>

<style>
  /* Glass Card for Categories */
  .category-card-glass {
    position: relative;
    height: 320px; /* Slightly shorter than book cards */
    border-radius: 30px;
    overflow: hidden;
    background: #fff;
    border: 8px solid rgba(255, 255, 255, 0.3);
    box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    transition: transform 0.3s ease;
  }

  .category-card-glass:hover {
    transform: translateY(-10px);
  }

  /* Placeholder Visual instead of Book Photo */
  .card-visual-top {
    width: 100%;
    height: 100%;
    position: absolute;
    top: 0;
    left: 0;
    z-index: 1;
    background: linear-gradient(135deg, #6e8efb, #a777e3);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 5rem;
    color: rgba(255, 255, 255, 0.3);
    font-weight: 800;
  }

  .glass-content {
    position: absolute;
    bottom: 0;
    left: 0;
    width: 100%;
    padding: 20px;
    z-index: 2;
    background: rgba(255, 255, 255, 0.5);
    backdrop-filter: blur(15px);
    -webkit-backdrop-filter: blur(15px);
    border-top: 1px solid rgba(255, 255, 255, 0.5);
    display: flex;
    flex-direction: column;
  }

  .glass-title {
    font-size: 1.2rem;
    font-weight: 800;
    color: #1a1a1a;
    margin-bottom: 5px;
  }

  .glass-subtitle {
    font-size: 0.9rem;
    color: #333;
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
  }

  /* Matching Action Buttons */
  .btn-glass-edit {
    position: absolute;
    bottom: 20px;
    right: 20px;
    background: #ffffff;
    color: #000;
    border: none;
    border-radius: 25px;
    padding: 8px 18px;
    font-weight: bold;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    z-index: 3;
    transition: 0.2s;
  }

  .card-delete-form {
    position: absolute;
    top: 15px;
    right: 15px;
    z-index: 4;
  }

  .btn-card-delete {
    background: rgba(230, 57, 70, 0.85);
    color: white;
    border: none;
    width: 38px;
    height: 38px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    backdrop-filter: blur(5px);
    box-shadow: 0 2px 10px rgba(0,0,0,0.2);
  }

  @media (max-width: 768px) {
    .category-card-glass { height: 300px; }
  }
</style>

<div class="mb-3 d-flex justify-content-between align-items-center">
  <div class="input-group" style="width: 300px;">
    <input type="text" id="customSearch" class="form-control" placeholder="<?= e(t('ស្វែងរកប្រភេទសៀវភៅ...')) ?>">
    <div class="input-group-append">
      <span class="input-group-text"><i class="fas fa-search"></i></span>
    </div>
  </div>
  <div class="d-flex">
    <button id="viewToggle" class="btn btn-outline-primary" data-mode="list">
      <i class="fas fa-th-large mr-md-1"></i> <span class="d-none d-md-inline"><?= e(t('បង្ហាញជាកាត (Cards)')) ?></span>
    </button>

    <?php if ($isAdmin): ?>
    <button class="btn btn-primary ml-2" data-toggle="modal" data-target="#modalAdd">
      <i class="fas fa-plus mr-md-1"></i> <span class="d-none d-md-inline"><?= e(t('បន្ថែមប្រភេទ')) ?></span>
    </button>
    <?php endif; ?>
  </div>
</div>

<div id="listView" class="card card-outline card-primary">
  <div class="card-body">
    <div class="table-responsive">
      <table id="categoriesTable" class="table table-bordered table-striped">
        <thead>
          <tr>
            <th style="width: 50px; text-align: center;"><?= e(t('រូបភាព')) ?></th>
            <th><?= e(t('ID')) ?></th>
            <th><?= e(t('ឈ្មោះប្រភេទ')) ?></th>
            <th><?= e(t('ពិពណ៌នា')) ?></th>
            <?php if ($isAdmin): ?><th style="width:140px;"><?= e(t('សកម្មភាព')) ?></th><?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($categories as $c): ?>
            <tr>
              <td class="text-center align-middle">
                <?php if (!empty($c['photo'])): ?>
                  <img src="<?= $baseUrl ?>/assets/images/<?= e($c['photo']) ?>" alt="Photo" style="width: 45px; height: 45px; object-fit: cover; border-radius: 3px; border: 1px solid #ccc;">
                <?php else: ?>
                  <div style="width: 45px; height: 45px; background-color: #f8f9fa; display: inline-flex; align-items: center; justify-content: center; border-radius: 3px; border: 1px solid #ccc;">
                    <i class="fas fa-image text-muted"></i>
                  </div>
                <?php endif; ?>
              </td>
              <td class="align-middle"><?= e((string)$c['id']) ?></td>
              <td class="align-middle">
                <a href="<?= $baseUrl ?>/index.php?page=books&category_id=<?= e((string)$c['id']) ?>" class="font-weight-bold text-primary" title="មើលសៀវភៅក្នុងប្រភេទនេះ">
                  <?= e((string)$c['name']) ?>
                </a>
              </td>
              <td class="align-middle"><?= e((string)($c['description'] ?? '')) ?></td>
              <?php if ($isAdmin): ?>
              <td class="align-middle">
                <button class="btn btn-warning btn-sm" data-toggle="modal" data-target="#modalEdit"
                  data-id="<?= e((string)$c['id']) ?>" data-name="<?= e((string)$c['name']) ?>"
                  data-description="<?= e((string)($c['description'] ?? '')) ?>"
                  data-photo="<?= e((string)($c['photo'] ?? '')) ?>">
                  <i class="fas fa-edit"></i>
                </button>
                <form method="post" class="d-inline js-confirm-delete">
                  <input type="hidden" name="id" value="<?= e((string)$c['id']) ?>">
                  <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                </form>
              </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div id="gridView" class="row d-none">
  <?php foreach ($categories as $c): ?>
    <div class="col-lg-3 col-md-4 col-sm-6 mb-5 category-item" data-name="<?= e(mb_strtolower((string)$c['name'])) ?>">
      <div class="category-card-glass">
        <a href="<?= $baseUrl ?>/index.php?page=books&category_id=<?= e((string)$c['id']) ?>" class="d-block text-decoration-none" style="height: 100%;">
          <?php if (!empty($c['photo'])): ?>
            <img src="<?= $baseUrl ?>/assets/images/<?= e($c['photo']) ?>" class="card-visual-top" style="object-fit: cover;" alt="Cover">
          <?php else: ?>
            <div class="card-visual-top"><?= e(mb_substr((string)$c['name'], 0, 1)) ?></div>
          <?php endif; ?>

          <div class="glass-content">
            <div class="glass-title text-truncate text-dark"><?= e((string)$c['name']) ?></div>
            <div class="glass-subtitle text-truncate text-dark"><?= $c['description'] ? e((string)$c['description']) : e(t('មិនមានការពិពណ៌នាឡើយ')) ?></div>
          </div>
        </a>
        
        <?php if ($isAdmin): ?>
        <form method="post" class="card-delete-form js-confirm-delete">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= e((string)$c['id']) ?>">
            <button type="submit" class="btn-card-delete" title="<?= e(t('លុបប្រភេទនេះ')) ?>"><i class="fas fa-trash-alt"></i></button>
        </form>
        <?php endif; ?>

        <?php if ($isAdmin): ?>
        <button class="btn-glass-edit" data-toggle="modal" data-target="#modalEdit"
          data-id="<?= e((string)$c['id']) ?>" data-name="<?= e((string)$c['name']) ?>"
          data-description="<?= e((string)($c['description'] ?? '')) ?>"
          data-photo="<?= e((string)($c['photo'] ?? '')) ?>">
          <i class="fas fa-edit"></i> <?= e(t('កែប្រែ')) ?>
        </button>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php if ($isAdmin): ?>
<!-- Add Modal -->
<div class="modal fade" id="modalAdd" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form method="post" class="js-loading" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="add">
        <div class="modal-header">
          <h5 class="modal-title"><?= e(t('បន្ថែមប្រភេទ')) ?></h5>
          <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <div class="modal-body">
          <div class="form-group text-center">
            <label class="d-block text-center"><?= e(t('រូបភាពប្រភេទសៀវភៅ')) ?></label>
            <div class="mb-2">
              <label for="addPhotoInput" style="cursor: pointer;" title="<?= e(t('ចុចដើម្បីជ្រើសរើសរូបថត')) ?>">
                <img id="add_preview" src="<?= $baseUrl ?>/img/emtybook.png"
                  class="img-thumbnail" style="height: 150px; width: 150px; object-fit: cover;" alt="Category Cover">
              </label>
            </div>
            <input type="file" id="addPhotoInput" class="d-none" name="photo" accept="image/*"
              onchange="document.getElementById('add_preview').src = window.URL.createObjectURL(this.files[0])">
          </div>
          <div class="form-group">
            <label><?= e(t('ឈ្មោះប្រភេទ')) ?></label>
            <input type="text" class="form-control" name="name" required>
          </div>
          <div class="form-group">
            <label><?= e(t('ពិពណ៌នា')) ?></label>
            <textarea class="form-control" name="description" rows="3"></textarea>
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
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form method="post" class="js-loading" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" id="edit_id">
        <div class="modal-header">
          <h5 class="modal-title"><?= e(t('កែប្រែប្រភេទ')) ?></h5>
          <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <div class="modal-body">
          <div class="form-group text-center">
            <label class="d-block text-center"><?= e(t('ប្តូររូបភាពប្រភេទសៀវភៅ')) ?></label>
            <div class="mb-2">
              <label for="editPhotoInput" style="cursor: pointer;" title="<?= e(t('ចុចដើម្បីប្តូររូបថត')) ?>">
                <img id="edit_preview" src="<?= $baseUrl ?>/img/emtybook.png"
                  class="img-thumbnail" style="height: 150px; width: 150px; object-fit: cover;" alt="Category Cover">
              </label>
            </div>
            <input type="file" id="editPhotoInput" class="d-none" name="photo" accept="image/*"
              onchange="document.getElementById('edit_preview').src = window.URL.createObjectURL(this.files[0])">
          </div>
          <div class="form-group">
            <label><?= e(t('ឈ្មោះប្រភេទ')) ?></label>
            <input type="text" class="form-control" name="name" id="edit_name" required>
          </div>
          <div class="form-group">
            <label><?= e(t('ពិពណ៌នា')) ?></label>
            <textarea class="form-control" name="description" id="edit_description" rows="3"></textarea>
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
<?php endif; ?>

<script>
  window.addEventListener('load', function () {
    if (!window.jQuery) return;
    $('#modalEdit').on('show.bs.modal', function (event) {
      var button = $(event.relatedTarget);
      $('#edit_id').val(button.data('id'));
      $('#edit_name').val(button.data('name'));
      $('#edit_description').val(button.data('description'));

      var photo = button.data('photo');
      var baseUrl = '<?= $baseUrl ?>';
      var imgSrc = photo ? baseUrl + '/assets/images/' + photo : baseUrl + '/img/emtybook.png';
      $('#edit_preview').attr('src', imgSrc);
    });

    const btn = $('#viewToggle');
    const list = $('#listView');
    const grid = $('#gridView');

    // Load saved preference or default to 'list'
    let currentMode = localStorage.getItem('categoriesViewMode') || 'list';

    function setViewMode(mode) {
      if (mode === 'grid') {
        list.addClass('d-none');
        grid.removeClass('d-none');
        btn.attr('data-mode', 'grid');
        btn.find('i').removeClass('fa-th-large').addClass('fa-list');
        btn.find('span').text('<?= e(t('បង្ហាញជាបញ្ជី (List)')) ?>');
      } else {
        grid.addClass('d-none');
        list.removeClass('d-none');
        btn.attr('data-mode', 'list');
        btn.find('i').removeClass('fa-list').addClass('fa-th-large');
        btn.find('span').text('<?= e(t('បង្ហាញជាកាត (Cards)')) ?>');
      }
      localStorage.setItem('categoriesViewMode', mode);
    }

    // Apply the initial view mode
    setViewMode(currentMode);

    // Initialize DataTables for the categories list
    var categoriesTable = $('#categoriesTable').DataTable({
      responsive: true,
      autoWidth: false,
      pageLength: 10,
      columnDefs: [{
        "searchable": false,
        "targets": <?= $isAdmin ? '[0, 4]' : '[0]' ?>
      }],
      language: {
        search: 'ស្វែងរក:',
        lengthMenu: 'បង្ហាញ _MENU_ ជួរ',
        info: 'បង្ហាញ _START_ ដល់ _END_ នៃ _TOTAL_ ជួរ',
        infoEmpty: 'គ្មានទិន្នន័យ',
        zeroRecords: 'រកមិនឃើញទិន្នន័យ',
        paginate: {
          previous: 'ក្រោយ',
          next: 'បន្ទាប់'
        }
      }
    });

    // Hide the default DataTable search box since we have a custom one
    $('#categoriesTable_filter').hide();

    $('#customSearch').on('keyup', function() {
      var value = $(this).val().toLowerCase();

      // Filter Grid View Cards
      $('#gridView > div').each(function() {
        var card = $(this);
        var title = card.find('.glass-title').text().toLowerCase();
        var desc = card.find('.glass-subtitle').text().toLowerCase();
        var searchableText = title + ' ' + desc;
        $(this).toggle(searchableText.indexOf(value) > -1);
      });

      // Filter List View (DataTable)
      categoriesTable.search(value).draw();
    });

    btn.on('click', function() {
      currentMode = $(this).attr('data-mode') === 'list' ? 'grid' : 'list';
      setViewMode(currentMode);
    });
  });
</script>
