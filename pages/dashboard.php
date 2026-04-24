<?php
declare(strict_types=1);

$pageTitle = 'ផ្ទាំងគ្រប់គ្រង';
$u = current_user();
$isAdmin = (($u['role'] ?? '') === 'Admin');

$totalBooks = (int)db()->query('SELECT COUNT(*) AS c FROM books')->fetch_assoc()['c'];
$totalBorrowed = (int)db()->query("SELECT COUNT(*) AS c FROM borrow_books WHERE status='ខ្ចី'")->fetch_assoc()['c'];
$totalReturned = (int)db()->query("SELECT COUNT(*) AS c FROM borrow_books WHERE status='បានសង'")->fetch_assoc()['c'];
$totalCategories = (int)db()->query('SELECT COUNT(*) AS c FROM book_categories')->fetch_assoc()['c'];
?>

<style>
  /* Glass Tile Container */
  .quick-action-card {
    position: relative;
    background: rgba(255, 255, 255, 0.4);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border: 1px solid rgba(255, 255, 255, 0.6);
    border-radius: 24px;
    padding: 20px;
    transition: all 0.3s ease;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    height: 160px;
    box-shadow: 0 10px 20px rgba(0,0,0,0.05);
    margin-bottom: 20px;
    text-decoration: none !important;
  }

  .quick-action-card:hover {
    transform: translateY(-8px);
    background: rgba(255, 255, 255, 0.6);
    box-shadow: 0 15px 30px rgba(0,0,0,0.1);
  }

  /* Icon Styling inside Card */
  .action-icon-circle {
    width: 55px;
    height: 55px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 12px;
    font-size: 1.4rem;
    box-shadow: inset 2px 2px 5px rgba(0,0,0,0.05);
  }

  .action-label-kh {
    font-size: 1rem;
    font-weight: 700;
    margin-bottom: 2px;
    display: block;
  }

  .action-label-en {
    font-size: 0.75rem;
    opacity: 0.7;
    font-weight: 500;
    display: block;
  }

  /* Specific Colors to maintain hierarchy */
  .bg-glass-warning { background: rgba(255, 193, 7, 0.15); color: #856404; }
  .bg-glass-success { background: rgba(40, 167, 69, 0.15); color: #155724; }
  .bg-glass-primary { background: rgba(0, 123, 255, 0.15); color: #004085; }
  .bg-glass-info    { background: rgba(23, 162, 184, 0.15); color: #0c5460; }
  .bg-glass-danger  { background: rgba(220, 53, 69, 0.15); color: #721c24; }
  .bg-glass-secondary { background: rgba(108, 117, 125, 0.15); color: #383d41; }
</style>

<div class="alert alert-info alert-dismissible shadow-sm">
  <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
  <h5><i class="icon fas fa-info-circle"></i> <?= e(t('សួស្តី')) ?> <?= e($u['username'] ?? '') ?>!</h5>
  <?= e(t('សូមស្វាគមន៍មកកាន់ប្រព័ន្ធគ្រប់គ្រងបណ្ណាល័យ។ អ្នកអាចជ្រើសរើសសកម្មភាពខាងក្រោមដើម្បីចាប់ផ្តើម។')) ?>
</div>

<div class="row">
  <div class="col-lg-3 col-6">
    <div class="small-box bg-info">
      <div class="inner">
        <h3><?= e((string)$totalBooks) ?></h3>
        <p><?= e(t('សរុបសៀវភៅ')) ?></p>
      </div>
      <div class="icon"><i class="fas fa-book"></i></div>
      <a href="<?= e(BASE_URL) ?>/index.php?page=books" class="small-box-footer"><?= e(t('មើលបន្ថែម')) ?> <i class="fas fa-arrow-circle-right"></i></a>
    </div>
  </div>

  <div class="col-lg-3 col-6">
    <div class="small-box bg-warning">
      <div class="inner">
        <h3><?= e((string)$totalBorrowed) ?></h3>
        <p><?= e(t('សៀវភៅកំពុងខ្ចី')) ?></p>
      </div>
      <div class="icon"><i class="fas fa-hand-holding"></i></div>
      <a href="<?= e(BASE_URL) ?>/index.php?page=borrow" class="small-box-footer"><?= e(t('មើលបន្ថែម')) ?> <i class="fas fa-arrow-circle-right"></i></a>
    </div>
  </div>

  <div class="col-lg-3 col-6">
    <div class="small-box bg-success">
      <div class="inner">
        <h3><?= e((string)$totalReturned) ?></h3>
        <p><?= e(t('សៀវភៅបានសង')) ?></p>
      </div>
      <div class="icon"><i class="fas fa-rotate-left"></i></div>
      <?php if ($isAdmin): ?>
      <a href="<?= e(BASE_URL) ?>/index.php?page=returns" class="small-box-footer"><?= e(t('មើលបន្ថែម')) ?> <i class="fas fa-arrow-circle-right"></i></a>
      <?php else: ?>
      <div class="small-box-footer" style="height: 29px;"></div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-3 col-6">
    <div class="small-box bg-secondary">
      <div class="inner">
        <h3><?= e((string)$totalCategories) ?></h3>
        <p><?= e(t('ប្រភេទសៀវភៅ')) ?></p>
      </div>
      <div class="icon"><i class="fas fa-list"></i></div>
      <a href="<?= e(BASE_URL) ?>/index.php?page=categories" class="small-box-footer"><?= e(t('មើលបន្ថែម')) ?> <i class="fas fa-arrow-circle-right"></i></a>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-6 col-md-4 col-lg-2">
    <a href="<?= e(BASE_URL) ?>/index.php?page=borrow" class="quick-action-card">
      <div class="action-icon-circle bg-glass-warning">
        <i class="fas fa-hand-holding"></i>
      </div>
      <span class="action-label-kh text-warning"><?= e(t('ខ្ចីសៀវភៅ')) ?></span>
      <span class="action-label-en text-muted">Borrow</span>
    </a>
  </div>

  <?php if ($isAdmin): ?>

  <div class="col-6 col-md-4 col-lg-2">
    <a href="<?= e(BASE_URL) ?>/index.php?page=returns" class="quick-action-card">
      <div class="action-icon-circle bg-glass-success">
        <i class="fas fa-rotate-left"></i>
      </div>
      <span class="action-label-kh text-success"><?= e(t('សងសៀវភៅ')) ?></span>
      <span class="action-label-en text-muted">Return</span>
    </a>
  </div>

  <div class="col-6 col-md-4 col-lg-2">
    <a href="<?= e(BASE_URL) ?>/index.php?page=books" class="quick-action-card">
      <div class="action-icon-circle bg-glass-primary">
        <i class="fas fa-book"></i>
      </div>
      <span class="action-label-kh text-primary"><?= e(t('សៀវភៅ')) ?></span>
      <span class="action-label-en text-muted">Books</span>
    </a>
  </div>
  <?php endif; ?>

  <div class="col-6 col-md-4 col-lg-2">
    <a href="<?= e(BASE_URL) ?>/index.php?page=categories" class="quick-action-card">
      <div class="action-icon-circle bg-glass-info">
        <i class="fas fa-list"></i>
      </div>
      <span class="action-label-kh text-info"><?= e(t('ប្រភេទ')) ?></span>
      <span class="action-label-en text-muted">Categories</span>
    </a>
  </div>

  <?php if ($isAdmin): ?>
  <div class="col-6 col-md-4 col-lg-2">
    <a href="<?= e(BASE_URL) ?>/index.php?page=reports" class="quick-action-card">
      <div class="action-icon-circle bg-glass-secondary">
        <i class="fas fa-file-export"></i>
      </div>
      <span class="action-label-kh text-secondary"><?= e(t('របាយការណ៍')) ?></span>
      <span class="action-label-en text-muted">Reports</span>
    </a>
  </div>
  <?php endif; ?>

  <?php if ($isAdmin): ?>
  <div class="col-6 col-md-4 col-lg-2">
    <a href="<?= e(BASE_URL) ?>/index.php?page=users" class="quick-action-card">
      <div class="action-icon-circle bg-glass-danger">
        <i class="fas fa-users"></i>
      </div>
      <span class="action-label-kh text-danger"><?= e(t('អ្នកប្រើប្រាស់')) ?></span>
      <span class="action-label-en text-muted">Users</span>
    </a>
  </div>
  <?php endif; ?>
</div>