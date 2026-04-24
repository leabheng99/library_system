<?php

declare(strict_types=1);

// Redirect if already logged in
if (is_logged_in()) {
  redirect('/index.php?page=dashboard');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_verify($_POST['csrf'] ?? null)) {
    $error = t('សំណើមិនត្រឹមត្រូវ (CSRF)។ សូមព្យាយាមម្តងទៀត។');
  } else {
    $username = post_string('username');
    $password = $_POST['password'] ?? '';

    if (login_attempt($username, $password)) {
      redirect('/index.php?page=dashboard');
    } else {
      if (($_SESSION['login_attempts']['locked_until'] ?? 0) > time()) {
        $error = t('គណនីត្រូវបានផ្អាកបណ្តោះអាសន្ន។ សូមព្យាយាមម្តងទៀតក្នុងរយៈពេល 5 នាទី។');
      } else {
        $error = t('ឈ្មោះអ្នកប្រើប្រាស់ ឬពាក្យសម្ងាត់មិនត្រឹមត្រូវ។');
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="km">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ចូលប្រព័ន្ធ | <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Battambang:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.2/css/all.min.css">
  <style>
    body.login-page {
      background: #eef1f5;
      font-family: 'Battambang', sans-serif;
    }

    .login-box {
      width: 430px;
      max-width: 95vw;
    }

    .login-card {
      border-radius: 6px;
      border-top: 4px solid #1e90ff;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
    }

    .login-header {
      background: #f4f5f7;
      border-bottom: 1px solid #d9dde3;
      text-align: center;
      padding: 18px;
    }

    .login-body {
      background: #fff;
      padding: 25px;
    }

    .login-footer {
      border-top: 1px solid #d9dde3;
      text-align: center;
      padding: 14px;
      background: #f7f8fa;
      color: #6f7782;
      font-size: 0.9rem;
    }
  </style>
</head>

<body class="hold-transition login-page">
  <div class="login-box">
    <div class="card login-card">
      <div class="login-header">
        <img src="<?= e(BASE_URL . APP_LOGIN) ?>" alt="App Logo" class="img-fluid" style="max-height: 85px; object-fit: contain;">
      </div>

      <div class="login-body">
        <p class="mb-4 text-center" style="font-size:22px; font-weight:700; color:#5d6572;">សូមចូលប្រព័ន្ធ</p>

        <?php if ($error): ?>
          <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle mr-2"></i><?= e($error) ?>
          </div>
        <?php endif; ?>

        <form action="<?= e(BASE_URL) ?>/index.php?page=login" method="post">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

          <div class="input-group mb-3">
            <input type="text" class="form-control form-control-lg" name="username"
              placeholder="ឈ្មោះអ្នកប្រើប្រាស់" required autofocus
              value="<?= e(post_string('username')) ?>">
            <div class="input-group-append">
              <div class="input-group-text"><span class="fas fa-user"></span></div>
            </div>
          </div>

          <div class="input-group mb-3">
            <input type="password" class="form-control form-control-lg" name="password"
              id="loginPassword" placeholder="ពាក្យសម្ងាត់" required>
            <div class="input-group-append">
              <div class="input-group-text" style="cursor:pointer;" onclick="togglePassword()">
                <span class="fas fa-eye" id="toggleIcon"></span>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-7 d-flex align-items-center">
              <div class="custom-control custom-checkbox">
                <input type="checkbox" name="remember" class="custom-control-input" id="remember">
                <label class="custom-control-label" for="remember">ចងចាំខ្ញុំ</label>
              </div>
            </div>
            <div class="col-5">
              <button type="submit" class="btn btn-info btn-block btn-lg">ចូលប្រព័ន្ធ</button>
            </div>
          </div>
        </form>

        <div class="mt-3 text-center">
          <a href="<?= e(BASE_URL) ?>/?page=register">ចុះឈ្មោះជាសមាជិកថ្មី (Register)</a>
        </div>
      </div>

      <div class="login-footer">
        <div class="d-flex flex-wrap justify-content-center align-items-center">
          <small class="text-muted"><i class="fas fa-user-tie text-primary mr-1"></i> Consultant: <strong class="text-dark">Hy Leabheng</strong></small>
          <small class="text-muted ml-3"><i class="fas fa-laptop-code text-primary mr-1"></i> Developer: <strong class="text-dark">Teng Sophanith</strong></small>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
  <script>
    function togglePassword() {
      const pwd = document.getElementById('loginPassword');
      const icon = document.getElementById('toggleIcon');
      if (pwd.type === 'password') {
        pwd.type = 'text';
        icon.className = 'fas fa-eye-slash';
      } else {
        pwd.type = 'password';
        icon.className = 'fas fa-eye';
      }
    }
  </script>
  <script>
    window.LMS_BASE_URL = <?= json_encode(BASE_URL) ?>;
  </script>
  <script src="<?= e(BASE_URL) ?>/assets/js/app.js?v=2"></script>
</body>

</html>