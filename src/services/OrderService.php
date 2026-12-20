<?php
/**
 * =============================================================================
 * MANIVERSE — Order & Cart Transactional Service (src/services/OrderService.php)
 * Implements Proposal Figure 7:
 *  - Server-side price & coupon recalculation from MySQL (never trusts client)
 *  - Single InnoDB transaction locking variant rows (SELECT ... FOR UPDATE)
 *  - Guaranteed stock floor >= 0 and historical unit_price preservation
 * =============================================================================
 */

declare(strict_types=1);

/**
 * Validates an optional coupon code against active DB records and subtotal.
 *
 * @return array{valid:bool, code:?string, discount:float, message:string}
 */
function evaluate_coupon(?string $code, float $subtotal): array
{
    $clean = strtoupper(trim((string) $code));
    if ($clean === '') {
        return ['valid' => false, 'code' => null, 'discount' => 0.0, 'message' => ''];
    }

    $pdo = db();
    $stmt = $pdo->prepare(
        'SELECT code, discount_type, discount_value, min_order, expires_at
         FROM coupons
         WHERE code = :code AND active = 1
         LIMIT 1'
    );
    $stmt->execute([':code' => $clean]);
    $coupon = $stmt->fetch();

    if (!$coupon) {
        return ['valid' => false, 'code' => null, 'discount' => 0.0, 'message' => 'Coupon code not found or inactive.'];
    }

    // Check expiration date when configured
    if (!empty($coupon['expires_at']) && $coupon['expires_at'] < date('Y-m-d')) {
        return ['valid' => false, 'code' => null, 'discount' => 0.0, 'message' => 'This coupon has expired.'];
    }

    $minOrder = (float) $coupon['min_order'];
    if ($subtotal < $minOrder) {
        return [
            'valid'    => false,
            'code'     => null,
            'discount' => 0.0,
            'message'  => sprintf('Minimum order of %s required for %s.', format_aud($minOrder), $clean),
        ];
    }

    $discount = $coupon['discount_type'] === 'percent'
        ? round($subtotal * ((float) $coupon['discount_value'] / 100.0), 2)
        : min($subtotal, (float) $coupon['discount_value']);

    return [
        'valid'    => true,
        'code'     => $coupon['code'],
        'discount' => $discount,
        'message'  => sprintf('Coupon %s applied (-%s).', $coupon['code'], format_aud($discount)),
    ];
}

/**
 * Hydrates the current session cart from live MySQL product_variants records.
 *
 * @return array{items:array<int,array<string,mixed>>, subtotal:float, delivery_fee:float, discount:float, coupon_code:?string, coupon_message:string, total:float, count:int}
 */
function get_cart_summary(?string $couponOverride = null): array
{
    $rawCart = $_SESSION['cart'] ?? [];
    if (!is_array($rawCart) || $rawCart === []) {
        return [
            'items'          => [],
            'subtotal'       => 0.0,
            'delivery_fee'   => 0.0,
            'discount'       => 0.0,
            'coupon_code'    => null,
            'coupon_message' => '',
            'total'          => 0.0,
            'count'          => 0,
        ];
    }

    // Collect sanitized positive variant IDs
    $variantIds = [];
    foreach ($rawCart as $vid => $qty) {
        $id = (int) $vid;
        if ($id > 0 && (int) $qty > 0) {
            $variantIds[] = $id;
        }
    }

    if ($variantIds === []) {
        return [
            'items' => [], 'subtotal' => 0.0, 'delivery_fee' => 0.0,
            'discount' => 0.0, 'coupon_code' => null, 'coupon_message' => '',
            'total' => 0.0, 'count' => 0,
        ];
    }

    $pdo = db();
    $placeholders = implode(',', array_fill(0, count($variantIds), '?'));
    $sql = "
        SELECT
            v.variant_id, v.product_id, v.shape, v.size, v.length, v.colour, v.colour_hex, v.finish, v.price, v.stock_qty,
            p.name AS product_name, p.slug, p.image
        FROM product_variants v
        INNER JOIN products p ON p.product_id = v.product_id
        WHERE v.variant_id IN ({$placeholders}) AND p.active = 1
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($variantIds);
    $rows = $stmt->fetchAll();

    $items    = [];
    $subtotal = 0.0;
    $count    = 0;

    foreach ($rows as $row) {
        $vid      = (int) $row['variant_id'];
        $qty      = max(1, (int) ($rawCart[$vid] ?? 1));
        $unit     = (float) $row['price'];
        $line     = round($unit * $qty, 2);
        $subtotal += $line;
        $count    += $qty;

        $items[] = [
            'variant_id'   => $vid,
            'product_id'   => (int) $row['product_id'],
            'product_name' => $row['product_name'],
            'slug'         => $row['slug'],
            'image'        => $row['image'],
            'shape'        => $row['shape'],
            'size'         => $row['size'],
            'length'       => $row['length'],
            'colour'       => $row['colour'],
            'colour_hex'   => $row['colour_hex'],
            'finish'       => $row['finish'],
            'unit_price'   => $unit,
            'stock_qty'    => (int) $row['stock_qty'],
            'qty'          => $qty,
            'line_total'   => $line,
            'in_stock'     => ((int) $row['stock_qty'] >= $qty),
        ];
    }

    $subtotal    = round($subtotal, 2);
    $deliveryFee = $subtotal > 0 ? APP_DELIVERY_FEE : 0.0;

    // Evaluate active session coupon or override
    $activeCode = $couponOverride !== null ? $couponOverride : ($_SESSION['coupon_code'] ?? null);
    $couponEval = evaluate_coupon($activeCode, $subtotal);
    $discount   = $couponEval['valid'] ? $couponEval['discount'] : 0.0;
    $total      = max(0.0, round($subtotal - $discount + $deliveryFee, 2));

    return [
        'items'          => $items,
        'subtotal'       => $subtotal,
        'delivery_fee'   => $deliveryFee,
        'discount'       => $discount,
        'coupon_code'    => $couponEval['valid'] ? $couponEval['code'] : null,
        'coupon_message' => $couponEval['message'],
        'total'          => $total,
        'count'          => $count,
    ];
}

/**
 * Executes an atomic InnoDB checkout transaction (Proposal Figure 7).
 * Locks variant rows in deterministic ID order to prevent deadlocks and stock < 0.
 *
 * @return array{ok:bool, order_id?:int, total?:float, error?:string}
 */
function place_order(int $userId, string $address, string $paymentMethod, ?string $couponCode = null): array
{
    $allowedMethods = ['Cash on Delivery', 'Bank Transfer', 'Pay In-Salon'];
    if (!in_array($paymentMethod, $allowedMethods, true)) {
        return ['ok' => false, 'error' => 'Please select a valid offline payment method.'];
    }

    $cleanAddress = trim($address);
    if (mb_strlen($cleanAddress) < 8) {
        return ['ok' => false, 'error' => 'Please enter your complete delivery or pickup address.'];
    }

    $rawCart = $_SESSION['cart'] ?? [];
    if (!is_array($rawCart) || $rawCart === []) {
        return ['ok' => false, 'error' => 'Your shopping bag is currently empty.'];
    }

    // Sort variant IDs ascending to guarantee deadlock-free InnoDB row locking
    $cartItems = [];
    foreach ($rawCart as $vid => $qty) {
        $id = (int) $vid;
        $q  = (int) $qty;
        if ($id > 0 && $q > 0) {
            $cartItems[$id] = $q;
        }
    }
    ksort($cartItems);

    if ($cartItems === []) {
        return ['ok' => false, 'error' => 'Your shopping bag has no valid items.'];
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();

        // 1. Lock every ordered product_variant row inside the transaction
        $ids          = array_keys($cartItems);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $lockSql      = "
            SELECT v.variant_id, v.price, v.stock_qty, v.shape, v.colour, p.name AS product_name
            FROM product_variants v
            INNER JOIN products p ON p.product_id = v.product_id
            WHERE v.variant_id IN ({$placeholders}) AND p.active = 1
            ORDER BY v.variant_id ASC
            FOR UPDATE
        ";
        $lockStmt = $pdo->prepare($lockSql);
        $lockStmt->execute($ids);
        $lockedRows = $lockStmt->fetchAll();

        // Index locked variants by ID for quick lookup
        $byId = [];
        foreach ($lockedRows as $row) {
            $byId[(int) $row['variant_id']] = $row;
        }

        // 2. Verify stock availability & recalculate exact subtotal from DB
        $subtotal = 0.0;
        foreach ($cartItems as $vid => $qty) {
            if (!isset($byId[$vid])) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'One of the items in your bag is no longer available. Please review your bag.'];
            }
            $variant = $byId[$vid];
            if ((int) $variant['stock_qty'] < $qty) {
                $pdo->rollBack();
                return [
                    'ok'    => false,
                    'error' => sprintf(
                        'Insufficient stock for %s (%s, %s). Only %d left in stock.',
                        $variant['product_name'],
                        $variant['colour'],
                        $variant['shape'],
                        (int) $variant['stock_qty']
                    ),
                ];
            }
            $subtotal += round((float) $variant['price'] * $qty, 2);
        }

        $subtotal    = round($subtotal, 2);
        $deliveryFee = ($paymentMethod === 'Pay In-Salon') ? 0.00 : APP_DELIVERY_FEE;
        $couponEval  = evaluate_coupon($couponCode ?? ($_SESSION['coupon_code'] ?? null), $subtotal);
        $discount    = $couponEval['valid'] ? $couponEval['discount'] : 0.00;
        $appliedCode = $couponEval['valid'] ? $couponEval['code'] : null;
        $total       = max(0.00, round($subtotal - $discount + $deliveryFee, 2));

        // 3. Insert order header with offline payment_status = 'Unpaid'
        $orderStmt = $pdo->prepare(
            'INSERT INTO orders (user_id, address, delivery_fee, coupon_code, discount_amount, payment_method, payment_status, order_status, total)
             VALUES (:user_id, :address, :delivery_fee, :coupon_code, :discount_amount, :payment_method, \'Unpaid\', \'Pending\', :total)'
        );
        $orderStmt->execute([
            ':user_id'         => $userId,
            ':address'         => $cleanAddress,
            ':delivery_fee'    => $deliveryFee,
            ':coupon_code'     => $appliedCode,
            ':discount_amount' => $discount,
            ':payment_method'  => $paymentMethod,
            ':total'           => $total,
        ]);
        $orderId = (int) $pdo->lastInsertId();

        // 4. Insert historical order_items (unit_price locked) & decrement stock atomically
        $itemStmt  = $pdo->prepare(
            'INSERT INTO order_items (order_id, variant_id, qty, unit_price)
             VALUES (:order_id, :variant_id, :qty, :unit_price)'
        );
        $stockStmt = $pdo->prepare(
            'UPDATE product_variants
             SET stock_qty = stock_qty - :qty
             WHERE variant_id = :variant_id AND stock_qty >= :qty_check'
        );

        foreach ($cartItems as $vid => $qty) {
            $unitPrice = (float) $byId[$vid]['price'];
            $itemStmt->execute([
                ':order_id'   => $orderId,
                ':variant_id' => $vid,
                ':qty'        => $qty,
                ':unit_price' => $unitPrice,
            ]);

            $stockStmt->execute([
                ':qty'        => $qty,
                ':variant_id' => $vid,
                ':qty_check'  => $qty,
            ]);
            if ($stockStmt->rowCount() !== 1) {
                // Defensive safety guard: never allow stock to underflow
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Stock changed during checkout. Please review your bag and try again.'];
            }
        }

        $pdo->commit();

        // Clear bag and coupon after durable commit
        unset($_SESSION['cart'], $_SESSION['coupon_code']);
        audit_log('ORDER_PLACED', 'order', $orderId, sprintf('Total %s via %s', format_aud($total), $paymentMethod));

        return ['ok' => true, 'order_id' => $orderId, 'total' => $total];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'error' => 'Checkout could not be completed right now. Please try again.'];
    }
}
