<?php

declare(strict_types=1);

$u = current_user();
$currentPage = $_GET['page'] ?? 'dashboard';
$isAdmin = (($u['role'] ?? '') === 'Admin');

$pendingCount = 0;
if ($isAdmin) {
    $pendingCount = (int)db()->query("SELECT COUNT(*) AS c FROM borrow_books WHERE status='រង់ចាំ'")->fetch_assoc()['c'];
}

if (!function_exists('nav_active')) {
  function nav_active(string $needle, string $current): string
  {
    return ($needle === $current) ? 'active' : '';
  }
}
?>
<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <a href="<?= e(BASE_URL) ?>/index.php?page=dashboard" class="brand-link">
    <img src="<?= e(BASE_URL . APP_SIDEBAR_LOGO) ?>" alt="Logo" class="brand-image img-circle elevation-3 school-brand-logo" style="opacity: .95">
    <span class="brand-text school-brand-text"><?= e(APP_NAME) ?></span>
  </a>


  <div class="sidebar">
    <div class="user-panel mt-3 pb-3 mb-3 d-flex">
      <div class="image">
        <img src="<?= e(!empty($u['photo']) ? BASE_URL . '/uploads/' . $u['photo'] : BASE_URL . '/img/emtyuser.png') ?>" class="img-circle elevation-2" alt="User Image" style="width: 34px; height: 34px; object-fit: cover;">
      </div>
      <div class="info">
        <a href="<?= e(BASE_URL) ?>/index.php?page=profile" class="d-block"><?= e($u['username'] ?? '') ?></a>
      </div>
    </div>

    <nav class="mt-2">
      <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
        <li class="nav-item">
          <a href="<?= e(BASE_URL) ?>/index.php?page=dashboard" class="nav-link <?= e(nav_active('dashboard', $currentPage)) ?>">
            <i class="nav-icon fas fa-chart-line"></i>
            <p><?= e(t('ផ្ទាំងគ្រប់គ្រង')) ?></p>
          </a>
        </li>

        <li class="nav-item">
          <a href="<?= e(BASE_URL) ?>/index.php?page=categories" class="nav-link <?= e(nav_active('categories', $currentPage)) ?>">
            <i class="nav-icon fas fa-list"></i>
            <p><?= e(t('ប្រភេទសៀវភៅ')) ?></p>
          </a>
        </li>

        <li class="nav-item">
          <a href="<?= e(BASE_URL) ?>/index.php?page=borrow" class="nav-link <?= e(nav_active('borrow', $currentPage)) ?>">
            <i class="nav-icon fas fa-hand-holding"></i>
            <p><?= e(t('ខ្ចីសៀវភៅ')) ?></p>
          </a>
        </li>

        <?php if ($isAdmin): ?>
          <li class="nav-item">
            <a href="<?= e(BASE_URL) ?>/index.php?page=borrow_requests" class="nav-link <?= e(nav_active('borrow_requests', $currentPage)) ?>">
              <i class="nav-icon fas fa-bell"></i>
              <p>
                <?= e(t('សំណើសុំខ្ចី')) ?>
                <?php if ($pendingCount > 0): ?>
                  <span class="badge badge-danger right"><?= $pendingCount ?></span>
                <?php endif; ?>
              </p>
            </a>
          </li>

          <li class="nav-item">
            <a href="<?= e(BASE_URL) ?>/index.php?page=books" class="nav-link <?= e(nav_active('books', $currentPage)) ?>">
              <i class="nav-icon fas fa-book"></i>
              <p><?= e(t('គ្រប់គ្រងសៀវភៅ')) ?></p>
            </a>
          </li>


          <li class="nav-item">
            <a href="<?= e(BASE_URL) ?>/index.php?page=returns" class="nav-link <?= e(nav_active('returns', $currentPage)) ?>">
              <i class="nav-icon fas fa-rotate-left"></i>
              <p><?= e(t('សងសៀវភៅ')) ?></p>
            </a>
          </li>

          <li class="nav-item">
            <a href="<?= e(BASE_URL) ?>/index.php?page=reports" class="nav-link <?= e(nav_active('reports', $currentPage)) ?>">
              <i class="nav-icon fas fa-file-export"></i>
              <p><?= e(t('របាយការណ៍')) ?></p>
            </a>
          </li>

          <li class="nav-item">
            <a href="<?= e(BASE_URL) ?>/index.php?page=users" class="nav-link <?= e(nav_active('users', $currentPage)) ?>">
              <i class="nav-icon fas fa-users"></i>
              <p><?= e(t('អ្នកប្រើប្រាស់')) ?></p>
            </a>
          </li>

          <li class="nav-item">
            <a href="<?= e(BASE_URL) ?>/index.php?page=settings" class="nav-link <?= e(nav_active('settings', $currentPage)) ?>">
              <i class="nav-icon fas fa-cog"></i>
              <p><?= e(t('កំណត់')) ?></p>
            </a>
          </li>
        <?php endif; ?>
      </ul>
    </nav>
  </div>
</aside>