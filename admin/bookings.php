<?php
/**
 * =============================================================================
 * MANIVERSE — Owner Salon Bookings Schedule & Workload (admin/bookings.php)
 * Implements Proposal UC07: manage appointment statuses and inspect daily
 * technician workload across the salon.
 * =============================================================================
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

require_admin(false);
$pdo    = db();
$notice = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $bid = (int) ($_POST['booking_id'] ?? 0);
    $st  = (string) ($_POST['status'] ?? 'Confirmed');
    if ($bid > 0 && in_array($st, ['Confirmed', 'Completed', 'Cancelled'], true)) {
        $upd = $pdo->prepare('UPDATE bookings SET status = :st WHERE booking_id = :id');
        $upd->execute([':st' => $st, ':id' => $bid]);
        audit_log('ADMIN_BOOKING_UPDATED', 'booking', $bid, 'Status -> ' . $st);
        $notice = 'Booking #' . $bid . ' marked as ' . $st . '.';
    }
}

$bookings = $pdo->query(
    'SELECT b.*, u.name AS customer_name, u.phone AS customer_phone, s.name AS service_name, s.price, t.name AS tech_name
     FROM bookings b
     INNER JOIN users u ON u.user_id = b.user_id
     INNER JOIN services s ON s.service_id = b.service_id
     INNER JOIN technicians t ON t.technician_id = b.technician_id
     ORDER BY b.starts_at DESC'
)->fetchAll();

$workload = $pdo->query(
    "SELECT t.name, COUNT(b.booking_id) AS upcoming_count
     FROM technicians t
     LEFT JOIN bookings b ON b.technician_id = t.technician_id AND b.status = 'Confirmed' AND b.starts_at >= NOW()
     GROUP BY t.technician_id
     ORDER BY upcoming_count DESC"
)->fetchAll();

$pageTitle  = 'Salon Bookings — Owner Console';
$activePage = 'admin';
$adminTab   = 'bookings';
require dirname(__DIR__) . '/src/views/header.php';
require dirname(__DIR__) . '/src/views/admin_nav.php';
?>

<section class="mv-container py-8 lg:py-12 space-y-6">
    <?php if ($notice !== ''): ?><div class="p-4 rounded-sm bg-[#eef7f2] border border-[#2d6a4f]/40 text-sm text-[#1b4332]"><?= e($notice) ?></div><?php endif; ?>

    <!-- Technician Workload Summary Strip -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <?php foreach ($workload as $wl): ?>
            <div class="bg-white border border-[#eadadd] rounded-sm p-4">
                <span class="text-xs uppercase tracking-wider text-[#644a52]"><?= e($wl['name']) ?></span>
                <p class="font-editorial text-3xl text-[#26131a] m-0"><?= (int) $wl['upcoming_count'] ?> <span class="text-sm font-sans text-[#644a52]">upcoming confirmed</span></p>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- All Bookings Table -->
    <div class="bg-white border border-[#eadadd] rounded-sm p-5 space-y-4">
        <h2 class="font-editorial text-2xl text-[#26131a] m-0">All Salon Appointments (<?= count($bookings) ?>)</h2>
        <?php if ($bookings === []): ?>
            <p class="text-sm text-[#644a52] m-0">No salon appointments booked yet.</p>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($bookings as $b): ?>
                    <form method="post" action="<?= e(url('admin/bookings.php')) ?>" class="border border-[#eadadd] rounded-sm p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <?= csrf_field() ?>
                        <input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>">
                        <div class="text-xs space-y-1">
                            <strong class="text-sm text-[#26131a]">#<?= (int) $b['booking_id'] ?> • <?= e($b['service_name']) ?> with <?= e($b['tech_name']) ?></strong>
                            <p class="m-0 text-[#b80f48] font-semibold"><?= e(date('D, d M Y • g:i A', strtotime($b['starts_at']))) ?> – <?= e(date('g:i A', strtotime($b['ends_at']))) ?></p>
                            <p class="m-0 text-[#644a52]">Client: <?= e($b['customer_name']) ?> <?= $b['customer_phone'] ? '• ' . e($b['customer_phone']) : '' ?> • <?= e(format_aud($b['price'])) ?></p>
                        </div>
                        <div class="flex items-center gap-2">
                            <select name="status" aria-label="Booking Status" class="min-h-[38px] px-2.5 text-xs border border-[#eadadd] rounded-sm bg-white">
                                <?php foreach (['Confirmed', 'Completed', 'Cancelled'] as $st): ?>
                                    <option value="<?= e($st) ?>" <?= $b['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="mv-btn mv-btn-dark !min-h-[38px] !px-4 !text-xs">Save</button>
                        </div>
                    </form>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require dirname(__DIR__) . '/src/views/footer.php'; ?>
