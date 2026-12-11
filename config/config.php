<?php
/**
 * Application configuration.
 * Default values match a fresh XAMPP installation (user "root", empty password).
 */
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'event_management_system');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('APP_TIMEZONE', 'UTC');      // e.g. 'Asia/Karachi', 'America/New_York', 'Europe/London'
define('APP_DEBUG', true);          // set to false on a production server

date_default_timezone_set(APP_TIMEZONE);

if (APP_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_DIR', ROOT_PATH . '/uploads/');
define('REPORT_DIR', ROOT_PATH . '/reports/');

/*
 * BASE_URL is detected automatically (e.g. "/event-management-system" when the project
 * lives in htdocs/event-management-system). Set $BASE_URL_MANUAL if detection ever fails,
 * for example: $BASE_URL_MANUAL = '/event-management-system';
 */
$BASE_URL_MANUAL = null;
if ($BASE_URL_MANUAL !== null) {
    define('BASE_URL', rtrim($BASE_URL_MANUAL, '/'));
} else {
    $docRoot = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $appRoot = str_replace('\\', '/', (string)realpath(ROOT_PATH));
    $base = '';
    if ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) {
        $base = substr($appRoot, strlen($docRoot));
    }
    define('BASE_URL', rtrim($base, '/'));
}

// Session hardening
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
