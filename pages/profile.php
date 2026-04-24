<?php

declare(strict_types=1);

$pageTitle = 'ប្រវត្តិរូបអ្នកប្រើប្រាស់';
$user = current_user();

if (!$user) {
    redirect('/index.php?page=login');
}

$user_id = (int)$user['id'];
$username = (string)$user['username'];

// Handle POST Requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        flash_set('danger', t('សំណើមិនត្រឹមត្រូវ (CSRF)។'));
    } else {
        try {
            // Case 1: Photo Upload
            if (isset($_POST['upload_photo'])) {
                update_user_photo($user_id, $username, $_FILES['photo'] ?? []);
                flash_set('success', t('បានផ្លាស់ប្តូររូបថតដោយជោគជ័យ។'));
            }

            // Case 2: Update Username
            elseif (isset($_POST['update_name'])) {
                $new_name = post_string('new_username');
                if ($new_name !== '' && $new_name !== $username) {
                    update_username($user_id, $new_name);
                    $_SESSION['user']['username'] = $new_name;
                    flash_set('success', t('បានផ្លាស់ប្តូរឈ្មោះដោយជោគជ័យ។'));
                }
            }

            // Case 3: Update Password
            elseif (isset($_POST['update_password'])) {
                change_password(
                    $user_id,
                    $_POST['old_password'] ?? '',
                    $_POST['new_password'] ?? '',
                    $_POST['confirm_password'] ?? ''
                );
                flash_set('success', t('បានផ្លាស់ប្តូរពាក្យសម្ងាត់ដោយជោគជ័យ។'));
            }
        } catch (Throwable $e) {
            flash_set('danger', $e->getMessage());
        }
    }
    redirect('/index.php?page=profile');
}

// Data Fetching
$db_user = get_user_by_id($user_id);

if (!$db_user) {
    logout();
    redirect('/index.php?page=login');
}

// Fetch actual borrow history
$history = [];
$stmtHistory = db()->prepare("SELECT b.title, b.grade, bb.borrow_date, bb.status 
                              FROM borrow_books bb 
                              INNER JOIN books b ON bb.book_id = b.id 
                              WHERE bb.student_name = ? 
                              ORDER BY bb.id DESC");
$stmtHistory->bind_param('s', $username);
$stmtHistory->execute();
$resHistory = $stmtHistory->get_result();
while ($row = $resHistory->fetch_assoc()) {
    $history[] = $row;
}
$stmtHistory->close();
?>

<div class="row">
    <div class="col-md-4">
        <div class="card card-primary card-outline">
            <div class="card-body box-profile">
                <form action="<?= e(BASE_URL) ?>/index.php?page=profile" method="POST" enctype="multipart/form-data" class="js-loading" id="photoUploadForm">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="upload_photo" value="1">
                    <div class="text-center">
                        <label for="customFile" style="cursor: pointer;" title="ចុចដើម្បីផ្លាស់ប្តូររូបថត">
                            <img class="profile-user-img img-fluid img-circle" src="<?= e(!empty($db_user['photo']) ? BASE_URL . '/uploads/' . $db_user['photo'] : BASE_URL . '/img/emtyuser.png') ?>" alt="User profile picture" style="width: 100px; height: 100px; object-fit: cover;">
                        </label>
                        <input type="file" name="photo" id="customFile" class="d-none" accept="image/jpeg, image/png, image/gif" required>
                    </div>
                </form>

                <h3 class="profile-username text-center"><?= e($db_user['username']) ?></h3>
                <p class="text-muted text-center"><?= e($db_user['role']) ?></p>
                <button type="button" class="btn btn-primary btn-block" data-toggle="modal" data-target="#modalEditName"><b><i class="fas fa-user-edit"></i> <?= e(t('កែឈ្មោះ')) ?></b></button>
                <button type="button" class="btn btn-info btn-block" data-toggle="modal" data-target="#modalEditPassword"><b><i class="fas fa-key"></i> <?= e(t('ប្តូរពាក្យសម្ងាត់')) ?></b></button>
            </div>
        </div>

        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title"><?= e(t('អំពីខ្ញុំ')) ?></h3>
            </div>
            <div class="card-body">
                <strong><i class="fas fa-user mr-1"></i> <?= e(t('ឈ្មោះអ្នកប្រើ')) ?></strong>
                <p class="text-muted"><?= e($db_user['username']) ?></p>
                <hr>
                <strong><i class="fas fa-shield-alt mr-1"></i> <?= e(t('តួនាទី')) ?></strong>
                <p class="text-muted"><?= e($db_user['role']) ?></p>
                <hr>
                <strong><i class="fas fa-calendar-alt mr-1"></i> <?= e(t('បានចូលរួម')) ?></strong>
                <p class="text-muted"><?= e(date('d M Y', strtotime($db_user['created_at']))) ?></p>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card">
            <div class="card-header p-2">
                <ul class="nav nav-pills">
                    <li class="nav-item"><a class="nav-link active" href="#settings" data-toggle="tab"><?= e(t('ការកំណត់')) ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="#history" data-toggle="tab"><?= e(t('ប្រវត្តិខ្ចីសៀវភៅ')) ?></a></li>
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content">
                    <div class="active tab-pane" id="settings">
                        <p class="text-muted"><?= e(t('អ្នកអាចកែប្រែឈ្មោះអ្នកប្រើប្រាស់ និងពាក្យសម្ងាត់បានដោយប្រើប៊ូតុងនៅផ្នែកខាងឆ្វេង។')) ?></p>
                    </div>

                    <div class="tab-pane" id="history">
                        <?php if (empty($history)): ?>
                            <p class="text-muted"><?= e(t('មិនមានប្រវត្តិខ្ចីសៀវភៅទេ។')) ?></p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th><?= e(t('ចំណងជើងសៀវភៅ')) ?></th>
                                            <th><?= e(t('ថ្នាក់ (Grade)')) ?></th>
                                            <th><?= e(t('ថ្ងៃខ្ចី')) ?></th>
                                            <th><?= e(t('ស្ថានភាព')) ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($history as $h): ?>
                                            <tr>
                                                <td><?= e((string)$h['title']) ?></td>
                                                <td><?= e((string)$h['grade']) ?></td>
                                                <td><?= e((string)($h['borrow_date'] ?? '-')) ?></td>
                                                <td>
                                                    <?php if (($h['status'] ?? '') === 'ខ្ចី'): ?>
                                                        <span class="badge badge-warning"><?= e(t('ខ្ចី')) ?></span>
                                                    <?php elseif (($h['status'] ?? '') === 'រង់ចាំ'): ?>
                                                        <span class="badge badge-info"><?= e(t('រង់ចាំ')) ?></span>
                                                    <?php elseif (($h['status'] ?? '') === 'បានអនុម័ត'): ?>
                                                        <span class="badge badge-primary"><?= e(t('បានអនុម័ត')) ?></span>
                                                    <?php elseif (($h['status'] ?? '') === 'បដិសេធ'): ?>
                                                        <span class="badge badge-danger"><?= e(t('បដិសេធ')) ?></span>
                                                    <?php else: ?>
                                                        <span class="badge badge-success"><?= e(t('បានសង')) ?></span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<div class="modal fade" id="modalEditName" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form method="post" id="formEditName">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="update_name" value="1">
                <div class="modal-header">
                    <h5 class="modal-title"><?= e(t('កែប្រែឈ្មោះអ្នកប្រើប្រាស់')) ?></h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label><?= e(t('ឈ្មោះចាស់')) ?></label>
                        <input type="text" class="form-control" value="<?= e($db_user['username']) ?>" disabled>
                    </div>
                    <div class="form-group">
                        <label><?= e(t('ឈ្មោះថ្មី')) ?></label>
                        <input type="text" class="form-control" name="new_username" required>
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

<div class="modal fade" id="modalEditPassword" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form method="post" id="formEditPassword">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="update_password" value="1">
                <div class="modal-header">
                    <h5 class="modal-title"><?= e(t('ប្តូរពាក្យសម្ងាត់')) ?></h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label><?= e(t('ពាក្យសម្ងាត់ចាស់')) ?></label>
                        <input type="password" class="form-control" name="old_password" required>
                    </div>
                    <div class="form-group">
                        <label><?= e(t('ពាក្យសម្ងាត់ថ្មី')) ?></label>
                        <input type="password" class="form-control" name="new_password" required>
                    </div>
                    <div class="form-group">
                        <label><?= e(t('បញ្ជាក់ពាក្យសម្ងាត់ថ្មី')) ?></label>
                        <input type="password" class="form-control" name="confirm_password" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal"><?= e(t('បោះបង់')) ?></button>
                    <button type="submit" class="btn btn-info"><?= e(t('រក្សាទុក')) ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    window.addEventListener('load', function() {
        // Ensure jQuery and SweetAlert2 are loaded
        if (typeof jQuery === 'undefined' || typeof Swal === 'undefined') return;

        function bindConfirm(formId, title, text) {
            $('#' + formId).on('submit', function(e) {
                var form = this;

                // If the form was already confirmed, let it submit
                if ($(form).data('confirmed')) return true;

                e.preventDefault(); // Stop the form first

                Swal.fire({
                    title: title,
                    text: text,
                    icon: 'question', // Changed to question icon for "Confirm" feel
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: '<?= e(t('យល់ព្រម (Confirm)')) ?>',
                    cancelButtonText: '<?= e(t('បោះបង់')) ?>',
                    reverseButtons: true // Puts "Confirm" on the right
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Mark as confirmed and submit
                        $(form).data('confirmed', true);
                        if (window.LMS && window.LMS.loading) window.LMS.loading(true);
                        form.submit();
                    }
                });
            });
        }

        // Bind to your forms
        bindConfirm('formEditName', '<?= e(t('បញ្ជាក់ការកែប្រែឈ្មោះ')) ?>', '<?= e(t('តើអ្នកប្រាកដជាចង់ផ្លាស់ប្តូរឈ្មោះរបស់អ្នកមែនទេ?')) ?>');
        bindConfirm('formEditPassword', '<?= e(t('បញ្ជាក់ការប្តូរពាក្យសម្ងាត់')) ?>', '<?= e(t('តើអ្នកប្រាកដជាចង់ផ្លាស់ប្តូរពាក្យសម្ងាត់របស់អ្នកមែនទេ?')) ?>');

        // Also add confirmation for photo click if you want
        $('#customFile').on('change', function(e) {
            if (this.files && this.files[0]) {
                Swal.fire({
                    title: '<?= e(t('ប្តូររូបភាពកម្រងព័ត៌មាន?')) ?>',
                    text: "<?= e(t('តើអ្នកចង់ប្តូររូបថតថ្មីនេះមែនទេ?')) ?>",
                    icon: 'info',
                    showCancelButton: true,
                    confirmButtonText: '<?= e(t('ប្តូររូបថត')) ?>',
                    cancelButtonText: '<?= e(t('បោះបង់')) ?>'
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById('photoUploadForm').submit();
                    } else {
                        // Reset file input if cancelled
                        $(this).val('');
                    }
                });
            }
        });
    });
</script>