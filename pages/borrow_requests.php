<?php 
declare(strict_types=1);

$pageTitle = 'សំណើសុំខ្ចីសៀវភៅ';
$isAdmin = ((current_user()['role'] ?? '') === 'Admin');

if (!$isAdmin) {
    redirect('/index.php?page=dashboard');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        flash_set('danger', t('សំណើមិនត្រឹមត្រូវ (CSRF)។'));
        redirect('/index.php?page=borrow_requests');
    }

    $action = post_string('action');

    try {
        $conn = db();
        if ($action === 'approve') {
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
        } elseif ($action === 'reject') {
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
        flash_set('danger', $e->getMessage());
    }

    redirect('/index.php?page=borrow_requests');
}

$requests = [];
$sql = "SELECT bb.*, b.grade, b.title 
        FROM borrow_books bb 
        INNER JOIN books b ON b.id=bb.book_id 
        WHERE bb.status IN ('រង់ចាំ', 'បានអនុម័ត') 
        ORDER BY bb.id DESC";
$res = db()->query($sql);
while ($r = $res->fetch_assoc()) $requests[] = $r;
?>

<div class="card card-outline card-info">
  <div class="card-header">
    <h3 class="card-title"><?= e(t('បញ្ជីសំណើសុំខ្ចីសៀវភៅ (Pending Requests)')) ?></h3>
  </div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-bordered table-striped datatable">
        <thead>
          <tr>
            <th><?= e(t('ID')) ?></th>
            <th><?= e(t('សៀវភៅ')) ?></th>
            <th><?= e(t('អ្នកស្នើសុំ')) ?></th>
            <th><?= e(t('ថ្ងៃមកយក (Pickup)')) ?></th>
            <th><?= e(t('ចំនួន')) ?></th>
            <th><?= e(t('ស្ថានភាព')) ?></th>
            <th style="width:200px;"><?= e(t('សកម្មភាព')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($requests as $req): ?>
            <tr>
              <td class="align-middle"><?= e((string)$req['id']) ?></td>
              <td class="align-middle"><?= e((string)$req['grade']) ?> - <?= e((string)$req['title']) ?></td>
              <td class="align-middle"><?= e((string)$req['student_name']) ?></td>
              <td class="align-middle"><?= e((string)($req['pickup_date'] ?? '-')) ?></td>
              <td class="align-middle"><?= e((string)$req['qty']) ?></td>
              <td class="align-middle">
                <?php if (($req['status'] ?? '') === 'រង់ចាំ'): ?>
                  <span class="badge badge-info"><?= e(t('រង់ចាំ')) ?></span>
                <?php else: ?>
                  <span class="badge badge-primary"><?= e(t('បានអនុម័ត')) ?></span>
                <?php endif; ?>
              </td>
              <td class="align-middle">
                <?php if (($req['status'] ?? '') === 'រង់ចាំ'): ?>
                <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#modalApprove" data-id="<?= e((string)$req['id']) ?>" data-info="<?= e((string)$req['student_name']) ?> (<?= e((string)$req['title']) ?>)">
                  <i class="fas fa-check"></i> <?= e(t('អនុម័ត')) ?>
                </button>
                <form method="post" class="d-inline js-confirm-delete">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="reject">
                  <input type="hidden" name="id" value="<?= e((string)$req['id']) ?>">
                  <button type="submit" class="btn btn-danger btn-sm" title="<?= e(t('បដិសេធ (Reject)')) ?>">
                    <i class="fas fa-times"></i> <?= e(t('បដិសេធ')) ?>
                  </button>
                </form>
                <?php else: ?>
                <form method="post" class="d-inline">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="mark_borrowed">
                  <input type="hidden" name="id" value="<?= e((string)$req['id']) ?>">
                  <button type="submit" class="btn btn-primary btn-sm" title="<?= e(t('ប្រគល់សៀវភៅ (Mark Picked Up)')) ?>">
                    <i class="fas fa-hand-holding"></i> <?= e(t('ប្រគល់សៀវភៅ')) ?>
                  </button>
                </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Approve Modal -->
<div class="modal fade" id="modalApprove" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form method="post" class="js-loading">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="approve">
        <input type="hidden" name="id" id="approve_id">
        <div class="modal-header">
          <h5 class="modal-title"><?= e(t('អនុម័តសំណើខ្ចីសៀវភៅ')) ?></h5>
          <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <div class="modal-body">
          <p class="text-center font-weight-bold text-primary" id="approve_info_text"></p>
          <div class="form-group">
            <label><?= e(t('ថ្ងៃត្រូវមកយកសៀវភៅ (Pickup Date)')) ?></label>
            <input type="date" class="form-control" name="pickup_date" value="<?= e(date('Y-m-d')) ?>" required>
          </div>
          <div class="form-group">
            <label><?= e(t('ថ្ងៃត្រូវសង (Due Date)')) ?></label>
            <input type="date" class="form-control" name="due_date" value="<?= e(date('Y-m-d', strtotime('+7 days'))) ?>" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal"><?= e(t('បោះបង់')) ?></button>
          <button type="submit" class="btn btn-success"><?= e(t('យល់ព្រម (Approve)')) ?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  window.addEventListener('load', function () {
    if (!window.jQuery) return;
    $('#modalApprove').on('show.bs.modal', function (event) {
      var button = $(event.relatedTarget);
      $('#approve_id').val(button.data('id'));
      $('#approve_info_text').text('<?= e(t('អ្នកស្នើសុំ៖')) ?> ' + button.data('info'));
    });
  });
</script>