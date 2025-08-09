<?php

declare(strict_types=1);

// Start session early for auth and CSRF
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Base paths
$BASE_PATH = dirname(__DIR__);
$DATA_PATH = $BASE_PATH . '/data';
$UPLOADS_PATH = $BASE_PATH . '/uploads';
$LOGS_PATH = $BASE_PATH . '/logs';

// Ensure directories exist
foreach ([$DATA_PATH, $UPLOADS_PATH, $LOGS_PATH] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

// Simple .env loader (no Composer)
$ENV_PATH = $BASE_PATH . '/.env';
if (file_exists($ENV_PATH) && is_readable($ENV_PATH)) {
    $lines = file($ENV_PATH, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#')) {
            continue;
        }
        $parts = explode('=', $line, 2);
        if (count($parts) === 2) {
            [$k, $v] = $parts;
            $k = trim($k);
            $v = trim($v);
            if ($v !== '' && $v[0] === '"' && substr($v, -1) === '"') {
                $v = substr($v, 1, -1);
            }
            $_ENV[$k] = $v;
        }
    }
}

// Env helper
function env(string $key, ?string $default = null): ?string {
    return $_ENV[$key] ?? getenv($key) ?: $default;
}

// App settings
date_default_timezone_set(env('APP_TIMEZONE', 'UTC') ?? 'UTC');
ini_set('log_errors', '1');
ini_set('error_log', $LOGS_PATH . '/php-error.log');

// Expose paths for includes
$GLOBALS['APP_BASE_PATH'] = $BASE_PATH;
$GLOBALS['APP_DATA_PATH'] = $DATA_PATH;
$GLOBALS['APP_UPLOADS_PATH'] = $UPLOADS_PATH;
$GLOBALS['APP_LOGS_PATH'] = $LOGS_PATH;