<?php
/**
 * DSC Reader - configuration.
 *
 * Every secret comes from a `.env` file next to this file (see .env.example) or from server environment variables.
 * Nothing secret is written in code: an earlier version had a database password here, which was public on GitHub.
 */

define('APP_ROOT', __DIR__);

function loadEnv(): array
{
    static $env = null;
    if ($env !== null) {
        return $env;
    }
    $env = [];
    $path = APP_ROOT . '/.env';
    if (is_file($path)) {
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                continue;
            }
            [$k, $v] = explode('=', $line, 2);
            $env[trim($k)] = trim(trim($v), "\"'");
        }
    }
    foreach (['DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD', 'DSC_ADMIN_PASSWORD_HASH'] as $k) {
        if (!isset($env[$k]) && getenv($k) !== false) {
            $env[$k] = getenv($k);
        }
    }
    return $env;
}

function envValue(string $key, ?string $default = null): ?string
{
    $env = loadEnv();
    return isset($env[$key]) && $env[$key] !== '' ? $env[$key] : $default;
}

/** PDO connection, or null when the settings are missing or wrong (callers show a generic message). */
function getDBConnection(): ?PDO
{
    $name = envValue('DB_DATABASE');
    $user = envValue('DB_USERNAME');
    if (!$name || !$user) {
        error_log('DSC Reader: DB_DATABASE / DB_USERNAME missing in .env');
        return null;
    }
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', envValue('DB_HOST', 'localhost'), envValue('DB_PORT', '3306'), $name);
    try {
        return new PDO($dsn, $user, (string) envValue('DB_PASSWORD', ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        error_log('DSC Reader: database connection failed: ' . $e->getMessage());
        return null;
    }
}

/** Standard API JSON response. */
function jsonResponse($success, $message, $data = null, $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data]);
    exit;
}
