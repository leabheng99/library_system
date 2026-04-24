<?php
declare(strict_types=1);
require_once __DIR__ . '/init/init.php';

$uri = $_SERVER['REQUEST_URI'] ?? '';
if (str_contains($uri, '?=')) {
    $clean_uri = str_replace('?=', '?page=', $uri);
    header('Location: ' . $clean_uri);
    exit;
}

$user = current_user();
$isAdmin = (($user['role'] ?? '') === 'Admin');

$non_logged_in_pages = ['login', 'register'];

$admin_pages         = ['users','returns', 'reports', 'settings', 'borrow_requests'];

$logged_in_pages     = ['dashboard', 'categories', 'books', 'borrow', 'profile'];

$available_pages = [
    'logout',
    ...$non_logged_in_pages,
    ...$logged_in_pages,
    ...$admin_pages
];

$page = $_GET['page'] ?? '';

if ($page === 'logout') {
    logout();
    redirect('/index.php?page=login');
}

if ((in_array($page, $logged_in_pages) || in_array($page, $admin_pages)) && empty($user)) {
    redirect('/index.php?page=login');
}

if (in_array($page, $non_logged_in_pages) && !empty($user)) {
    redirect('/index.php?page=dashboard');
}

if (in_array($page, $admin_pages) && !$isAdmin) {
    redirect('/index.php?page=dashboard');
}

if (in_array($page, $available_pages)) {
    $needs_layout = !in_array($page, $non_logged_in_pages);
    if ($needs_layout) {
        ob_start(); 
        require __DIR__ . '/pages/' . $page . '.php';
        $page_content = ob_get_clean(); 

        ob_start();
        require __DIR__ . '/includes/layout_top.php';
        echo $page_content;
        require __DIR__ . '/includes/layout_bottom.php';
        $full_page_html = ob_get_clean();

        echo translate_full_page_html($full_page_html);
    } else {
        ob_start();
        require __DIR__ . '/pages/' . $page . '.php';
        $full_page_html = ob_get_clean();

        echo translate_full_page_html($full_page_html);
    }
} else {
    redirect(empty($user) ? '/index.php?page=login' : '/index.php?page=dashboard');
}
?>