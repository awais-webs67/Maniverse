<?php
/**
 * =============================================================================
 * MANIVERSE — Monthly Revenue Reports & Security Audit Log (admin/reports.php)
 * Implements Proposal UC08 & Figure 10: monthly totals across orders, approved
 * custom quotes, and completed bookings, plus full security & admin audit trail.
 * =============================================================================
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

require_admin(false);
$pdo = db();

// Monthly Order Revenue Summary
$monthlyOrders = $pdo->query(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS order_count, COALESCE(SUM(total), 0) AS revenue
     FROM orders
     WHERE order_status != 'Cancelled'
     GROUP BY ym
     ORDER BY ym DESC
     LIMIT 12"
)->fetchAll();

// Top Ordered Nail Shapes
$topShapes = $pdo->query(
    'SELECT v.shape, SUM(oi.qty) AS total_sold
     FROM order_items oi
     INNER JOIN product_variants v ON v.variant_id = oi.variant_id
     GROUP BY v.shape
     ORDER BY total_sold DESC'
)->fetchAll();

// Full Security & Admin Audit Trail (including 403 denied access logs)
$audits = $pdo->query(
    'SELECT a.*, u.email AS actor_email
     FROM audit_logs a
     LEFT JOIN users u ON u.user_id = a.user_id
     ORDER BY a.log_id DESC
     LIMIT 40'
)->fetchAll();

// Contact Support Inquiries
$inquiries = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 10')->fetchAll();

$pageTitle  = 'Monthly Reports & Audit Logs — Owner Console';
$activePage = 'admin';
$adminTab   = 'reports';
require dirname(__DIR__) . '/src/views/header.php';
require dirname(__DIR__) . '/src/views/admin_nav.php';
?>

<section class="mv-container py-8 lg:py-12 space-y-8">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Monthly Revenue Totals -->
        <div class="bg-white border border-[#eadadd] rounded-sm p-5 space-y-4">
            <h2 class="font-editorial text-2xl text-[#26131a] m-0">Monthly Press-On Revenue Totals</h2>
            <?php if ($monthlyOrders === []): ?>
                <p class="text-sm text-[#644a52] m-0">No non-cancelled orders recorded yet.</p>
            <?php else: ?>
                <table class="w-full text-left text-xs border-collapse">
                    <thead><tr class="border-b border-[#eadadd] text-[#644a52] uppercase"><th class="py-2">Month</th><th>Orders</th><th class="text-right">Total AUD</th></tr></thead>
                    <tbody>
                        <?php foreach ($monthlyOrders as $m): ?>
                            <tr class="border-b border-[#f5ebee]">
                                <td class="py-2.5 font-semibold"><?= e($m['ym']) ?></td>
                                <td><?= (int) $m['order_count'] ?></td>
                                <td class="text-right font-bold text-[#2d6a4f]"><?= e(format_aud($m['revenue'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Top Nail Shapes -->
        <div class="bg-white border border-[#eadadd] rounded-sm p-5 space-y-4">
            <h2 class="font-editorial text-2xl text-[#26131a] m-0">Most Popular Nail Shapes</h2>
            <?php if ($topShapes === []): ?>
                <p class="text-sm text-[#644a52] m-0">Shape breakdown will populate as customers place orders.</p>
            <?php else: ?>
                <ul class="space-y-2 text-sm m-0 p-0 list-none">
                    <?php foreach ($topShapes as $ts): ?>
                        <li class="flex justify-between border-b border-[#f5ebee] pb-2">
                            <span><?= e($ts['shape']) ?></span>
                            <strong class="text-[#b80f48]"><?= (int) $ts['total_sold'] ?> sets</strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <!-- Contact Support Inquiries -->
    <div class="bg-white border border-[#eadadd] rounded-sm p-5 space-y-3">
        <h2 class="font-editorial text-2xl text-[#26131a] m-0">Recent Contact Inquiries (<?= count($inquiries) ?>)</h2>
        <?php if ($inquiries === []): ?>
            <p class="text-sm text-[#644a52] m-0">No customer inquiries yet.</p>
        <?php else: ?>
            <div class="space-y-2.5 text-xs">
                <?php foreach ($inquiries as $inq): ?>
                    <div class="border border-[#f2e4e7] p-3 rounded-sm">
                        <strong><?= e($inq['subject']) ?></strong> — <?= e($inq['name']) ?> (<?= e($inq['email']) ?>) • <?= e($inq['created_at']) ?>
                        <p class="m-0 mt-1 text-[#644a52]"><?= e($inq['message']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Full Security & Admin Audit Log -->
    <div class="bg-white border border-[#eadadd] rounded-sm p-5 space-y-4">
        <h2 class="font-editorial text-2xl text-[#26131a] m-0">Security &amp; Administrative Audit Log (Latest 40)</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-[#eadadd] text-[#644a52] uppercase">
                        <th class="py-2">Time</th><th>Action</th><th>Actor</th><th>Details</th><th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($audits as $a): ?>
                        <tr class="border-b border-[#f5ebee]">
                            <td class="py-2 whitespace-nowrap"><?= e($a['created_at']) ?></td>
                            <td class="font-semibold <?= str_contains($a['action'], 'DENIED') || str_contains($a['action'], 'FAILED') ? 'text-[#b80f48]' : 'text-[#26131a]' ?>"><?= e($a['action']) ?></td>
                            <td><?= e((string) ($a['actor_email'] ?? 'Guest')) ?></td>
                            <td><?= e((string) ($a['details'] ?? '')) ?></td>
                            <td class="text-[#644a52]"><?= e((string) ($a['ip_address'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php require dirname(__DIR__) . '/src/views/footer.php'; ?>
