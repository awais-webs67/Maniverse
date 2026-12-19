<?php
/**
 * =============================================================================
 * MANIVERSE — Application Bootstrap
 * Single entry point included by every page and API endpoint. Initializes
 * config, DB layer, security gate, session, and URL/formatting helpers.
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';

// Initialize hardened session on every request
start_secure_session();

// Send baseline security headers on all PHP responses
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

/**
 * Detects the application's base web path dynamically so links work identically
 * under XAMPP (/Maniverse) and PHP's built-in server (/).
 */
function base_url_prefix(): string
{
    static $prefix = null;
    if ($prefix !== null) {
        return $prefix;
    }

    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');

    // Normalize dirname() output on Windows (where dirname('/index.php') returns '\')
    $rawDir = str_replace('\\', '/', dirname($scriptName));

    // Strip known subdirectory prefixes (/admin/, /api/) to resolve project root
    $dir = preg_replace('#/(admin|api)(/.*)?$#', '', $rawDir) ?? '';
    $dir = rtrim($dir, '/');
    $prefix = ($dir === '' || $dir === '.') ? '' : $dir;

    return $prefix;
}

/**
 * Builds an absolute-path URL relative to the MANIVERSE web root.
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return base_url_prefix() . '/' . $clean;
}

/**
 * Builds a clean URL for static assets inside /assets/.
 */
function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/**
 * Formats a numeric price cleanly in Australian Dollars (e.g., A$38.00).
 */
function format_aud(float|int|string $amount): string
{
    $num = (float) $amount;
    // Drop trailing .00 on whole-dollar prices for refined luxury typography
    $formatted = fmod($num, 1.0) === 0.0
        ? number_format($num, 0)
        : number_format($num, 2);

    return APP_CURRENCY . $formatted;
}

/**
 * Returns the total item quantity currently stored in the session cart.
 */
function cart_count(): int
{
    $cart = $_SESSION['cart'] ?? [];
    if (!is_array($cart)) {
        return 0;
    }

    $total = 0;
    foreach ($cart as $qty) {
        $total += max(0, (int) $qty);
    }
    return $total;
}
