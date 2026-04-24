<?php
declare(strict_types=1);

$pageTitle = t('ខ្ចីសៀវភៅ');
$isAdmin = ((current_user()['role'] ?? '') === 'Admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        flash_set('danger', t('សំណើមិនត្រឹមត្រូវ (CSRF)។'));
        redirect('/index.php?page=borrow');
    }

    if (!$isAdmin) {
        flash_set('danger', t('អ្នកមិនមានសិទ្ធិអនុវត្តសកម្មភាពនេះទេ។'));
        redirect('/index.php?page=borrow');
    }

    $action = post_string('action');

    try {
        $conn = db();

        if ($action === 'add') {
            $bookId = post_int('book_id');
            $studentName = post_string('student_name');
            $borrowDate = post_string('borrow_date');
            $dueDate = post_string('due_date');
            $qty = max(1, post_int('qty'));

            $conn->begin_transaction();

            $stmt = $conn->prepare('SELECT quantity FROM books WHERE id=? FOR UPDATE');
            $stmt->bind_param('i', $bookId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$row) {
                throw new RuntimeException('Book not found');
            }
            $available = (int)$row['quantity'];
            if ($available < $qty) {
                throw new RuntimeException('Not enough quantity');
            }

            $stmt = $conn->prepare('INSERT INTO borrow_books (book_id, student_name, borrow_date, due_date, qty, status) VALUES (?,?,?,?,?,?)');
            $status = 'ខ្ចី';
            $stmt->bind_param('isssis', $bookId, $studentName, $borrowDate, $dueDate, $qty, $status);
            $stmt->execute();
            $stmt->close();

            $newQty = $available - $qty;
            $bookStatus = $newQty > 0 ? 'មានស្តុក' : 'អស់ស្តុក';
            $stmt = $conn->prepare('UPDATE books SET quantity=?, status=? WHERE id=?');
            $stmt->bind_param('isi', $newQty, $bookStatus, $bookId);
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            flash_set('success', t('បានកត់ត្រាការខ្ចីសៀវភៅដោយជោគជ័យ។'));
        } elseif ($action === 'update') {
            $id = post_int('id');
            $bookId = post_int('book_id');
            $studentName = post_string('student_name');
            $borrowDate = post_string('borrow_date');
            $dueDate = post_string('due_date');
            $qty = max(1, post_int('qty'));

            $conn->begin_transaction();

            $stmt = $conn->prepare('SELECT id, book_id, qty, status FROM borrow_books WHERE id=? FOR UPDATE');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $oldBorrow = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$oldBorrow) {
                throw new RuntimeException('Borrow not found');
            }

            $oldBookId = (int)$oldBorrow['book_id'];
            $oldQty = (int)$oldBorrow['qty'];
            $status = (string)($oldBorrow['status'] ?? '');
            if ($status !== 'ខ្ចី') {
                throw new RuntimeException('Cannot edit returned borrow');
            }

            $stmt = $conn->prepare('SELECT quantity FROM books WHERE id=? FOR UPDATE');
            $stmt->bind_param('i', $oldBookId);
            $stmt->execute();
            $oldBook = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$oldBook) {
                throw new RuntimeException('Old book not found');
            }
            $oldBookQty = (int)$oldBook['quantity'];

            if ($bookId === $oldBookId) {
                $effective = $oldBookQty + $oldQty;
                if ($effective < $qty) {
                    throw new RuntimeException('Not enough quantity');
                }
                $finalQty = $effective - $qty;
                $bookStatus = $finalQty > 0 ? 'មានស្តុក' : 'អស់ស្តុក';
                $stmt = $conn->prepare('UPDATE books SET quantity=?, status=? WHERE id=?');
                $stmt->bind_param('isi', $finalQty, $bookStatus, $oldBookId);
                $stmt->execute();
                $stmt->close();
            } else {
                $stmt = $conn->prepare('SELECT quantity FROM books WHERE id=? FOR UPDATE');
                $stmt->bind_param('i', $bookId);
                $stmt->execute();
                $newBook = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if (!$newBook) {
                    throw new RuntimeException('New book not found');
                }
                $newBookQty = (int)$newBook['quantity'];
                if ($newBookQty < $qty) {
                    throw new RuntimeException('Not enough quantity');
                }

                $restoredOldQty = $oldBookQty + $oldQty;
                $oldBookStatus = $restoredOldQty > 0 ? 'មានស្តុក' : 'អស់ស្តុក';
                $stmt = $conn->prepare('UPDATE books SET quantity=?, status=? WHERE id=?');
                $stmt->bind_param('isi', $restoredOldQty, $oldBookStatus, $oldBookId);
                $stmt->execute();
                $stmt->close();

                $finalNewQty = $newBookQty - $qty;
                $newBookStatus = $finalNewQty > 0 ? 'មានស្តុក' : 'អស់ស្តុក';
                $stmt = $conn->prepare('UPDATE books SET quantity=?, status=? WHERE id=?');
                $stmt->bind_param('isi', $finalNewQty, $newBookStatus, $bookId);
                $stmt->execute();
                $stmt->close();
            }

            $stmt = $conn->prepare('UPDATE borrow_books SET book_id=?, student_name=?, borrow_date=?, due_date=?, qty=? WHERE id=?');
            $stmt->bind_param('isssii', $bookId, $studentName, $borrowDate, $dueDate, $qty, $id);
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            flash_set('success', t('បានកែប្រែកំណត់ត្រាខ្ចីដោយជោគជ័យ។'));
        } elseif ($action === 'delete') {
            $id = post_int('id');
            $conn->begin_transaction();

            $stmt = $conn->prepare('SELECT id, book_id, qty, status FROM borrow_books WHERE id=? FOR UPDATE');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $borrow = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$borrow) {
                throw new RuntimeException('Borrow not found');
            }

            $bookId = (int)$borrow['book_id'];
            $qty = (int)$borrow['qty'];
            $status = (string)($borrow['status'] ?? '');

            if ($status === 'ខ្ចី' || $status === 'បានអនុម័ត') {
                $stmt = $conn->prepare('SELECT quantity FROM books WHERE id=? FOR UPDATE');
                $stmt->bind_param('i', $bookId);
                $stmt->execute();
                $book = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if (!$book) {
                    throw new RuntimeException('Book not found');
                }
                $newQty = (int)$book['quantity'] + $qty;
                $bookStatus = $newQty > 0 ? 'មានស្តុក' : 'អស់ស្តុក';
                $stmt = $conn->prepare('UPDATE books SET quantity=?, status=? WHERE id=?');
                $stmt->bind_param('isi', $newQty, $bookStatus, $bookId);
                $stmt->execute();
                $stmt->close();
            }

            $stmt = $conn->prepare('DELETE FROM return_books WHERE borrow_id=?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare('DELETE FROM borrow_books WHERE id=?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            flash_set('success', t('បានលុបកំណត់ត្រាខ្ចីដោយជោគជ័យ។'));
        }
        elseif ($action === 'approve') {
            $id = post_int('id');
            $pickupDate = post_string('pickup_date');
            $dueDate = post_string('due_date');

            $conn->begin_transaction();
            $stmt = $conn->prepare('SELECT book_id, qty, status FROM borrow_books WHERE id=? FOR UPDATE');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $borrow = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$borrow || ($borrow['status'] ?? '') !== 'រង់ចាំ') {
                throw new RuntimeException(t('សំណើមិនត្រឹមត្រូវ ឬត្រូវបានអនុម័តរួចហើយ។'));
            }

            $bookId = (int)$borrow['book_id'];
            $qty = (int)$borrow['qty'];

            $stmt = $conn->prepare('SELECT quantity FROM books WHERE id=? FOR UPDATE');
            $stmt->bind_param('i', $bookId);
            $stmt->execute();
            $book = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$book || (int)$book['quantity'] < $qty) {
                throw new RuntimeException(t('សៀវភៅនេះអស់ស្តុកហើយ មិនអាចអនុម័តបានទេ។'));
            }

            $newQty = (int)$book['quantity'] - $qty;
            $bookStatus = $newQty > 0 ? 'មានស្តុក' : 'អស់ស្តុក';
            $stmt = $conn->prepare('UPDATE books SET quantity=?, status=? WHERE id=?');
            $stmt->bind_param('isi', $newQty, $bookStatus, $bookId);
            $stmt->execute();
            $stmt->close();

            $newStatus = 'បានអនុម័ត';
            $stmt = $conn->prepare('UPDATE borrow_books SET pickup_date=?, due_date=?, status=? WHERE id=?');
            $stmt->bind_param('sssi', $pickupDate, $dueDate, $newStatus, $id);
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            flash_set('success', t('បានអនុម័តសំណើខ្ចីសៀវភៅដោយជោគជ័យ។'));
        }
        elseif ($action === 'reject') {
            $id = post_int('id');
            $stmt = $conn->prepare('UPDATE borrow_books SET status="បដិសេធ" WHERE id=? AND status="រង់ចាំ"');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            flash_set('success', t('បានបដិសេធសំណើសុំខ្ចីសៀវភៅ។'));
        }
        elseif ($action === 'mark_borrowed') {
            $id = post_int('id');
            $borrowDate = date('Y-m-d');
            $newStatus = 'ខ្ចី';
            $stmt = $conn->prepare('UPDATE borrow_books SET borrow_date=?, status=? WHERE id=? AND status="បានអនុម័ត"');
            $stmt->bind_param('ssi', $borrowDate, $newStatus, $id);
            $stmt->execute();
            $stmt->close();
            flash_set('success', t('សិស្សបានមកទទួលសៀវភៅ។ ស្ថានភាពបានប្តូរទៅជា "ខ្ចី"។'));
        }
    } catch (Throwable $e) {
        try { db()->rollback(); } catch (Throwable $ignored) {}
        flash_set('danger', t('មិនអាចរក្សាទុកទិន្នន័យខ្ចីសៀវភៅបានទេ។ សូមពិនិត្យព័ត៌មាន និងបរិមាណស្តុក។'));
    }

    redirect('/index.php?page=borrow');
}

// Books dropdown (available first)
$books = [];
$res = db()->query("SELECT id, grade, title, quantity FROM books ORDER BY title");
while ($r = $res->fetch_assoc()) $books[] = $r;

// Borrow list
$borrows = [];
if ($isAdmin) {
    $sql = "SELECT bb.*, b.grade, b.title
            FROM borrow_books bb
            INNER JOIN books b ON b.id=bb.book_id
            ORDER BY bb.id DESC";
} else {
    // Show only the current user's records to non-admins
    $uname = current_user()['username'] ?? '';
    $safeUname = db()->real_escape_string($uname);
    $sql = "SELECT bb.*, b.grade, b.title
            FROM borrow_books bb
            INNER JOIN books b ON b.id=bb.book_id
            WHERE bb.student_name = '$safeUname'
            ORDER BY bb.id DESC";
}
$res = db()->query($sql);
while ($r = $res->fetch_assoc()) $borrows[] = $r;
?>

<div class="row">
  <?php if ($isAdmin): ?>
  <div class="col-lg-4">
    <div class="card card-outline card-warning">
      <div class="card-header">
        <h3 class="card-title"><?= e(t('បែបបទខ្ចីសៀវភៅ')) ?></h3>
      </div>
      <div class="card-body">
        <form method="post" class="js-loading">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="add">

          <div class="form-group">
            <label><?= e(t('ជ្រើសរើសសៀវភៅ')) ?></label>
            <select class="form-control" name="book_id" required>
              <option value="">-- <?= e(t('ជ្រើសរើស')) ?> --</option>
              <?php foreach ($books as $b): ?>
                <option value="<?= e((string)$b['id']) ?>" <?= ((int)$b['quantity'] <= 0) ? 'disabled' : '' ?>>
                  <?= e((string)$b['grade']) ?> - <?= e((string)$b['title']) ?> (<?= e(t('ស្តុក')) ?>: <?= e((string)$b['quantity']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
            <small class="text-muted"><?= e(t('សៀវភៅអស់ស្តុក មិនអាចជ្រើសបានទេ។')) ?></small>
          </div>

          <div class="form-group">
            <label><?= e(t('ឈ្មោះសិស្ស')) ?></label>
            <input type="text" class="form-control" name="student_name" required>
          </div>

          <div class="form-row">
            <div class="form-group col-md-6">
              <label><?= e(t('ថ្ងៃខ្ចី')) ?></label>
              <input type="date" class="form-control" name="borrow_date" value="<?= e(date('Y-m-d')) ?>" required>
            </div>
            <div class="form-group col-md-6">
              <label><?= e(t('ថ្ងៃត្រូវសង')) ?></label>
              <input type="date" class="form-control" name="due_date" value="<?= e(date('Y-m-d', strtotime('+7 days'))) ?>" required>
            </div>
          </div>

          <div class="form-group">
            <label><?= e(t('ចំនួន')) ?></label>
            <input type="number" class="form-control" name="qty" min="1" value="1" required>
          </div>

          <button type="submit" class="btn btn-warning btn-block">
            <i class="fas fa-save mr-1"></i> <?= e(t('រក្សាទុក')) ?>
          </button>
        </form>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="<?= $isAdmin ? 'col-lg-8' : 'col-lg-12' ?>">
    <div class="card card-outline card-primary">
      <div class="card-header">
        <h3 class="card-title"><?= e(t('បញ្ជីកំណត់ត្រាខ្ចីសៀវភៅ')) ?></h3>
        <div class="card-tools">
          <div class="btn-group btn-group-sm filter-status-group" role="group">
            <button type="button" class="btn btn-outline-primary active" data-status=""><?= e(t('ទាំងអស់ (All)')) ?></button>
            <button type="button" class="btn btn-outline-primary" data-status="ខ្ចី"><?= e(t('កំពុងខ្ចី (Borrowed)')) ?></button>
            <button type="button" class="btn btn-outline-primary" data-status="បានសង"><?= e(t('បានសង (Returned)')) ?></button>
          </div>
        </div>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-bordered table-striped datatable">
            <thead>
              <tr>
                <th><?= e(t('ID')) ?></th>
                <th><?= e(t('សៀវភៅ')) ?></th>
                <th><?= e(t('សិស្ស')) ?></th>
                <th><?= e(t('ថ្ងៃខ្ចី')) ?></th>
                <th><?= e(t('ថ្ងៃមកយក')) ?></th>
                <th><?= e(t('ថ្ងៃត្រូវសង')) ?></th>
                <th><?= e(t('ចំនួន')) ?></th>
                <th><?= e(t('ស្ថានភាព')) ?></th>
                <?php if ($isAdmin): ?><th style="width:140px;"><?= e(t('សកម្មភាព')) ?></th><?php endif; ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($borrows as $bb): ?>
                <tr>
                  <td><?= e((string)$bb['id']) ?></td>
                  <td><?= e((string)$bb['grade']) ?> - <?= e((string)$bb['title']) ?></td>
                  <td><?= e((string)$bb['student_name']) ?></td>
                  <td><?= e((string)($bb['borrow_date'] ?? '-')) ?></td>
                  <td><?= e((string)($bb['pickup_date'] ?? '-')) ?></td>
                  <td><?= e((string)($bb['due_date'] ?? '-')) ?></td>
                  <td><?= e((string)$bb['qty']) ?></td>
                  <td>
                    <?php if (($bb['status'] ?? '') === 'ខ្ចី'): ?>
                      <span class="badge badge-warning"><?= e(t('ខ្ចី')) ?></span>
                    <?php elseif (($bb['status'] ?? '') === 'រង់ចាំ'): ?>
                      <span class="badge badge-info"><?= e(t('រង់ចាំ')) ?></span>
                    <?php elseif (($bb['status'] ?? '') === 'បានអនុម័ត'): ?>
                      <span class="badge badge-primary"><?= e(t('បានអនុម័ត')) ?></span>
                    <?php elseif (($bb['status'] ?? '') === 'បដិសេធ'): ?>
                      <span class="badge badge-danger"><?= e(t('បដិសេធ')) ?></span>
                    <?php else: ?>
                      <span class="badge badge-success"><?= e(t('បានសង')) ?></span>
                    <?php endif; ?>
                  </td>
                  <?php if ($isAdmin): ?>
                  <td>
                    <?php if (($bb['status'] ?? '') === 'រង់ចាំ'): ?>
                      <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#modalApprove" data-id="<?= e((string)$bb['id']) ?>" data-info="<?= e((string)$bb['student_name']) ?> (<?= e((string)$bb['title']) ?>)">
                        <i class="fas fa-check"></i>
                      </button>
                      <form method="post" class="d-inline js-confirm-delete">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="reject">
                        <input type="hidden" name="id" value="<?= e((string)$bb['id']) ?>">
                        <button type="submit" class="btn btn-danger btn-sm" title="<?= e(t('បដិសេធ (Reject)')) ?>">
                          <i class="fas fa-times"></i>
                        </button>
                      </form>
                    <?php elseif (($bb['status'] ?? '') === 'បានអនុម័ត'): ?>
                      <form method="post" class="d-inline">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="mark_borrowed">
                        <input type="hidden" name="id" value="<?= e((string)$bb['id']) ?>">
                        <button type="submit" class="btn btn-primary btn-sm" title="<?= e(t('ប្រគល់សៀវភៅ (Mark Picked Up)')) ?>">
                          <i class="fas fa-hand-holding"></i>
                        </button>
                      </form>
                      <form method="post" class="d-inline js-confirm-delete">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= e((string)$bb['id']) ?>">
                        <button type="submit" class="btn btn-danger btn-sm" title="<?= e(t('លុប')) ?>">
                          <i class="fas fa-trash"></i>
                        </button>
                      </form>
                    <?php elseif (($bb['status'] ?? '') === 'បដិសេធ'): ?>
                      <form method="post" class="d-inline js-confirm-delete">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= e((string)$bb['id']) ?>">
                        <button type="submit" class="btn btn-danger btn-sm" title="<?= e(t('លុប')) ?>">
                          <i class="fas fa-trash"></i>
                        </button>
                      </form>
                    <?php else: ?>
                    <button
                      class="btn btn-warning btn-sm"
                      data-toggle="modal"
                      data-target="#modalEdit"
                      data-id="<?= e((string)$bb['id']) ?>"
                      data-book_id="<?= e((string)$bb['book_id']) ?>"
                      data-student_name="<?= e((string)$bb['student_name']) ?>"
                      data-borrow_date="<?= e((string)$bb['borrow_date']) ?>"
                      data-due_date="<?= e((string)$bb['due_date']) ?>"
                      data-qty="<?= e((string)$bb['qty']) ?>"
                      data-status="<?= e((string)$bb['status']) ?>"
                    >
                      <i class="fas fa-edit"></i>
                    </button>
                    <form method="post" class="d-inline js-confirm-delete">
                      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= e((string)$bb['id']) ?>">
                      <button type="submit" class="btn btn-danger btn-sm">
                        <i class="fas fa-trash"></i>
                      </button>
                    </form>
                    <?php endif; ?>
                  </td>
                  <?php endif; ?>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<?php if ($isAdmin): ?>
<!-- Edit Modal -->
<div class="modal fade" id="modalEdit" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form method="post" class="js-loading">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" id="edit_id">
        <div class="modal-header">
          <h5 class="modal-title"><?= e(t('កែប្រែកំណត់ត្រាខ្ចី')) ?></h5>
          <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label><?= e(t('ជ្រើសរើសសៀវភៅ')) ?></label>
            <select class="form-control" name="book_id" id="edit_book_id" required>
              <option value="">-- <?= e(t('ជ្រើសរើស')) ?> --</option>
              <?php foreach ($books as $b): ?>
                <option value="<?= e((string)$b['id']) ?>">
                  <?= e((string)$b['grade']) ?> - <?= e((string)$b['title']) ?> (<?= e(t('ស្តុក')) ?>: <?= e((string)$b['quantity']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
            <small class="text-muted"><?= e(t('អាចកែបានតែកំណត់ត្រាស្ថានភាព ខ្ចី ប៉ុណ្ណោះ។')) ?></small>
          </div>
          <div class="form-group">
            <label><?= e(t('ឈ្មោះសិស្ស')) ?></label>
            <input type="text" class="form-control" name="student_name" id="edit_student_name" required>
          </div>
          <div class="form-row">
            <div class="form-group col-md-6">
              <label><?= e(t('ថ្ងៃខ្ចី')) ?></label>
              <input type="date" class="form-control" name="borrow_date" id="edit_borrow_date" required>
            </div>
            <div class="form-group col-md-6">
              <label><?= e(t('ថ្ងៃត្រូវសង')) ?></label>
              <input type="date" class="form-control" name="due_date" id="edit_due_date" required>
            </div>
          </div>
          <div class="form-group">
            <label><?= e(t('ចំនួន')) ?></label>
            <input type="number" class="form-control" name="qty" id="edit_qty" min="1" required>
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
<?php endif; ?>

<script>
  window.addEventListener('load', function () {
    if (!window.jQuery) return;
    $('#modalEdit').on('show.bs.modal', function (event) {
      var button = $(event.relatedTarget);
      var status = (button.data('status') || '').toString();
      $('#edit_id').val(button.data('id'));
      $('#edit_book_id').val(button.data('book_id'));
      $('#edit_student_name').val(button.data('student_name'));
      $('#edit_borrow_date').val(button.data('borrow_date'));
      $('#edit_due_date').val(button.data('due_date'));
      $('#edit_qty').val(button.data('qty'));

      var disabled = status !== 'ខ្ចី';
      $('#edit_book_id, #edit_qty').prop('disabled', disabled);
      if (disabled) {
        $('#edit_book_id, #edit_qty').attr('title', '<?= e(t('កំណត់ត្រាបានសង មិនអាចកែសៀវភៅ/ចំនួនបានទេ')) ?>');
      } else {
        $('#edit_book_id, #edit_qty').attr('title', '');
      }
    });

    // Status Filter Toggle
    $('.filter-status-group .btn').on('click', function() {
      $('.filter-status-group .btn').removeClass('active');
      $(this).addClass('active');
      
      var status = $(this).data('status');
      var table = $('.datatable').DataTable();
      table.column(7).search(status).draw();
    });
  });
</script>
