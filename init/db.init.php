<?php
declare(strict_types=1);
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'library_system');
define('DB_PORT', 3306);

define('APP_DEBUG', true);
define('APP_NAME', 'ប្រព័ន្ធគ្រប់គ្រងបណ្ណាល័យ');
define('BASE_URL', '/library_system');
define('SESSION_NAME', 'LMS_SESSION_SECURE');
define('APP_LOGO', '/img/logo/logo.png');
define('APP_LOGIN', '/img/logo/banner_Logo.png');
define('APP_SIDEBAR_LOGO', '/img/logo/logo.png');

if (!defined('INI_SET_SECURED')) {
    ini_set('display_errors', APP_DEBUG ? '1' : '0');
    ini_set('display_startup_errors', APP_DEBUG ? '1' : '0');
    error_reporting(APP_DEBUG ? E_ALL : (E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_STRICT));
    define('INI_SET_SECURED', true);
}
function app_security_headers(): void
{
    if (!headers_sent()) {
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
function db(): mysqli
{
    static $conn = null;
    if ($conn instanceof mysqli) return $conn;

    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        $conn->set_charset('utf8mb4');
        return $conn;
    } catch (Throwable $e) {
        http_response_code(500);
        exit('Database Error: ' . $e->getMessage());
    }
}
