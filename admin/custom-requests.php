<?php
/**
 * =============================================================================
 * MANIVERSE — Owner Custom Nail Quotes & Production Manager (admin/custom-requests.php)
 * Implements Proposal UC04, UC07 & Figure 8:
 *  - Displays private inspiration photos (streamed via /api/private_image.php)
 *  - Lets owner enter/revise AUD quote amounts and advance production status
 *  - Server-side rule strictly blocks production before quote_status='Approved'
 * =============================================================================
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/services/CustomRequestService.php';

require_admin(false);
$pdo    = db();
$notice = '';
$error  = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token. Please refresh.';
    } else {
        $rid    = (int) ($_POST['request_id'] ?? 0);
        $rawAmt = trim((string) ($_POST['quote_amount'] ?? ''));
        $amt    = $rawAmt !== '' ? (float) $rawAmt : null;
        $qs     = (string) ($_POST['quote_status'] ?? 'Submitted');
        $ps     = (string) ($_POST['production_status'] ?? 'Not Started');

        $res = admin_update_custom_request($rid, $amt, $qs, $ps);
        if ($res['ok']) {
            $notice = 'Custom Request #' . $rid . ' updated successfully.';
        } else {
            $error = (string) ($res['error'] ?? 'Update failed.');
        }
    }
}

$requests = $pdo->query(
    'SELECT cr.*, u.name AS customer_name, u.email AS customer_email
     FROM custom_requests cr
     INNER JOIN users u ON u.user_id = cr.user_id
     ORDER BY cr.created_at DESC'
)->fetchAll();

$pageTitle  = 'Custom Quotes — Owner Console';
$activePage = 'admin';
$adminTab   = 'custom';
require dirname(__DIR__) . '/src/views/header.php';
require dirname(__DIR__) . '/src/views/admin_nav.php';
?>

<section class="mv-container py-8 lg:py-12 space-y-6">
    <?php if ($notice !== ''): ?><div class="p-4 rounded-sm bg-[#eef7f2] border border-[#2d6a4f]/40 text-sm text-[#1b4332]"><?= e($notice) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="p-4 rounded-sm bg-[#fdf1f4] border border-[#b80f48]/40 text-sm text-[#960a3a]" role="alert"><?= e($error) ?></div><?php endif; ?>

    <div class="bg-white border border-[#eadadd] rounded-sm p-5 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-editorial text-2xl text-[#26131a] m-0">Private Custom Design Requests (<?= count($requests) ?>)</h2>
            <span class="text-xs text-[#644a52]">Rule: Production status unlocks only after customer approves quote.</span>
        </div>

        <?php if ($requests === []): ?>
            <p class="text-sm text-[#644a52] m-0">No custom nail requests submitted yet.</p>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($requests as $r): ?>
                    <form method="post" action="<?= e(url('admin/custom-requests.php')) ?>" class="border border-[#eadadd] rounded-sm p-4 space-y-4">
                        <?= csrf_field() ?>
                        <input type="hidden" name="request_id" value="<?= (int) $r['request_id'] ?>">

                        <div class="flex flex-col md:flex-row gap-4 justify-between">
                            <div class="flex gap-4 items-start">
                                <?php if (!empty($r['image_path'])): ?>
                                    <a href="<?= e(url('api/private_image.php?request_id=' . (int) $r['request_id'])) ?>" target="_blank" rel="noopener">
                                        <img src="<?= e(url('api/private_image.php?request_id=' . (int) $r['request_id'])) ?>"
                                             alt="Private photo #<?= (int) $r['request_id'] ?>"
                                             class="w-24 h-24 object-cover rounded-sm border border-[#eadadd] shrink-0">
                                    </a>
                                <?php endif; ?>
                                <div class="text-xs space-y-1">
                                    <strong class="text-sm text-[#26131a]">Request #<?= (int) $r['request_id'] ?> — <?= e($r['customer_name']) ?></strong>
                                    <span class="text-[#644a52]">(<?= e($r['customer_email']) ?>)</span>
                                    <p class="m-0 font-semibold text-[#b80f48]"><?= e($r['length'] . ' ' . $r['shape'] . ' • ' . $r['colour']) ?></p>
                                    <p class="m-0 text-[#644a52]"><strong>Measurements:</strong> <?= e($r['measurements']) ?></p>
                                    <?php if (!empty($r['design_notes'])): ?>
                                        <p class="m-0 text-[#644a52] whitespace-pre-line"><strong>Notes:</strong> <?= e($r['design_notes']) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 md:grid-cols-1 gap-2 min-w-[230px]">
                                <div>
                                    <label class="block text-[11px] font-semibold uppercase text-[#644a52] mb-1">Quote (AUD)</label>
                                    <input type="number" step="0.50" min="0" name="quote_amount" value="<?= e((string) ($r['quote_amount'] ?? '')) ?>" placeholder="e.g. 65.00"
                                           class="w-full min-h-[38px] px-2.5 text-xs border border-[#eadadd] rounded-sm">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold uppercase text-[#644a52] mb-1">Quote Status</label>
                                    <select name="quote_status" class="w-full min-h-[38px] px-2.5 text-xs border border-[#eadadd] rounded-sm bg-white">
                                        <?php foreach (['Submitted', 'Quoted', 'Revision Requested', 'Approved', 'Rejected'] as $qs): ?>
                                            <option value="<?= e($qs) ?>" <?= $r['quote_status'] === $qs ? 'selected' : '' ?>><?= e($qs) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold uppercase text-[#644a52] mb-1">Production Status</label>
                                    <select name="production_status" class="w-full min-h-[38px] px-2.5 text-xs border border-[#eadadd] rounded-sm bg-white">
                                        <?php foreach (['Not Started', 'In Production', 'Quality Check', 'Ready', 'Delivered'] as $ps): ?>
                                            <option value="<?= e($ps) ?>" <?= $r['production_status'] === $ps ? 'selected' : '' ?>><?= e($ps) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <button type="submit" class="mv-btn mv-btn-dark !min-h-[38px] !text-xs mt-1">Save Quote &amp; Status</button>
                            </div>
                        </div>
                    </form>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require dirname(__DIR__) . '/src/views/footer.php'; ?>
