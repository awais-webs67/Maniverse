<?php
/**
 * =============================================================================
 * MANIVERSE — Owner Salon Services, Technicians, Hours & Leaves (admin/services.php)
 * Implements Proposal UC06 + Should-Scope Technician Leave Blocks.
 * =============================================================================
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

require_admin(false);
$pdo    = db();
$notice = '';
$error  = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        $act = (string) ($_POST['action'] ?? '');

        if ($act === 'update_service') {
            $sid   = (int) ($_POST['service_id'] ?? 0);
            $dur   = max(15, (int) ($_POST['duration_min'] ?? 60));
            $price = max(1.0, (float) ($_POST['price'] ?? 50.0));
            $stmt  = $pdo->prepare('UPDATE services SET duration_min = :d, price = :p WHERE service_id = :id');
            $stmt->execute([':d' => $dur, ':p' => $price, ':id' => $sid]);
            audit_log('ADMIN_SERVICE_UPDATED', 'service', $sid, sprintf('%dmin, %s', $dur, format_aud($price)));
            $notice = 'Service updated.';
        } elseif ($act === 'add_leave') {
            $tid    = (int) ($_POST['technician_id'] ?? 0);
            $date   = trim((string) ($_POST['leave_date'] ?? ''));
            $reason = trim((string) ($_POST['reason'] ?? 'Day Off'));
            if ($tid > 0 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                $stmt = $pdo->prepare('INSERT INTO technician_leaves (technician_id, leave_date, reason) VALUES (:tid, :dt, :r) ON DUPLICATE KEY UPDATE reason = VALUES(reason)');
                $stmt->execute([':tid' => $tid, ':dt' => $date, ':r' => mb_substr($reason, 0, 160)]);
                audit_log('ADMIN_LEAVE_ADDED', 'technician', $tid, 'Blocked ' . $date);
                $notice = 'Technician leave block added for ' . $date . '.';
            } else {
                $error = 'Please choose a technician and valid leave date.';
            }
        } elseif ($act === 'delete_leave') {
            $lid  = (int) ($_POST['leave_id'] ?? 0);
            $stmt = $pdo->prepare('DELETE FROM technician_leaves WHERE leave_id = :id');
            $stmt->execute([':id' => $lid]);
            audit_log('ADMIN_LEAVE_REMOVED', 'technician_leave', $lid, 'Removed leave block');
            $notice = 'Leave block removed.';
        }
    }
}

$services = $pdo->query('SELECT * FROM services ORDER BY price ASC')->fetchAll();
$techs    = $pdo->query('SELECT * FROM technicians ORDER BY name ASC')->fetchAll();
$leaves   = $pdo->query('SELECT l.*, t.name AS tech_name FROM technician_leaves l INNER JOIN technicians t ON t.technician_id = l.technician_id ORDER BY l.leave_date ASC')->fetchAll();

$pageTitle  = 'Services & Hours — Owner Console';
$activePage = 'admin';
$adminTab   = 'services';
require dirname(__DIR__) . '/src/views/header.php';
require dirname(__DIR__) . '/src/views/admin_nav.php';
?>

<section class="mv-container py-8 lg:py-12 space-y-8">
    <?php if ($notice !== ''): ?><div class="p-4 rounded-sm bg-[#eef7f2] border border-[#2d6a4f]/40 text-sm text-[#1b4332]"><?= e($notice) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="p-4 rounded-sm bg-[#fdf1f4] border border-[#b80f48]/40 text-sm text-[#960a3a]"><?= e($error) ?></div><?php endif; ?>

    <!-- Salon Services Table -->
    <div class="bg-white border border-[#eadadd] rounded-sm p-5 space-y-4">
        <h2 class="font-editorial text-2xl text-[#26131a] m-0">Salon Services &amp; Durations</h2>
        <div class="space-y-3">
            <?php foreach ($services as $s): ?>
                <form method="post" action="<?= e(url('admin/services.php')) ?>" class="border border-[#eadadd] rounded-sm p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_service">
                    <input type="hidden" name="service_id" value="<?= (int) $s['service_id'] ?>">
                    <div>
                        <strong class="text-sm text-[#26131a]"><?= e($s['name']) ?></strong>
                        <p class="text-xs text-[#644a52] m-0"><?= e((string) ($s['description'] ?? '')) ?></p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="text-xs text-[#644a52]">Min <input type="number" min="15" step="15" name="duration_min" value="<?= (int) $s['duration_min'] ?>" class="w-16 ml-1 px-2 py-1 border border-[#eadadd] rounded-sm"></label>
                        <label class="text-xs text-[#644a52]">AUD <input type="number" min="1" step="1" name="price" value="<?= e((string) $s['price']) ?>" class="w-20 ml-1 px-2 py-1 border border-[#eadadd] rounded-sm"></label>
                        <button type="submit" class="mv-btn mv-btn-dark !min-h-[36px] !px-3.5 !text-xs">Save</button>
                    </div>
                </form>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Technician Leave Blocks (Integrated Directly into Live /api/slots.php) -->
    <div class="bg-white border border-[#eadadd] rounded-sm p-5 space-y-5">
        <div>
            <h2 class="font-editorial text-2xl text-[#26131a] m-0">Technician Working Shifts &amp; Leave Blocks</h2>
            <p class="text-xs text-[#644a52] m-0">Default weekly shifts: Mon–Sat, 9:30 AM – 6:00 PM. Adding a leave block immediately hides slots on that date.</p>
        </div>

        <form method="post" action="<?= e(url('admin/services.php')) ?>" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_leave">
            <div>
                <label class="block text-xs font-semibold uppercase text-[#644a52] mb-1">Nail Artist</label>
                <select name="technician_id" class="w-full min-h-[42px] px-3 text-sm border border-[#eadadd] rounded-sm bg-white">
                    <?php foreach ($techs as $t): ?>
                        <option value="<?= (int) $t['technician_id'] ?>"><?= e($t['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-[#644a52] mb-1">Leave Date</label>
                <input type="date" name="leave_date" min="<?= e(date('Y-m-d')) ?>" required class="w-full min-h-[42px] px-3 text-sm border border-[#eadadd] rounded-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-[#644a52] mb-1">Reason</label>
                <input type="text" name="reason" placeholder="Annual leave / Training" class="w-full min-h-[42px] px-3 text-sm border border-[#eadadd] rounded-sm">
            </div>
            <button type="submit" class="mv-btn mv-btn-primary !min-h-[42px]">Block Date</button>
        </form>

        <?php if ($leaves !== []): ?>
            <ul class="space-y-2 text-xs m-0 p-0 list-none">
                <?php foreach ($leaves as $lv): ?>
                    <li class="flex items-center justify-between border border-[#f2e4e7] p-3 rounded-sm">
                        <span><strong><?= e($lv['tech_name']) ?></strong> — <?= e($lv['leave_date']) ?> (<?= e((string) ($lv['reason'] ?? 'Leave')) ?>)</span>
                        <form method="post" action="<?= e(url('admin/services.php')) ?>" class="m-0">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete_leave">
                            <input type="hidden" name="leave_id" value="<?= (int) $lv['leave_id'] ?>">
                            <button type="submit" class="text-[#b80f48] underline bg-transparent border-0 cursor-pointer">Remove</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>

<?php require dirname(__DIR__) . '/src/views/footer.php'; ?>
