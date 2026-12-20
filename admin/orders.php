<?php
/**
 * =============================================================================
 * MANIVERSE — Owner Orders & Offline Payment Manager (admin/orders.php)
 * Implements Proposal UC07: updates order_status and offline payment_status
 * (Unpaid -> Paid) inside a verified CSRF + audit-logged transaction.
 * =============================================================================
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

require_admin(false);
$pdo    = db();
$notice = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $oid    = (int) ($_POST['order_id'] ?? 0);
    $paySt  = (string) ($_POST['payment_status'] ?? 'Unpaid');
    $ordSt  = (string) ($_POST['order_status'] ?? 'Pending');

    if ($oid > 0 && in_array($paySt, ['Unpaid', 'Paid'], true) && in_array($ordSt, ['Pending', 'Processing', 'Ready', 'Completed', 'Cancelled'], true)) {
        $upd = $pdo->prepare('UPDATE orders SET payment_status = :ps, order_status = :os WHERE order_id = :id');
        $upd->execute([':ps' => $paySt, ':os' => $ordSt, ':id' => $oid]);
        audit_log('ADMIN_ORDER_UPDATED', 'order', $oid, sprintf('Payment=%s, Status=%s', $paySt, $ordSt));
        $notice = 'Order #' . $oid . ' updated.';
    }
}

$orders = $pdo->query(
    'SELECT o.*, u.name AS customer_name, u.email AS customer_email
     FROM orders o
     INNER JOIN users u ON u.user_id = o.user_id
     ORDER BY o.created_at DESC'
)->fetchAll();

$pageTitle  = 'Orders — Owner Console';
$activePage = 'admin';
$adminTab   = 'orders';
require dirname(__DIR__) . '/src/views/header.php';
require dirname(__DIR__) . '/src/views/admin_nav.php';
?>

<section class="mv-container py-8 lg:py-12 space-y-6">
    <?php if ($notice !== ''): ?><div class="p-4 rounded-sm bg-[#eef7f2] border border-[#2d6a4f]/40 text-sm text-[#1b4332]"><?= e($notice) ?></div><?php endif; ?>

    <div class="bg-white border border-[#eadadd] rounded-sm p-5 space-y-4">
        <h2 class="font-editorial text-2xl text-[#26131a] m-0">Customer Press-On Orders (<?= count($orders) ?>)</h2>
        <?php if ($orders === []): ?>
            <p class="text-sm text-[#644a52] m-0">No orders placed yet.</p>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($orders as $o): ?>
                    <form method="post" action="<?= e(url('admin/orders.php')) ?>" class="border border-[#eadadd] rounded-sm p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <?= csrf_field() ?>
                        <input type="hidden" name="order_id" value="<?= (int) $o['order_id'] ?>">
                        <div class="text-xs space-y-1">
                            <strong class="text-sm text-[#26131a]">Order #<?= (int) $o['order_id'] ?> — <?= e($o['customer_name']) ?></strong>
                            <span class="text-[#644a52] ml-1">(<?= e($o['customer_email']) ?>)</span>
                            <p class="m-0 text-[#644a52]">Method: <strong><?= e($o['payment_method']) ?></strong> • Total: <strong class="text-[#b80f48]"><?= e(format_aud($o['total'])) ?></strong> • <?= e($o['created_at']) ?></p>
                            <p class="m-0 text-[#644a52]">Address: <?= e($o['address']) ?></p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <select name="payment_status" aria-label="Payment Status" class="min-h-[40px] px-2.5 text-xs border border-[#eadadd] rounded-sm bg-white">
                                <option value="Unpaid" <?= $o['payment_status'] === 'Unpaid' ? 'selected' : '' ?>>Unpaid</option>
                                <option value="Paid" <?= $o['payment_status'] === 'Paid' ? 'selected' : '' ?>>Paid</option>
                            </select>
                            <select name="order_status" aria-label="Order Status" class="min-h-[40px] px-2.5 text-xs border border-[#eadadd] rounded-sm bg-white">
                                <?php foreach (['Pending', 'Processing', 'Ready', 'Completed', 'Cancelled'] as $st): ?>
                                    <option value="<?= e($st) ?>" <?= $o['order_status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="mv-btn mv-btn-dark !min-h-[40px] !px-4 !text-xs">Update</button>
                        </div>
                    </form>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require dirname(__DIR__) . '/src/views/footer.php'; ?>
