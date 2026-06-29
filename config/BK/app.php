<?php

declare(strict_types=1);

/**
 * ThaiFoon application configuration.
 * Override defaults with environment variables in production/cPanel.
 */

define('APP_NAME', 'ThaiFoon by Warinda');
define('APP_ENV', getenv('APP_ENV') ?: 'production');
define('APP_DEBUG', filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOL));

define('BASE_PATH', dirname(__DIR__));
define('SITE_URL', rtrim(getenv('SITE_URL') ?: 'http://localhost/Thaifoon', '/'));
define('ASSET_URL', SITE_URL . '/assets');

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'thaifoon');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

define('UPLOAD_PATH', BASE_PATH . '/uploads');
define('UPLOAD_URL', SITE_URL . '/uploads');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024);
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/x-icon', 'image/vnd.microsoft.icon']);

date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Asia/Dubai');

ini_set('log_errors', '1');
ini_set('display_startup_errors', '0');
ini_set('expose_php', '0');

if (APP_DEBUG && APP_ENV !== 'production') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

set_exception_handler(static function (Throwable $exception): void {
    error_log(sprintf(
        'Uncaught %s: %s in %s:%d',
        $exception::class,
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine()
    ));

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
    }

    echo APP_DEBUG && APP_ENV !== 'production'
        ? 'Application error. Check the server error log for details.'
        : 'The website is temporarily unavailable. Please try again later.';
});
