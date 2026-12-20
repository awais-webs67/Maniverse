<?php
/**
 * =============================================================================
 * MANIVERSE — Customer Custom Quote Decision Endpoint (/api/quote_action.php)
 * Allows an authenticated customer to Approve a studio quote (unlocking
 * production) or Request Design Changes on their own private custom request.
 * =============================================================================
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/services/CustomRequestService.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

$user = require_login(true);

$raw  = file_get_contents('php://input') ?: '';
$data = json_decode($raw, true);
if (!is_array($data)) {
    json_response(['ok' => false, 'error' => 'Invalid JSON payload.'], 400);
}

$csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? '');
if (!verify_csrf(is_string($csrf) ? $csrf : '')) {
    json_response(['ok' => false, 'error' => 'Invalid CSRF token. Please refresh.'], 403);
}

$requestId = (int) ($data['request_id'] ?? 0);
$decision  = (string) ($data['decision'] ?? '');
$note      = (string) ($data['note'] ?? '');

$result = customer_quote_decision($requestId, (int) $user['user_id'], $decision, $note);
json_response($result, $result['ok'] ? 200 : 422);
