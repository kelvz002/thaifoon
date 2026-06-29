<?php

declare(strict_types=1);

require_once __DIR__ . '/app.php';

/**
 * Read database settings from environment variables first, then from constants
 * defined in app.php, then from safe local Docker defaults.
 */
function db_config(string $envKey, string $constantName, string $default): string
{
    $value = getenv($envKey);

    if ($value !== false && $value !== '') {
        return $value;
    }

    if (defined($constantName)) {
        return (string) constant($constantName);
    }

    return $default;
}

/**
 * Return a shared, secure PDO connection.
 *
 * Docker default values:
 * DB_HOST=mysql
 * DB_PORT=3306
 * DB_NAME=thaifoon_db
 * DB_USER=thaifoon_user
 * DB_PASS=thaifoon_pass
 *
 * For cPanel/live hosting, set the real values in app.php
 * or as environment variables.
 */
function database(): PDO
{
    static $connection = null;

    if ($connection instanceof PDO) {
        return $connection;
    }

    $host = db_config('DB_HOST', 'DB_HOST', 'mysql');
    $port = db_config('DB_PORT', 'DB_PORT', '3306');
    $name = db_config('DB_NAME', 'DB_NAME', 'thaifoon_db');
    $user = db_config('DB_USER', 'DB_USER', 'thaifoon_user');
    $pass = db_config('DB_PASS', 'DB_PASS', 'thaifoon_pass');
    $charset = db_config('DB_CHARSET', 'DB_CHARSET', 'utf8mb4');

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $host,
        $port,
        $name,
        $charset
    );

    try {
        $connection = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $exception) {
        error_log('Database connection failed: ' . $exception->getMessage());

        throw new RuntimeException(
            'Unable to connect to the database. Please check your database configuration.'
        );
    }

    return $connection;
}
