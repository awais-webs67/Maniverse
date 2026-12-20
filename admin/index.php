<?php
/**
 * =============================================================================
 * MANIVERSE — Owner Admin Dashboard (admin/index.php)
 * Implements Proposal UC08 & Figure 10: displays accurate live KPIs (open
 * custom requests, daily bookings, pending orders, monthly totals, low stock).
 * =============================================================================
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

// Strict owner-only gate (returns HTTP 403 + logs attempt for non-admin users)
require_admin(false);

$pdo = db();

// Compute accurate dashboard counts directly from InnoDB tables
$openCustomCount = (int) $pdo->query("SELECT COUNT(*) FROM custom_requests WHERE quote_status IN ('Submitted', 'Quoted', 'Revision Requested')")->fetchColumn();
$todayBookings   = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE DATE(starts_at) = CURDATE() AND status != 'Cancelled'")->fetchColumn();
$upcomingBooks   = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE starts_at >= NOW() AND status = 'Confirmed'")->fetchColumn();
$pendingOrders   = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE order_status IN ('Pending', 'Processing')")->fetchColumn();
$monthlyOrderRev = (float) $pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE order_status != 'Cancelled' AND YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())")->fetchColumn();
$monthlyQuoteRev = (float) $pdo->query("SELECT COALESCE(SUM(quote_amount), 0) FROM custom_requests WHERE quote_status = 'Approved' AND YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())")->fetchColumn();
$lowStockRows    = $pdo->query('SELECT v.variant_id, p.name, v.colour, v.shape, v.size, v.stock_qty FROM product_variants v INNER JOIN products p ON p.product_id = v.product_id WHERE v.stock_qty <= 10 ORDER BY v.stock_qty ASC LIMIT 6')->fetchAll();
$recentAudits    = $pdo->query('SELECT a.action, a.entity_type, a.details, a.created_at, u.name AS actor_name FROM audit_logs a LEFT JOIN users u ON u.user_id = a.user_id ORDER BY a.log_id DESC LIMIT 8')->fetchAll();

$pageTitle  = 'Owner Dashboard — MANIVERSE';
$activePage = 'admin';
$adminTab   = 'dashboard';
require dirname(__DIR__) . '/src/views/header.php';
require dirname(__DIR__) . '/src/views/admin_nav.php';
?>

<section class="mv-container py-8 lg:py-12 space-y-8">
    <!-- 4-Card KPI Overview Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="<?= e(url('admin/custom-requests.php')) ?>" class="bg-white border border-[#eadadd] rounded-sm p-5 hover:border-[#b80f48] transition-colors">
            <span class="text-xs font-semibold uppercase tracking-wider text-[#644a52]">Open Custom Requests</span>
            <p class="font-editorial text-4xl text-[#b80f48] m-0 mt-1"><?= $openCustomCount ?></p>
            <span class="text-xs text-[#644a52]">Awaiting quote or approval →</span>
        </a>

        <a href="<?= e(url('admin/bookings.php')) ?>" class="bg-white border border-[#eadadd] rounded-sm p-5 hover:border-[#b80f48] transition-colors">
            <span class="text-xs font-semibold uppercase tracking-wider text-[#644a52]">Daily / Upcoming Bookings</span>
            <p class="font-editorial text-4xl text-[#26131a] m-0 mt-1"><?= $todayBookings ?> <span class="text-lg text-[#644a52]">/ <?= $upcomingBooks ?></span></p>
            <span class="text-xs text-[#644a52]">Today / Confirmed upcoming →</span>
        </a>

        <a href="<?= e(url('admin/orders.php')) ?>" class="bg-white border border-[#eadadd] rounded-sm p-5 hover:border-[#b80f48] transition-colors">
            <span class="text-xs font-semibold uppercase tracking-wider text-[#644a52]">Pending Press-On Orders</span>
            <p class="font-editorial text-4xl text-[#26131a] m-0 mt-1"><?= $pendingOrders ?></p>
            <span class="text-xs text-[#644a52]">Manage offline payment &amp; dispatch →</span>
        </a>

        <a href="<?= e(url('admin/reports.php')) ?>" class="bg-white border border-[#eadadd] rounded-sm p-5 hover:border-[#b80f48] transition-colors">
            <span class="text-xs font-semibold uppercase tracking-wider text-[#644a52]">Monthly Revenue (<?= date('M Y') ?>)</span>
            <p class="font-editorial text-4xl text-[#2d6a4f] m-0 mt-1 tabular-nums"><?= e(format_aud($monthlyOrderRev + $monthlyQuoteRev)) ?></p>
            <span class="text-xs text-[#644a52]">Orders + approved custom quotes →</span>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Low Stock Inventory Alerts -->
        <div class="bg-white border border-[#eadadd] rounded-sm p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-[#f2e4e7] pb-3">
                <h2 class="font-editorial text-2xl text-[#26131a] m-0">Low-Stock Variant Alerts</h2>
                <a href="<?= e(url('admin/products.php')) ?>" class="text-xs font-semibold text-[#b80f48] underline">Manage Stock</a>
            </div>
            <?php if ($lowStockRows === []): ?>
                <p class="text-sm text-[#644a52] m-0">All press-on variants are comfortably stocked.</p>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead><tr class="border-b border-[#eadadd] text-[#644a52] uppercase"><th class="py-2">Product</th><th>Variant</th><th class="text-right">Stock</th></tr></thead>
                        <tbody>
                            <?php foreach ($lowStockRows as $ls): ?>
                                <tr class="border-b border-[#f5ebee]">
                                    <td class="py-2.5 font-semibold"><?= e($ls['name']) ?></td>
                                    <td><?= e($ls['colour'] . ' • ' . $ls['shape'] . ' (' . $ls['size'] . ')') ?></td>
                                    <td class="text-right font-bold <?= (int) $ls['stock_qty'] <= 5 ? 'text-[#b80f48]' : 'text-[#26131a]' ?>"><?= (int) $ls['stock_qty'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recent Security & Admin Audit Log -->
        <div class="bg-white border border-[#eadadd] rounded-sm p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-[#f2e4e7] pb-3">
                <h2 class="font-editorial text-2xl text-[#26131a] m-0">Recent Audit Trail</h2>
                <a href="<?= e(url('admin/reports.php')) ?>" class="text-xs font-semibold text-[#b80f48] underline">Full Logs</a>
            </div>
            <?php if ($recentAudits === []): ?>
                <p class="text-sm text-[#644a52] m-0">No audit entries logged yet.</p>
            <?php else: ?>
                <ul class="space-y-2.5 text-xs m-0 p-0 list-none">
                    <?php foreach ($recentAudits as $log): ?>
                        <li class="border-b border-[#f5ebee] pb-2 flex justify-between gap-3">
                            <div>
                                <strong class="text-[#26131a]"><?= e($log['action']) ?></strong>
                                <span class="text-[#644a52]"> — <?= e((string) ($log['details'] ?? '')) ?></span>
                            </div>
                            <span class="text-[#644a52] whitespace-nowrap"><?= e(substr((string) $log['created_at'], 5, 11)) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require dirname(__DIR__) . '/src/views/footer.php'; ?>
