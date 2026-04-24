<?php

declare(strict_types=1);

$pageTitle = 'គ្រប់គ្រងសៀវភៅ';
$isAdmin = ((current_user()['role'] ?? '') === 'Admin');

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_verify($_POST['csrf'] ?? null)) {
    flash_set('danger', t('សំណើមិនត្រឹមត្រូវ (CSRF)។'));
    redirect('/index.php?page=books');
  }

  $action = post_string('action');

  if (!$isAdmin && $action !== 'request_borrow') {
    flash_set('danger', t('អ្នកមិនមានសិទ្ធិអនុវត្តសកម្មភាពនេះទេ។'));
    redirect('/index.php?page=books');
  }

  try {
    if ($action === 'add') {
      $grade = post_string('grade');
      $title = post_string('title');
      $categoryId = post_int('category_id');
      $author = post_string('author');
      $publisher = post_string('publisher');
      $year = post_int('publish_year');
      $qty = max(0, post_int('quantity'));
      $status = $qty > 0 ? 'មានស្តុក' : 'អស់ស្តុក';

      // Prevent adding the exact same book (Title) in the same Grade
      $stmtCheck = db()->prepare('SELECT id FROM books WHERE grade = ? AND title = ?');
      $stmtCheck->bind_param('ss', $grade, $title);
      $stmtCheck->execute();
      if ($stmtCheck->get_result()->num_rows > 0) {
        $stmtCheck->close();
        throw new Exception(t('ចំណងជើងសៀវភៅនេះមានរួចហើយនៅក្នុងថ្នាក់នេះ។ (This book already exists in this grade.)'));
      }
      $stmtCheck->close();

      $photoName = null;
      if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $imgInfo = getimagesize($_FILES['photo']['tmp_name']);
        if ($imgInfo && in_array($imgInfo['mime'], ['image/jpeg', 'image/png', 'image/gif', 'image/webp'])) {
          $ext = image_type_to_extension($imgInfo[2], true);
          $photoName = 'book_' . time() . '_' . bin2hex(random_bytes(4)) . $ext;
          $dir = __DIR__ . '/../assets/images/';
          if (!is_dir($dir)) mkdir($dir, 0755, true);
          move_uploaded_file($_FILES['photo']['tmp_name'], $dir . $photoName);
        }
      }

      $stmt = db()->prepare('INSERT INTO books (grade, title, category_id, author, publisher, publish_year, quantity, status, photo) VALUES (?,?,?,?,?,?,?,?,?)');
      $y = $year > 0 ? (string)$year : null;
      $stmt->bind_param('ssisssiss', $grade, $title, $categoryId, $author, $publisher, $y, $qty, $status, $photoName);
      $stmt->execute();
      $stmt->close();

      flash_set('success', t('បានបន្ថែមសៀវភៅដោយជោគជ័យ។'));
    } elseif ($action === 'update') {
      $id = post_int('id');
      $grade = post_string('grade');
      $title = post_string('title');
      $categoryId = post_int('category_id');
      $author = post_string('author');
      $publisher = post_string('publisher');
      $year = post_int('publish_year');
      $qty = max(0, post_int('quantity'));
      $status = $qty > 0 ? 'មានស្តុក' : 'អស់ស្តុក';
      $y = $year > 0 ? (string)$year : null;

      // Prevent updating to a book title that already exists in the same grade
      $stmtCheck = db()->prepare('SELECT id FROM books WHERE grade = ? AND title = ? AND id != ?');
      $stmtCheck->bind_param('ssi', $grade, $title, $id);
      $stmtCheck->execute();
      if ($stmtCheck->get_result()->num_rows > 0) {
        $stmtCheck->close();
        throw new Exception(t('ចំណងជើងសៀវភៅនេះមានរួចហើយនៅក្នុងថ្នាក់នេះ។ (This book already exists in this grade.)'));
      }
      $stmtCheck->close();

      $stmt = db()->prepare('SELECT photo FROM books WHERE id=?');
      $stmt->bind_param('i', $id);
      $stmt->execute();
      $currentPhoto = $stmt->get_result()->fetch_assoc()['photo'] ?? null;
      $stmt->close();

      $photoName = $currentPhoto;
      if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $imgInfo = getimagesize($_FILES['photo']['tmp_name']);
        if ($imgInfo && in_array($imgInfo['mime'], ['image/jpeg', 'image/png', 'image/gif', 'image/webp'])) {
          $ext = image_type_to_extension($imgInfo[2], true);
          $photoName = 'book_' . time() . '_' . bin2hex(random_bytes(4)) . $ext;
          $dir = __DIR__ . '/../assets/images/books/';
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

      $stmt = db()->prepare('UPDATE books SET grade=?, title=?, category_id=?, author=?, publisher=?, publish_year=?, quantity=?, status=?, photo=? WHERE id=?');
      $stmt->bind_param('ssisssissi', $grade, $title, $categoryId, $author, $publisher, $y, $qty, $status, $photoName, $id);
      $stmt->execute();
      $stmt->close();

      flash_set('success', t('បានកែប្រែសៀវភៅដោយជោគជ័យ។'));
    } elseif ($action === 'delete') {
      $id = post_int('id');

      $stmt = db()->prepare('SELECT photo FROM books WHERE id=?');
      $stmt->bind_param('i', $id);
      $stmt->execute();
      $photo = $stmt->get_result()->fetch_assoc()['photo'] ?? null;
      $stmt->close();

      $stmt = db()->prepare('DELETE FROM books WHERE id=?');
      $stmt->bind_param('i', $id);
      $stmt->execute();
      $stmt->close();

      if ($photo) {
        $dir = __DIR__ . '/../assets/images/';
        if (file_exists($dir . $photo)) {
          @unlink($dir . $photo);
        }
      }

      flash_set('success', t('បានលុបសៀវភៅដោយជោគជ័យ។'));
    }
    elseif ($action === 'request_borrow') {
      if ($isAdmin) throw new Exception(t('Admin មិនចាំបាច់ស្នើសុំទេ។ អាចកត់ត្រាការខ្ចីដោយផ្ទាល់ពីទំព័រខ្ចីសៀវភៅ។'));
      $bookId = post_int('book_id');
      $studentName = current_user()['username'] ?? 'Unknown';
      
      // Check if stock is available
      $stmt = db()->prepare('SELECT quantity FROM books WHERE id=?');
      $stmt->bind_param('i', $bookId);
      $stmt->execute();
      $bookInfo = $stmt->get_result()->fetch_assoc();
      $stmt->close();
      
      if (!$bookInfo || (int)$bookInfo['quantity'] <= 0) {
        throw new Exception(t('សៀវភៅនេះអស់ស្តុកហើយ មិនអាចស្នើសុំបានទេ។'));
      }

      // Prevent duplicate pending requests
      $stmt = db()->prepare('SELECT id FROM borrow_books WHERE book_id=? AND student_name=? AND status="រង់ចាំ"');
      $stmt->bind_param('is', $bookId, $studentName);
      $stmt->execute();
      if ($stmt->get_result()->num_rows > 0) {
        $stmt->close();
        throw new Exception(t('អ្នកបានស្នើសុំខ្ចីសៀវភៅនេះរួចហើយ។ សូមរង់ចាំការអនុម័ត។'));
      }
      $stmt->close();

      $status = 'រង់ចាំ';
      $qty = 1;

      $stmt = db()->prepare('INSERT INTO borrow_books (book_id, student_name, qty, status) VALUES (?,?,?,?)');
      $stmt->bind_param('isis', $bookId, $studentName, $qty, $status);
      $stmt->execute();
      $stmt->close();

      flash_set('success', t('សំណើសុំខ្ចីសៀវភៅត្រូវបានបញ្ជូន។ សូមរង់ចាំការអនុម័តពី Admin។'));
    }
  } catch (Exception $e) {
    flash_set('danger', $e->getMessage());
  } catch (Throwable $e) {
    flash_set('danger', t('មានបញ្ហាក្នុងការរក្សាទុកទិន្នន័យ។ សូមពិនិត្យម្តងទៀត។'));
  }

  redirect('/index.php?page=books');
}

$categories = [];
$cres = db()->query('SELECT id, name FROM book_categories ORDER BY name');
while ($r = $cres->fetch_assoc()) {
  $categories[] = $r;
}

$catFilterId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$activeCategoryName = null;
if ($catFilterId > 0) {
  foreach ($categories as $c) {
    if ((int)$c['id'] === $catFilterId) {
      $activeCategoryName = $c['name'];
      break;
    }
  }
}

$books = [];
if ($catFilterId > 0) {
  $sql = "SELECT b.*, c.name AS category_name
          FROM books b
          INNER JOIN book_categories c ON c.id=b.category_id
          WHERE b.category_id = $catFilterId
          ORDER BY b.id DESC";
} else {
  $sql = "SELECT b.*, c.name AS category_name
          FROM books b
          INNER JOIN book_categories c ON c.id=b.category_id
          ORDER BY b.id DESC";
}
$res = db()->query($sql);
while ($r = $res->fetch_assoc()) {
  $books[] = $r;
}

$baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
?>

<style>
  .book-card-glass {
    position: relative;
    height: 420px;
    border-radius: 30px;
    overflow: hidden;
    background: #fff;
    border: 8px solid rgba(255, 255, 255, 0.3);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s ease;
  }

  .book-card-glass:hover {
    transform: translateY(-10px);
  }

  .card-image-top {
    width: 100%;
    height: 100%;
    object-fit: cover;
    position: absolute;
    top: 0;
    left: 0;
    z-index: 1;
  }

  .glass-content {
    position: absolute;
    bottom: 0;
    left: 0;
    width: 100%;
    padding: 20px;
    z-index: 2;
    background: rgba(255, 255, 255, 0.4);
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
    color: #444;
    margin-bottom: 15px;
    line-height: 1.4;
  }

  .glass-stats {
    display: flex;
    align-items: center;
    gap: 15px;
    font-size: 0.85rem;
    color: #333;
  }

  .btn-glass-action {
    position: absolute;
    bottom: 20px;
    right: 20px;
    background: #ffffff;
    color: #000;
    border: none;
    border-radius: 25px;
    padding: 8px 20px;
    font-weight: bold;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    display: flex;
    align-items: center;
    gap: 8px;
    z-index: 3;
    transition: 0.2s;
  }

  .btn-glass-action:hover {
    background: #f8f9fa;
    transform: scale(1.05);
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
    -webkit-backdrop-filter: blur(5px);
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
    transition: all 0.2s ease-in-out;
    cursor: pointer;
  }

  @media (max-width: 768px) {
    .book-card-glass {
      height: 420px;
      margin-bottom: 20px;
    }

    .glass-title {
      font-size: 1.1rem;
    }

    .glass-content {
      padding: 15px;
    }
  }

  /* ផ្ទាំង Animation នៅពេលគ្មានសៀវភៅ (Empty State) */
  .empty-state-container {
    text-align: center;
    padding: 80px 20px;
    background: rgba(255, 255, 255, 0.4);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border-radius: 24px;
    border: 2px dashed rgba(0, 0, 0, 0.1);
    margin-top: 20px;
    animation: fadeInBounce 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55);
  }
  .empty-state-icon {
    font-size: 90px;
    color: #9ca3af;
    margin-bottom: 25px;
    animation: floatUpDown 3s ease-in-out infinite;
  }
  .empty-state-text {
    font-size: 1.6rem;
    font-weight: 800;
    color: #374151;
    margin-bottom: 10px;
  }
  .empty-state-subtext {
    font-size: 1.05rem;
    color: #6b7280;
  }
  @keyframes floatUpDown {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-15px) scale(1.05); color: #6b7280; }
  }
  @keyframes fadeInBounce {
    0% { opacity: 0; transform: translateY(30px) scale(0.9); }
    100% { opacity: 1; transform: translateY(0) scale(1); }
  }
</style>

<?php if ($activeCategoryName): ?>
<div class="mb-3">
  <div class="alert alert-info d-inline-block py-2 px-3 mb-0 shadow-sm border-0">
    <i class="fas fa-filter"></i> កំពុងបង្ហាញសៀវភៅក្នុងប្រភេទ៖ <strong><?= e($activeCategoryName) ?></strong>
    <a href="<?= $baseUrl ?>/index.php?page=books" class="ml-2 text-danger" title="លុបតម្រងបញ្ចេញទាំងអស់"><i class="fas fa-times-circle"></i></a>
  </div>
</div>
<?php endif; ?>

<?php if (count($books) === 0): ?>
<div class="empty-state-container shadow-sm">
  <i class="fas fa-folder-open empty-state-icon"></i>
  <div class="empty-state-text"><?= e(t('មិនទាន់មានសៀវភៅនៅទីនេះទេ!')) ?></div>
  <?php if ($catFilterId > 0): ?>
    <div class="empty-state-subtext"><?= e(t('មិនមានសៀវភៅនៅក្នុងប្រភេទនេះនៅឡើយទេ។ សូមរង់ចាំការបន្ថែមសៀវភៅថ្មីៗ ឬជ្រើសរើសប្រភេទផ្សេងទៀត។')) ?></div>
  <?php else: ?>
    <div class="empty-state-subtext"><?= e(t('បណ្ណាល័យមិនទាន់មានសៀវភៅនៅឡើយទេ។ សូមរង់ចាំការបន្ថែមសៀវភៅថ្មីៗ។')) ?></div>
  <?php endif; ?>
  <?php if ($isAdmin): ?>
  <button class="btn btn-primary mt-4 shadow-sm btn-lg" data-toggle="modal" data-target="#modalAdd" onclick="setTimeout(function(){ $('#modalAdd select[name=\'category_id\']').val('<?= $catFilterId > 0 ? $catFilterId : '' ?>'); }, 200);">
    <i class="fas fa-plus-circle mr-1"></i> <?= e(t('បន្ថែមសៀវភៅឥឡូវនេះ')) ?>
  </button>
  <?php else: ?>
  <a href="<?= $baseUrl ?>/index.php?page=categories" class="btn btn-primary mt-4 shadow-sm btn-lg">
    <i class="fas fa-arrow-left mr-1"></i> <?= e(t('ត្រឡប់ទៅទំព័រប្រភេទសៀវភៅ')) ?>
  </a>
  <?php endif; ?>
</div>
<?php else: ?>

<div class="mb-3 d-flex justify-content-between align-items-center">
  <div class="input-group" style="width: 300px;">
    <input type="text" id="customSearch" class="form-control" placeholder="<?= e(t('ស្វែងរកសៀវភៅ...')) ?>">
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
      <i class="fas fa-plus mr-md-1"></i> <span class="d-none d-md-inline"><?= e(t('បន្ថែមសៀវភៅ')) ?></span>
    </button>
    <?php endif; ?>
  </div>
</div>

<div id="listView" class="card card-outline card-primary">
  <div class="card-body">
    <div class="table-responsive">
      <table id="booksTable" class="table table-bordered table-striped">
        <thead>
          <tr>
            <th style="width: 50px; text-align: center;"><?= e(t('រូបភាព')) ?></th>
            <th><?= e(t('ថ្នាក់ (Grade)')) ?></th>
            <th><?= e(t('ចំណងជើង')) ?></th>
            <th><?= e(t('ប្រភេទ')) ?></th>
            <th><?= e(t('បរិមាណ')) ?></th>
            <th><?= e(t('ស្ថានភាព')) ?></th>
            <th style="width:140px;"><?= e(t('សកម្មភាព')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($books as $b): ?>
            <tr>
              <td class="text-center align-middle">
                <?php if (!empty($b['photo'])): ?>
                  <img src="<?= $baseUrl ?>/assets/images/<?= e($b['photo']) ?>" alt="Cover" style="width: 45px; height: 60px; object-fit: cover; border-radius: 3px; border: 1px solid #ccc;">
                <?php else: ?>
                  <div style="width: 45px; height: 60px; background-color: #f8f9fa; display: inline-flex; align-items: center; justify-content: center; border-radius: 3px; border: 1px solid #ccc;">
                    <i class="fas fa-book text-muted"></i>
                  </div>
                <?php endif; ?>
              </td>
              <td class="align-middle"><?= e((string)$b['grade']) ?></td>
              <td class="align-middle"><?= e((string)$b['title']) ?></td>
              <td class="align-middle"><?= e((string)$b['category_name']) ?></td>
              <td class="align-middle"><?= e((string)$b['quantity']) ?></td>
              <td class="align-middle">
                <span class="badge badge-<?= ($b['status'] === 'មានស្តុក' ? 'success' : 'danger') ?>">
                  <?= e($b['status']) ?>
                </span>
              </td>
              <td class="align-middle">
                <?php if ($isAdmin): ?>
                <button class="btn btn-warning btn-sm" data-toggle="modal" data-target="#modalEdit" data-id="<?= e((string)$b['id']) ?>" data-grade="<?= e((string)$b['grade']) ?>" data-title="<?= e((string)$b['title']) ?>" data-category_id="<?= e((string)$b['category_id']) ?>" data-author="<?= e((string)($b['author'] ?? '')) ?>" data-publisher="<?= e((string)($b['publisher'] ?? '')) ?>" data-publish_year="<?= e((string)($b['publish_year'] ?? '')) ?>" data-quantity="<?= e((string)$b['quantity']) ?>" data-photo="<?= e((string)($b['photo'] ?? '')) ?>">
                  <i class="fas fa-edit"></i>
                </button>
                <form method="post" class="d-inline js-confirm-delete">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= e((string)$b['id']) ?>">
                  <button type="submit" class="btn btn-danger btn-sm">
                    <i class="fas fa-trash"></i>
                  </button>
                </form>
                <?php else: ?>
                <button class="btn btn-info btn-sm" data-toggle="modal" data-target="#modalRequest" data-id="<?= e((string)$b['id']) ?>" data-title="<?= e((string)$b['title']) ?>" data-grade="<?= e((string)$b['grade']) ?>" <?= (int)$b['quantity'] <= 0 ? 'disabled title="' . e(t('អស់ស្តុក')) . '"' : '' ?>>
                  <i class="fas fa-hand-holding"></i> <?= e(t('ស្នើសុំខ្ចី')) ?>
                </button>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div id="gridView" class="row d-none">
  <?php foreach ($books as $b): ?>
    <div class="col-lg-3 col-md-4 col-sm-6 mb-5">
      <div class="book-card-glass">
        <?php if (!empty($b['photo'])): ?>
          <img src="<?= $baseUrl ?>/assets/images/<?= e($b['photo']) ?>" class="card-image-top" alt="Cover">
        <?php else: ?>
          <div class="card-image-top d-flex align-items-center justify-content-center bg-secondary">
            <i class="fas fa-book fa-4x text-white"></i>
          </div>
        <?php endif; ?>

        <?php if ($isAdmin): ?>
        <form method="post" class="card-delete-form js-confirm-delete">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= e((string)$b['id']) ?>">
          <button type="submit" class="btn-card-delete" title="<?= e(t('លុបសៀវភៅនេះ')) ?>">
            <i class="fas fa-trash-alt"></i>
          </button>
        </form>
        <?php endif; ?>

        <div class="glass-content">
          <div class="glass-title text-truncate">
            <?= e((string)$b['title']) ?>
            <i class="fas fa-check-circle text-primary small ml-1"></i>
          </div>
          <div class="glass-subtitle">
            <?= e(t('សៀវភៅសិក្សាគោល')) ?> <?= e((string)$b['category_name']) ?><br>
            <?= e(t('បោះពុម្ពឆ្នាំ')) ?> <?= e((string)($b['publish_year'] ?? 'N/A')) ?>
          </div>

          <div class="glass-stats">
            <span><i class="fas fa-layer-group mr-1"></i> <?= e((string)$b['quantity']) ?></span>
            <span><i class="fas fa-graduation-cap mr-1"></i> Grade <?= e((string)$b['grade']) ?></span>
          </div>
        </div>

        <?php if ($isAdmin): ?>
        <button class="btn-glass-action" data-toggle="modal" data-target="#modalEdit"
          data-id="<?= e((string)$b['id']) ?>"
          data-grade="<?= e((string)$b['grade']) ?>"
          data-title="<?= e((string)$b['title']) ?>"
          data-category_id="<?= e((string)$b['category_id']) ?>"
          data-author="<?= e((string)($b['author'] ?? '')) ?>"
          data-publisher="<?= e((string)($b['publisher'] ?? '')) ?>"
          data-publish_year="<?= e((string)($b['publish_year'] ?? '')) ?>"
          data-quantity="<?= e((string)$b['quantity']) ?>"
          data-photo="<?= e((string)($b['photo'] ?? '')) ?>">
          <i class="fas fa-edit"></i> <?= e(t('កែប្រែ')) ?>
        </button>
        <?php else: ?>
        <button class="btn-glass-action text-info" data-toggle="modal" data-target="#modalRequest"
          data-id="<?= e((string)$b['id']) ?>"
          data-title="<?= e((string)$b['title']) ?>"
          data-grade="<?= e((string)$b['grade']) ?>"
          <?= (int)$b['quantity'] <= 0 ? 'disabled' : '' ?>>
          <i class="fas fa-hand-holding"></i> <?= e(t('ស្នើសុំខ្ចី')) ?>
        </button>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($isAdmin): ?>
<div class="modal fade" id="modalAdd" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <form method="post" enctype="multipart/form-data" class="js-loading">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="add">
        <div class="modal-header">
          <h5 class="modal-title"><?= e(t('បន្ថែមសៀវភៅ')) ?></h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <div class="form-group text-center">
            <label class="d-block text-center"><?= e(t('រូបភាពសៀវភៅ')) ?></label>
            <div class="mb-2">
              <label for="addPhotoInput" style="cursor: pointer;" title="<?= e(t('ចុចដើម្បីជ្រើសរើសរូបថត')) ?>">
                <img id="add_preview" src="<?= $baseUrl ?>/img/emtybook.png"
                  class="img-thumbnail" style="height: 180px; width: 135px; object-fit: cover;" alt="Book Cover">
              </label>
            </div>
            <input type="file" id="addPhotoInput" class="d-none" name="photo" accept="image/*"
              onchange="document.getElementById('add_preview').src = window.URL.createObjectURL(this.files[0])">
          </div>
          <hr>

          <div class="form-row">
            <div class="form-group col-md-4">
              <label><?= e(t('ថ្នាក់ (Grade)')) ?></label>
              <input type="text" class="form-control" name="grade" placeholder="<?= e(t('ឧ. ទី១២')) ?>" required>
            </div>
            <div class="form-group col-md-8">
              <label><?= e(t('ចំណងជើង')) ?></label>
              <input type="text" class="form-control" name="title" required>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group col-md-6">
              <label><?= e(t('ប្រភេទ')) ?></label>
              <select class="form-control" name="category_id" required>
                <option value="">-- <?= e(t('ជ្រើសរើស')) ?> --</option>
                <?php foreach ($categories as $c): ?>
                  <option value="<?= e((string)$c['id']) ?>"><?= e((string)$c['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group col-md-3">
              <label><?= e(t('ឆ្នាំ')) ?></label>
              <input type="number" class="form-control" name="publish_year" min="1900" max="<?= date('Y') ?>">
            </div>
            <div class="form-group col-md-3">
              <label><?= e(t('បរិមាណ')) ?></label>
              <input type="number" class="form-control" name="quantity" min="0" value="1" required>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group col-md-6">
              <label><?= e(t('អ្នកនិពន្ធ')) ?></label>
              <input type="text" class="form-control" name="author">
            </div>
            <div class="form-group col-md-6">
              <label><?= e(t('ស្ថាប័នបោះពុម្ព')) ?></label>
              <input type="text" class="form-control" name="publisher">
            </div>
          </div>
          <small class="text-muted"><?= e(t('ស្ថានភាពនឹងកំណត់ដោយស្វ័យប្រវត្តិតាមបរិមាណ។')) ?></small>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal"><?= e(t('បោះបង់')) ?></button>
          <button type="submit" class="btn btn-primary"><?= e(t('រក្សាទុក')) ?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="modalEdit" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <form method="post" enctype="multipart/form-data" class="js-loading">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" id="edit_id">
        <div class="modal-header">
          <h5 class="modal-title"><?= e(t('កែប្រែសៀវភៅ')) ?></h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <div class="form-group text-center">
            <label class="d-block text-center"><?= e(t('ប្តូររូបភាពសៀវភៅ')) ?></label>
            <div class="mb-2">
              <label for="editPhotoInput" style="cursor: pointer;" title="<?= e(t('ចុចដើម្បីប្តូររូបថត')) ?>">
                <img id="edit_preview" src="<?= $baseUrl ?>/img/emtybook.png"
                  class="img-thumbnail" style="height: 180px; width: 135px; object-fit: cover;" alt="Book Cover">
              </label>
            </div>
            <input type="file" id="editPhotoInput" class="d-none" name="photo" accept="image/*"
              onchange="document.getElementById('edit_preview').src = window.URL.createObjectURL(this.files[0])">
          </div>
          <hr>

          <div class="form-row">
            <div class="form-group col-md-4">
              <label><?= e(t('ថ្នាក់ (Grade)')) ?></label>
              <input type="text" class="form-control" name="grade" id="edit_grade" required>
            </div>
            <div class="form-group col-md-8">
              <label><?= e(t('ចំណងជើង')) ?></label>
              <input type="text" class="form-control" name="title" id="edit_title" required>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group col-md-6">
              <label><?= e(t('ប្រភេទ')) ?></label>
              <select class="form-control" name="category_id" id="edit_category_id" required>
                <option value="">-- <?= e(t('ជ្រើសរើស')) ?> --</option>
                <?php foreach ($categories as $c): ?>
                  <option value="<?= e((string)$c['id']) ?>"><?= e((string)$c['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group col-md-3">
              <label><?= e(t('ឆ្នាំ')) ?></label>
              <input type="number" class="form-control" name="publish_year" id="edit_publish_year" min="1900" max="<?= date('Y') ?>">
            </div>
            <div class="form-group col-md-3">
              <label><?= e(t('បរិមាណ')) ?></label>
              <input type="number" class="form-control" name="quantity" id="edit_quantity" min="0" required>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group col-md-6">
              <label><?= e(t('អ្នកនិពន្ធ')) ?></label>
              <input type="text" class="form-control" name="author" id="edit_author">
            </div>
            <div class="form-group col-md-6">
              <label><?= e(t('ស្ថាប័នបោះពុម្ព')) ?></label>
              <input type="text" class="form-control" name="publisher" id="edit_publisher">
            </div>
          </div>
          <small class="text-muted"><?= e(t('ស្ថានភាពនឹងកំណត់ដោយស្វ័យប្រវត្តិតាមបរិមាណ។')) ?></small>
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

<?php if (!$isAdmin): ?>
<div class="modal fade" id="modalRequest" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form method="post" class="js-loading">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="request_borrow">
        <input type="hidden" name="book_id" id="req_book_id">
        <div class="modal-header">
          <h5 class="modal-title"><?= e(t('សំណើសុំខ្ចីសៀវភៅ')) ?></h5>
          <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label><?= e(t('ចំណងជើងសៀវភៅ')) ?></label>
            <input type="text" class="form-control" id="req_title" readonly>
          </div>
          <div class="form-group">
            <label><?= e(t('ថ្នាក់ (Grade)')) ?></label>
            <input type="text" class="form-control" id="req_grade" readonly>
          </div>
          <div class="form-group">
            <label><?= e(t('ឈ្មោះអ្នកខ្ចី')) ?></label>
            <input type="text" class="form-control" value="<?= e(current_user()['username'] ?? '') ?>" readonly>
          </div>
          <div class="form-group">
            <label><?= e(t('ចំនួន')) ?></label>
            <input type="number" class="form-control" value="1" readonly>
          </div>
          <div class="alert alert-info small mt-3 mb-0">
            <i class="fas fa-info-circle"></i> <?= e(t('សំណើនេះនឹងបញ្ជូនទៅកាន់ Admin។ ក្រោយការអនុម័ត អ្នកនឹងត្រូវមកយកសៀវភៅតាមកាលបរិច្ឆេទដែលបានកំណត់។')) ?>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal"><?= e(t('បោះបង់ (Cancel)')) ?></button>
          <button type="submit" class="btn btn-info"><?= e(t('បញ្ជូនសំណើ (Submit)')) ?></button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
  window.addEventListener('load', function() {
    if (!window.jQuery) return;
    $('#modalEdit').on('show.bs.modal', function(event) {
      var button = $(event.relatedTarget);
      $('#edit_id').val(button.data('id'));
      $('#edit_grade').val(button.data('grade'));
      $('#edit_title').val(button.data('title'));
      $('#edit_category_id').val(button.data('category_id'));
      $('#edit_author').val(button.data('author'));
      $('#edit_publisher').val(button.data('publisher'));
      $('#edit_publish_year').val(button.data('publish_year'));
      $('#edit_quantity').val(button.data('quantity'));

      var photo = button.data('photo');
      var baseUrl = '<?= $baseUrl ?>';
      var imgSrc = photo ? baseUrl + '/assets/images/' + photo : baseUrl + '/img/emtyuser.png';
      $('#edit_preview').attr('src', imgSrc);
    });
    
    $('#modalRequest').on('show.bs.modal', function(event) {
      var button = $(event.relatedTarget);
      $('#req_book_id').val(button.data('id'));
      $('#req_title').val(button.data('title'));
      $('#req_grade').val(button.data('grade'));
    });

  if ($('#booksTable').length > 0) {
    const btn = $('#viewToggle');
    const list = $('#listView');
    const grid = $('#gridView');

    // Load saved preference or default to 'list'
    let currentMode = localStorage.getItem('booksViewMode') || 'list';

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
      localStorage.setItem('booksViewMode', mode);
    }

    // Apply the initial view mode
    setViewMode(currentMode);

    // Initialize DataTables for the books list
    var booksTable = $('#booksTable').DataTable({
      responsive: true,
      autoWidth: false,
      pageLength: 10,
      // Make only Grade (1) and Title (2) searchable
      columnDefs: [{
        "searchable": false,
        "targets": [0, 3, 4, 5, 6]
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
    $('#booksTable_filter').hide();

    // Universal Search for both Grid and List
    $('#customSearch').on('keyup', function() {
      var value = $(this).val().toLowerCase();

      // Filter Grid View Cards by Grade and Title
      $('#gridView > div').each(function() {
        var card = $(this);
        var title = card.find('.glass-title').text().toLowerCase();
        var grade = card.find('.fa-graduation-cap').parent().text().toLowerCase();
        var searchableText = title + ' ' + grade;
        $(this).toggle(searchableText.indexOf(value) > -1);
      });

      // Filter List View (DataTable)
      booksTable.search(value).draw();
    });

    btn.on('click', function() {
      currentMode = $(this).attr('data-mode') === 'list' ? 'grid' : 'list';
      setViewMode(currentMode);
    });
  }
  });
</script>