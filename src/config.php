<?php
/**
 * =============================================================================
 * MANIVERSE — Application Configuration
 * Loads optional .env overrides, database settings, and private storage paths.
 * =============================================================================
 */

declare(strict_types=1);

// -----------------------------------------------------------------------------
// Optional .env loader (reads key=value pairs without requiring Composer)
// -----------------------------------------------------------------------------
$envPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
if (is_file($envPath) && is_readable($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $line) {
        $trimmed = trim($line);
        // Skip comments or malformed lines lacking '='
        if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
            continue;
        }
        [$key, $val] = explode('=', $trimmed, 2);
        $key = trim($key);
        $val = trim($val, " \t\n\r\0\x0B\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv("{$key}={$val}");
            $_ENV[$key] = $val;
        }
    }
}

// Helper to fetch an environment variable with a clean fallback default
if (!function_exists('env_val')) {
    function env_val(string $key, string $default = ''): string
    {
        $value = getenv($key);
        return ($value !== false && $value !== '') ? $value : $default;
    }
}

// -----------------------------------------------------------------------------
// Core Application & Database Settings (XAMPP MySQL/MariaDB Defaults)
// -----------------------------------------------------------------------------
define('APP_NAME', 'MANIVERSE');
define('APP_TAGLINE', 'Your Nails, Your Universe');
define('APP_CURRENCY', 'A$');
define('APP_DELIVERY_FEE', 8.00);

define('DB_HOST', env_val('DB_HOST', '127.0.0.1'));
define('DB_PORT', env_val('DB_PORT', '3306'));
define('DB_NAME', env_val('DB_NAME', 'maniverse'));
define('DB_USER', env_val('DB_USER', 'root'));
define('DB_PASS', env_val('DB_PASS', ''));

// -----------------------------------------------------------------------------
// Private Upload Directory (Strictly Outside the Public Web Root — Figure 4)
// Stored at C:\xampp\htdocs\maniverse_storage\uploads on XAMPP.
// -----------------------------------------------------------------------------
define(
    'PRIVATE_UPLOAD_DIR',
    env_val('PRIVATE_UPLOAD_DIR', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'maniverse_storage' . DIRECTORY_SEPARATOR . 'uploads')
);

// -----------------------------------------------------------------------------
// Optional External AI API Key (Built-in DB Concierge works without any key)
// -----------------------------------------------------------------------------
define('AI_API_KEY', env_val('AI_API_KEY', ''));
define('AI_API_PROVIDER', env_val('AI_API_PROVIDER', 'gemini'));
