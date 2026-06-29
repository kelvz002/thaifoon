<?php

declare(strict_types=1);

/**
 * ThaiFoon application configuration.
 *
 * Docker/local defaults are included for testing.
 * For cPanel/production, override these values using environment variables
 * or replace the fallback values with your live database credentials.
 */

define('APP_NAME', 'ThaiFoon by Warinda');
define('APP_ENV', getenv('APP_ENV') ?: 'local');
define('APP_DEBUG', filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOL));

define('BASE_PATH', dirname(__DIR__));

/**
 * Local Docker website URL:
 * http://localhost:8080
 *
 * For cPanel, set SITE_URL to your live domain, for example:
 * https://thaifoonbywarinda.com
 */
define('SITE_URL', rtrim(getenv('SITE_URL') ?: 'http://localhost:8080', '/'));
define('ASSET_URL', SITE_URL . '/assets');

/**
 * Docker database defaults.
 *
 * These values should match docker-compose.yml:
 * DB_HOST=mysql
 * DB_PORT=3306
 * DB_NAME=thaifoon_db
 * DB_USER=thaifoon_user
 * DB_PASS=thaifoon_pass
 *
 * Important:
 * Inside Docker, DB_HOST is "mysql", not "localhost".
 */
define('DB_HOST', getenv('DB_HOST') ?: 'mysql');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'thaifoon_db');
define('DB_USER', getenv('DB_USER') ?: 'thaifoon_user');
define('DB_PASS', getenv('DB_PASS') ?: 'thaifoon_pass');
define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');

define('UPLOAD_PATH', BASE_PATH . '/uploads');
define('UPLOAD_URL', SITE_URL . '/uploads');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024);
define('ALLOWED_IMAGE_TYPES', [
    'image/jpeg',
    'image/png',
    'image/webp',
    'image/x-icon',
    'image/vnd.microsoft.icon',
]);

date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Asia/Dubai');

ini_set('log_errors', '1');
ini_set('display_startup_errors', APP_DEBUG && APP_ENV !== 'production' ? '1' : '0');
ini_set('expose_php', '0');

if (APP_DEBUG && APP_ENV !== 'production') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header_remove('X-Powered-By');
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

    echo 'The website is temporarily unavailable. Please try again later.';
});
