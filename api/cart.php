<?php
/**
 * =============================================================================
 * MANIVERSE — AJAX Shopping Cart Endpoint (/api/cart.php)
 * Handles live add, update, remove, coupon application, and DB-calculated totals.
 * =============================================================================
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/services/OrderService.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Allow GET to return current hydrated cart summary
if ($method === 'GET') {
    json_response(['ok' => true, 'cart' => get_cart_summary()]);
}

if ($method !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

$raw  = file_get_contents('php://input') ?: '';
$data = json_decode($raw, true);
if (!is_array($data)) {
    json_response(['ok' => false, 'error' => 'Invalid JSON payload.'], 400);
}

// Unified Security Gate: CSRF token check
$csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? '');
if (!verify_csrf(is_string($csrf) ? $csrf : '')) {
    json_response(['ok' => false, 'error' => 'Session expired. Please refresh the page.'], 403);
}

$action    = (string) ($data['action'] ?? '');
$variantId = (int) ($data['variant_id'] ?? 0);
$qty       = (int) ($data['qty'] ?? 1);

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$pdo = db();

switch ($action) {
    case 'add':
        if ($variantId <= 0 || $qty < 1) {
            json_response(['ok' => false, 'error' => 'Invalid nail variant or quantity.'], 422);
        }
        $stmt = $pdo->prepare('SELECT stock_qty FROM product_variants WHERE variant_id = :vid LIMIT 1');
        $stmt->execute([':vid' => $variantId]);
        $stock = $stmt->fetchColumn();
        if ($stock === false || (int) $stock <= 0) {
            json_response(['ok' => false, 'error' => 'This nail variant is currently out of stock.'], 409);
        }
        $newQty = min((int) $stock, ((int) ($_SESSION['cart'][$variantId] ?? 0)) + $qty);
        $_SESSION['cart'][$variantId] = $newQty;
        json_response(['ok' => true, 'message' => 'Added to your bag.', 'cart' => get_cart_summary()]);

    case 'update':
        if ($variantId <= 0) {
            json_response(['ok' => false, 'error' => 'Invalid variant ID.'], 422);
        }
        if ($qty <= 0) {
            unset($_SESSION['cart'][$variantId]);
        } else {
            $stmt = $pdo->prepare('SELECT stock_qty FROM product_variants WHERE variant_id = :vid LIMIT 1');
            $stmt->execute([':vid' => $variantId]);
            $stock = (int) ($stmt->fetchColumn() ?: 0);
            if ($stock <= 0) {
                unset($_SESSION['cart'][$variantId]);
                json_response(['ok' => false, 'error' => 'Variant is now out of stock and was removed.', 'cart' => get_cart_summary()], 409);
            }
            $_SESSION['cart'][$variantId] = min($stock, $qty);
        }
        json_response(['ok' => true, 'message' => 'Bag updated.', 'cart' => get_cart_summary()]);

    case 'remove':
        unset($_SESSION['cart'][$variantId]);
        json_response(['ok' => true, 'message' => 'Item removed from bag.', 'cart' => get_cart_summary()]);

    case 'coupon':
        $code = strtoupper(trim((string) ($data['code'] ?? '')));
        if ($code === '') {
            unset($_SESSION['coupon_code']);
            json_response(['ok' => true, 'message' => 'Coupon removed.', 'cart' => get_cart_summary('')]);
        }
        $summary = get_cart_summary($code);
        if ($summary['coupon_code'] !== null) {
            $_SESSION['coupon_code'] = $summary['coupon_code'];
            json_response(['ok' => true, 'message' => $summary['coupon_message'], 'cart' => $summary]);
        }
        unset($_SESSION['coupon_code']);
        json_response(['ok' => false, 'error' => $summary['coupon_message'] ?: 'Invalid coupon.', 'cart' => get_cart_summary('')], 422);

    default:
        json_response(['ok' => false, 'error' => 'Unsupported cart action.'], 400);
}
