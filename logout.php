<?php
/**
 * =============================================================================
 * MANIVERSE — Session Logout Handler (logout.php)
 * Clears authenticated session cleanly and returns to the Home Page.
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

if ($u = current_user()) {
    audit_log('LOGOUT', 'user', (int) $u['user_id'], 'Signed out');
}

// Clear session data & expire cookie safely
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

header('Location: ' . url('index.php'));
exit;
