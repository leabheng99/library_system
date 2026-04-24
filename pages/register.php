<?php
declare(strict_types=1);

$register_success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // 1. Verify CSRF
  if (!csrf_verify($_POST['csrf'] ?? null)) {
    flash_set('danger', t('សំណើមិនត្រឹមត្រូវ (CSRF)។'));
    redirect('/index.php?page=register');
  }

  $username = trim($_POST['username'] ?? '');
  $password = $_POST['password'] ?? '';
  $confirm  = $_POST['confirm_password'] ?? '';

  // 2. Simple Validation
  if ($username === '' || $password === '') {
    flash_set('danger', t('សូមបញ្ចូលឈ្មោះអ្នកប្រើប្រាស់ និងពាក្យសម្ងាត់។'));
    redirect('/index.php?page=register');
  }

  if ($password !== $confirm) {
    flash_set('danger', t('ពាក្យសម្ងាត់មិនផ្ទៀងផ្ទាត់មិនត្រូវគ្នាទេ។'));
    redirect('/index.php?page=register');
  }

  try {
    if (create_user($username, $password)) {
      $register_success = true;
    }
  } catch (Throwable $e) {
    flash_set('danger', $e->getMessage());
    redirect('/index.php?page=register');
  }
}
?>
<!DOCTYPE html>
<html lang="km">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ចុះឈ្មោះ | <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Battambang:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.2/css/all.min.css">
  <style>
    body.register-page {
      background: #eef1f5;
      font-family: 'Battambang', sans-serif;
    }

    .register-box {
      width: 430px;
      max-width: 95vw;
    }

    .register-card {
      border-radius: 6px;
      border-top: 4px solid #1e90ff;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
    }

    .register-header {
      background: #f4f5f7;
      border-bottom: 1px solid #d9dde3;
      text-align: center;
      padding: 18px;
    }

    .register-body {
      background: #fff;
      padding: 25px;
    }

    .register-footer {
      border-top: 1px solid #d9dde3;
      text-align: center;
      padding: 14px;
      background: #f7f8fa;
      color: #6f7782;
      font-size: 0.9rem;
    }
  </style>
</head>

<body class="hold-transition register-page">
  <div class="register-box">
    <div class="card register-card">
      <div class="register-header">
        <h4 style="color: #1e90ff; font-weight: 700;"><?= e(APP_NAME) ?></h4>
      </div>

      <div class="register-body">
        <p class="mb-4 text-center" style="font-size:22px; font-weight:700; color:#5d6572;">ចុះឈ្មោះជាសមាជិកថ្មី</p>

        <?php if ($flash = flash_get()): ?>
          <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <?= e($flash['message']) ?>
          </div>
        <?php endif; ?>

        <form action="<?= e(BASE_URL) ?>/index.php?page=register" method="post" class="js-loading">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

          <div class="input-group mb-3">
            <input type="text" name="username" class="form-control form-control-lg" placeholder="ឈ្មោះអ្នកប្រើប្រាស់" required autofocus>
            <div class="input-group-append">
              <div class="input-group-text"><span class="fas fa-user"></span></div>
            </div>
          </div>

          <div class="input-group mb-3">
            <input type="password" name="password" id="regPassword" class="form-control form-control-lg" placeholder="ពាក្យសម្ងាត់" required>
            <div class="input-group-append">
              <div class="input-group-text" style="cursor: pointer;" onclick="togglePassword('regPassword', 'toggleIcon1')">
                <span class="fas fa-eye" id="toggleIcon1"></span>
              </div>
            </div>
          </div>

          <div class="input-group mb-3">
            <input type="password" name="confirm_password" id="regConfirmPassword" class="form-control form-control-lg" placeholder="បញ្ជាក់ពាក្យសម្ងាត់" required>
            <div class="input-group-append">
              <div class="input-group-text" style="cursor: pointer;" onclick="togglePassword('regConfirmPassword', 'toggleIcon2')">
                <span class="fas fa-eye" id="toggleIcon2"></span>
              </div>
            </div>
          </div>

          <div class="row mt-4">
            <div class="col-12">
              <button type="submit" class="btn btn-primary btn-block btn-lg">ចុះឈ្មោះ</button>
            </div>
          </div>
        </form>

        <div class="mt-3 text-center">
          <a href="<?= e(BASE_URL) ?>/index.php?page=login" class="text-center">ខ្ញុំមានគណនីរួចហើយ (Login)</a>
        </div>
      </div>

      <div class="register-footer">
        អភិវឌ្ឍន៍កម្មវិធីដោយ ហ៊ី លាបហេង និង តេង សុផានិត
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <script>
    function togglePassword(inputId, iconId) {
      const pwd = document.getElementById(inputId);
      const icon = document.getElementById(iconId);
      if (pwd.type === 'password') {
        pwd.type = 'text';
        icon.className = 'fas fa-eye-slash';
      } else {
        pwd.type = 'password';
        icon.className = 'fas fa-eye';
      }
    }
  </script>

  <?php if ($register_success): ?>
  <script>
    window.addEventListener('load', function() {
      Swal.fire({
        icon: 'success',
        title: '<?= e(t('ជោគជ័យ')) ?>',
        text: '<?= e(t('ចុះឈ្មោះដោយជោគជ័យ។')) ?>',
        confirmButtonText: '<?= e(t('ចូលប្រព័ន្ធ (Login)')) ?>',
        allowOutsideClick: false
      }).then(function() {
        window.location.href = '<?= e(BASE_URL) ?>/index.php?page=login';
      });
    });
  </script>
  <?php endif; ?>
</body>

</html>