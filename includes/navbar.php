<?php

declare(strict_types=1);
$u = current_user();

$currentLang = $_SESSION['app_lang'] ?? 'km';

?>
<style>
  .lang-flag-btn img {
    transition: transform 0.2s ease, filter 0.2s ease;
  }

  .lang-flag-btn img:hover {
    transform: scale(1.1);
    filter: drop-shadow(0 4px 6px rgba(0, 0, 0, 0.3));
  }

  .lang-flag-btn {
    padding: 4px;
    /* Lower this value to make the circle tighter around the flag */
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #ccc;
    /* Your existing border */
    border-radius: 50%;
  }
</style>
<nav class="main-header navbar navbar-expand navbar-white navbar-light">
  <ul class="navbar-nav">
    <li class="nav-item">
      <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
    </li>
  </ul>

  <ul class="navbar-nav ml-auto">
    <!-- Language Switcher -->
    <li class="nav-item d-flex align-items-center lang-switcher-nav">
      <?php
      $switch_lang = ($currentLang === 'km') ? 'en' : 'km';
      $params = $_GET;
      $params['lang'] = $switch_lang;
      $icon = ($currentLang === 'km') ? '/img/uk_icon.png' : '/img/cambodia_icon.png';
      $alt_text = ($currentLang === 'km') ? 'Switch to English' : 'ប្តូរទៅភាសាខ្មែរ';
      ?>
      <a href="?<?= e(http_build_query($params)) ?>"
        class="nav-link lang-flag-btn"
        title="<?= e($alt_text) ?>"
        onclick="document.body.style.transition = 'opacity 0.2s ease-out'; document.body.style.opacity = '0';">
        <img src="<?= e(BASE_URL . $icon) ?>" alt="<?= e($alt_text) ?>" style="width: 34px; height: 34px; object-fit: contain; filter: drop-shadow(0 2px 3px rgba(0,0,0,0.15));">
      </a>
    </li>

    <li class="nav-item dropdown">
      <a class="nav-link" data-toggle="dropdown" href="#">
        <i class="far fa-user"></i>
        <span class="ml-1"><?= e($u['username'] ?? '') ?> (<?= e($u['role'] ?? '') ?>)</span>
      </a>
      <div class="dropdown-menu dropdown-menu-right">
        <a href="<?= e(BASE_URL) ?>/index.php?page=logout" class="dropdown-item">
          <i class="fas fa-sign-out-alt mr-2"></i> <?= e(t('ចាកចេញ')) ?>
        </a>
      </div>
    </li>
  </ul>
</nav>