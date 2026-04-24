<?php
declare(strict_types=1);

require_once __DIR__ . '/../init/db.init.php';

function start_app_session(): void
{
    app_security_headers();

    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();

    // Basic session hardening
    if (!isset($_SESSION['_regen'])) {
        session_regenerate_id();
        $_SESSION['_regen'] = time();
    } elseif (time() - (int)$_SESSION['_regen'] > 900) {
        session_regenerate_id();
        $_SESSION['_regen'] = time();
    }
}
