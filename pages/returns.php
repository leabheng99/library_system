<?php
declare(strict_types=1);

$pageTitle = t('សងសៀវភៅ');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        flash_set('danger', t('សំណើមិនត្រឹមត្រូវ (CSRF)។'));
        redirect('/index.php?page=returns');
    }

    $action = post_string('action');

    try {
        $conn = db();
        if ($action === 'add') {
            $borrowId = post_int('borrow_id');
            $returnDate = post_string('return_date');
            $conn->begin_transaction();

            // Lock borrow row
            $stmt = $conn->prepare('SELECT id, book_id, qty, status FROM borrow_books WHERE id=? FOR UPDATE');
            $stmt->bind_param('i', $borrowId);
            $stmt->execute();
            $borrow = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$borrow || ($borrow['status'] ?? '') !== 'ខ្ចី') {
                throw new RuntimeException('Borrow record invalid');
            }

            $bookId = (int)$borrow['book_id'];
            $qty = (int)$borrow['qty'];

            // Lock book
            $stmt = $conn->prepare('SELECT quantity FROM books WHERE id=? FOR UPDATE');
            $stmt->bind_param('i', $bookId);
            $stmt->execute();
            $book = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$book) {
                throw new RuntimeException('Book missing');
            }

            // Insert return record
            $stmt = $conn->prepare('INSERT INTO return_books (borrow_id, return_date) VALUES (?,?)');
            $stmt->bind_param('is', $borrowId, $returnDate);
            $stmt->execute();
            $stmt->close();

            // Update borrow status
            $newStatus = 'បានសង';
            $stmt = $conn->prepare('UPDATE borrow_books SET status=? WHERE id=?');
            $stmt->bind_param('si', $newStatus, $borrowId);
            $stmt->execute();
            $stmt->close();

            // Update book quantity
            $newQty = (int)$book['quantity'] + $qty;
            $bookStatus = $newQty > 0 ? 'មានស្តុក' : 'អស់ស្តុក';
            $stmt = $conn->prepare('UPDATE books SET quantity=?, status=? WHERE id=?');
            $stmt->bind_param('isi', $newQty, $bookStatus, $bookId);
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            flash_set('success', t('បានកត់ត្រាការសងសៀវភៅដោយជោគជ័យ។'));
        } elseif ($action === 'update') {
            $returnId = post_int('return_id');
            $returnDate = post_string('return_date');
            $stmt = $conn->prepare('UPDATE return_books SET return_date=? WHERE id=?');
            $stmt->bind_param('si', $returnDate, $returnId);
            $stmt->execute();
            $stmt->close();
            flash_set('success', t('បានកែប្រែកំណត់ត្រាសងសៀវភៅដោយជោគជ័យ។'));
        } elseif ($action === 'delete') {
            $returnId = post_int('return_id');
            $conn->begin_transaction();

            $stmt = $conn->prepare('SELECT id, borrow_id FROM return_books WHERE id=? FOR UPDATE');
            $stmt->bind_param('i', $returnId);
            $stmt->execute();
            $ret = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$ret) {
                throw new RuntimeException('Return not found');
            }
            $borrowId = (int)$ret['borrow_id'];

            $stmt = $conn->prepare('SELECT id, book_id, qty FROM borrow_books WHERE id=? FOR UPDATE');
            $stmt->bind_param('i', $borrowId);
            $stmt->execute();
            $borrow = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$borrow) {
                throw new RuntimeException('Borrow missing');
            }
            $bookId = (int)$borrow['book_id'];
            $qty = (int)$borrow['qty'];

            $stmt = $conn->prepare('SELECT quantity FROM books WHERE id=? FOR UPDATE');
            $stmt->bind_param('i', $bookId);
            $stmt->execute();
            $book = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$book) {
                throw new RuntimeException('Book missing');
            }

            $currentQty = (int)$book['quantity'];
            if ($currentQty < $qty) {
                throw new RuntimeException('Insufficient stock to undo return');
            }

            $newQty = $currentQty - $qty;
            $bookStatus = $newQty > 0 ? 'មានស្តុក' : 'អស់ស្តុក';
            $stmt = $conn->prepare('UPDATE books SET quantity=?, status=? WHERE id=?');
            $stmt->bind_param('isi', $newQty, $bookStatus, $bookId);
            $stmt->execute();
            $stmt->close();

            $borrowStatus = 'ខ្ចី';
            $stmt = $conn->prepare('UPDATE borrow_books SET status=? WHERE id=?');
            $stmt->bind_param('si', $borrowStatus, $borrowId);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare('DELETE FROM return_books WHERE id=?');
            $stmt->bind_param('i', $returnId);
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            flash_set('success', t('បានលុបកំណត់ត្រាសងសៀវភៅដោយជោគជ័យ។'));
        }
    } catch (Throwable $e) {
        try { db()->rollback(); } catch (Throwable $ignored) {}
        flash_set('danger', t('មិនអាចរក្សាទុកទិន្នន័យសងសៀវភៅបានទេ។ សូមព្យាយាមម្តងទៀត។'));
    }

    redirect('/index.php?page=returns');
}

// Borrow dropdown (only borrowed)
$borrowOptions = [];
$sql = "SELECT bb.id, bb.student_name, bb.borrow_date, bb.due_date, bb.qty, b.grade, b.title
        FROM borrow_books bb
        INNER JOIN books b ON b.id=bb.book_id
        WHERE bb.status='ខ្ចី'
        ORDER BY bb.id DESC";
$res = db()->query($sql);
while ($r = $res->fetch_assoc()) $borrowOptions[] = $r;

// Return list
$returns = [];
$sql = "SELECT rb.id AS return_id, rb.return_date, bb.id AS borrow_id, bb.student_name, bb.borrow_date, bb.due_date, bb.qty,
               b.grade, b.title
        FROM return_books rb
        INNER JOIN borrow_books bb ON bb.id=rb.borrow_id
        INNER JOIN books b ON b.id=bb.book_id
        ORDER BY rb.id DESC";
$res = db()->query($sql);
while ($r = $res->fetch_assoc()) $returns[] = $r;
?>

<div class="row">
  <div class="col-lg-4">
    <div class="card card-outline card-success">
      <div class="card-header">
        <h3 class="card-title"><?= e(t('បែបបទសងសៀវភៅ')) ?></h3>
      </div>
      <div class="card-body">
        <form method="post" class="js-loading">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="add">

          <div class="form-group">
            <label><?= e(t('ជ្រើសរើសកំណត់ត្រាខ្ចី')) ?></label>
            <select class="form-control" name="borrow_id" required>
              <option value="">-- <?= e(t('ជ្រើសរើស')) ?> --</option>
              <?php foreach ($borrowOptions as $bb): ?>
                <option value="<?= e((string)$bb['id']) ?>">
                  #<?= e((string)$bb['id']) ?> | <?= e((string)$bb['student_name']) ?> | <?= e((string)$bb['grade']) ?> - <?= e((string)$bb['title']) ?> | <?= e(t('ចំនួន')) ?>: <?= e((string)$bb['qty']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <?php if (count($borrowOptions) === 0): ?>
              <small class="text-muted"><?= e(t('បច្ចុប្បន្នមិនមានកំណត់ត្រាខ្ចីដែលត្រូវសងទេ។')) ?></small>
            <?php endif; ?>
          </div>

          <div class="form-group">
            <label><?= e(t('ថ្ងៃសង')) ?></label>
            <input type="date" class="form-control" name="return_date" value="<?= e(date('Y-m-d')) ?>" required>
          </div>

          <button type="submit" class="btn btn-success btn-block" <?= (count($borrowOptions) === 0) ? 'disabled' : '' ?>>
            <i class="fas fa-save mr-1"></i> <?= e(t('រក្សាទុក')) ?>
          </button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card card-outline card-primary">
      <div class="card-header">
        <h3 class="card-title"><?= e(t('បញ្ជីកំណត់ត្រាសងសៀវភៅ')) ?></h3>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-bordered table-striped datatable">
            <thead>
              <tr>
                <th><?= e(t('ID សង')) ?></th>
                <th><?= e(t('ID ខ្ចី')) ?></th>
                <th><?= e(t('សៀវភៅ')) ?></th>
                <th><?= e(t('សិស្ស')) ?></th>
                <th><?= e(t('ថ្ងៃខ្ចី')) ?></th>
                <th><?= e(t('ថ្ងៃត្រូវសង')) ?></th>
                <th><?= e(t('ថ្ងៃសង')) ?></th>
                <th><?= e(t('ចំនួន')) ?></th>
                <th style="width:140px;"><?= e(t('សកម្មភាព')) ?></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($returns as $r): ?>
                <tr>
                  <td><?= e((string)$r['return_id']) ?></td>
                  <td><?= e((string)$r['borrow_id']) ?></td>
                  <td><?= e((string)$r['grade']) ?> - <?= e((string)$r['title']) ?></td>
                  <td><?= e((string)$r['student_name']) ?></td>
                  <td><?= e((string)$r['borrow_date']) ?></td>
                  <td><?= e((string)$r['due_date']) ?></td>
                  <td><?= e((string)$r['return_date']) ?></td>
                  <td><?= e((string)$r['qty']) ?></td>
                  <td>
                    <button
                      class="btn btn-warning btn-sm"
                      data-toggle="modal"
                      data-target="#modalEditReturn"
                      data-return_id="<?= e((string)$r['return_id']) ?>"
                      data-return_date="<?= e((string)$r['return_date']) ?>"
                    >
                      <i class="fas fa-edit"></i>
                    </button>
                    <form method="post" class="d-inline js-confirm-delete">
                      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="return_id" value="<?= e((string)$r['return_id']) ?>">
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
  </div>
</div>

<!-- Edit Return Modal -->
<div class="modal fade" id="modalEditReturn" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form method="post" class="js-loading">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="return_id" id="edit_return_id">
        <div class="modal-header">
          <h5 class="modal-title"><?= e(t('កែប្រែកំណត់ត្រាសងសៀវភៅ')) ?></h5>
          <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label><?= e(t('ថ្ងៃសង')) ?></label>
            <input type="date" class="form-control" name="return_date" id="edit_return_date" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal"><?= e(t('បោះបង់')) ?></button>
          <button type="submit" class="btn btn-warning"><?= e(t('រក្សាទុក')) ?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  window.addEventListener('load', function () {
    if (!window.jQuery) return;
    $('#modalEditReturn').on('show.bs.modal', function (event) {
      var button = $(event.relatedTarget);
      $('#edit_return_id').val(button.data('return_id'));
      $('#edit_return_date').val(button.data('return_date'));
    });
  });
</script>
