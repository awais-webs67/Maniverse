<?php
/**
 * =============================================================================
 * MANIVERSE — Unified Security Gate (Proposal Figure 4 & Section 10)
 * Centralizes session hardening, HTML escaping, CSRF verification, role-based
 * access control (with 403 logging), and audit trail recording.
 * =============================================================================
 */

declare(strict_types=1);

/**
 * Starts a hardened PHP session with strict cookie security attributes.
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,  // Blocks client-side JS from reading session cookie
        'samesite' => 'Lax', // Mitigates cross-site request forgery
    ]);

    ini_set('session.use_strict_mode', '1');
    session_start();
}

/**
 * Escapes untrusted text safely for HTML output (XSS prevention).
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Returns or lazily creates the per-session cryptographic CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Renders a ready-to-use hidden CSRF input field inside HTML forms.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verifies an incoming CSRF token using timing-safe comparison.
 */
function verify_csrf(?string $token): bool
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sessionToken) || $sessionToken === '' || !is_string($token)) {
        return false;
    }
    return hash_equals($sessionToken, $token);
}

/**
 * Returns the currently signed-in user summary array, or null for guests.
 */
function current_user(): ?array
{
    $user = $_SESSION['user'] ?? null;
    return is_array($user) && isset($user['user_id'], $user['role']) ? $user : null;
}

/**
 * Records security or administrative actions into audit_logs (Proposal Fig 10).
 */
function audit_log(string $action, ?string $entityType = null, ?int $entityId = null, ?string $details = null): void
{
    $pdo = db_try();
    if (!$pdo instanceof PDO) {
        return;
    }

    $user = current_user();
    $ip   = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address)
             VALUES (:user_id, :action, :entity_type, :entity_id, :details, :ip_address)'
        );
        $stmt->execute([
            ':user_id'     => $user['user_id'] ?? null,
            ':action'      => $action,
            ':entity_type' => $entityType,
            ':entity_id'   => $entityId,
            ':details'     => $details,
            ':ip_address'  => $ip,
        ]);
    } catch (Throwable $e) {
        // Never break a user response if audit logging encounters a transient error
    }
}

/**
 * Guards customer-only pages and JSON endpoints.
 */
function require_login(bool $isJson = false): array
{
    $user = current_user();
    if ($user !== null) {
        return $user;
    }

    if ($isJson) {
        json_response(['ok' => false, 'error' => 'Please sign in to continue.'], 401);
    }

    $next = urlencode($_SERVER['REQUEST_URI'] ?? '');
    header('Location: ' . url('login.php?next=' . $next));
    exit;
}

/**
 * Guards owner-only admin routes; responds with HTTP 403 and logs unauthorized access.
 */
function require_admin(bool $isJson = false): array
{
    $user = require_login($isJson);

    if (($user['role'] ?? '') !== 'admin') {
        audit_log(
            'ADMIN_ACCESS_DENIED',
            'route',
            null,
            'Non-admin user attempted to access ' . ($_SERVER['REQUEST_URI'] ?? 'unknown')
        );

        if ($isJson) {
            json_response(['ok' => false, 'error' => 'Forbidden: administrator access required.'], 403);
        }

        http_response_code(403);
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>403 Forbidden — MANIVERSE</title></head>';
        echo '<body style="font-family:system-ui,sans-serif;padding:3rem;text-align:center;">';
        echo '<h1>403 — Access Denied</h1><p>This area is restricted to the MANIVERSE owner account.</p>';
        echo '<p><a href="' . e(url('index.php')) . '">Return to MANIVERSE Home</a></p></body></html>';
        exit;
    }

    return $user;
}

/**
 * Emits a clean JSON response with proper headers and terminates execution.
 */
function json_response(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
