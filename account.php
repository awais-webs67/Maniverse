<?php
/**
 * =============================================================================
 * MANIVERSE — Customer Account Portal (account.php)
 * Implements Proposal UC01, UC04 & Section 10 Strict Record Isolation:
 *  - Shows ONLY the signed-in user's own orders, custom requests & bookings
 *  - Lets customers Accept or Request Revisions on Quoted custom nail designs
 *  - Provides .ics Calendar Download, Booking Cancel & OAIC Marketing Opt-In/Out
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

$user   = require_login(false);
$userId = (int) $user['user_id'];
$pdo    = db();
$notice = '';

// Handle Account Actions (Cancel Own Booking or Update OAIC Marketing Preference)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $act = (string) ($_POST['action'] ?? '');

    if ($act === 'cancel_booking') {
        $bid = (int) ($_POST['booking_id'] ?? 0);
        $upd = $pdo->prepare("UPDATE bookings SET status = 'Cancelled' WHERE booking_id = :bid AND user_id = :uid AND status = 'Confirmed'");
        $upd->execute([':bid' => $bid, ':uid' => $userId]);
        if ($upd->rowCount() === 1) {
            audit_log('BOOKING_CANCELLED_BY_CUSTOMER', 'booking', $bid, 'Customer cancelled appointment');
            $notice = 'Appointment #' . $bid . ' has been cancelled and the slot released.';
        }
    } elseif ($act === 'update_privacy') {
        $opt = isset($_POST['marketing_opt_in']) ? 1 : 0;
        $upd = $pdo->prepare('UPDATE users SET marketing_opt_in = :opt WHERE user_id = :uid');
        $upd->execute([':opt' => $opt, ':uid' => $userId]);
        $notice = $opt ? 'Subscribed to MANIVERSE seasonal offers.' : 'You have opted out of marketing emails.';
    }
}

// Fetch user profile preference
$uStmt = $pdo->prepare('SELECT name, email, phone, marketing_opt_in FROM users WHERE user_id = :uid LIMIT 1');
$uStmt->execute([':uid' => $userId]);
$profile = $uStmt->fetch() ?: $user;

// Fetch ONLY this customer's orders with their line items
$oStmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = :uid ORDER BY created_at DESC');
$oStmt->execute([':uid' => $userId]);
$orders = $oStmt->fetchAll();

$oiStmt = $pdo->prepare(
    'SELECT oi.qty, oi.unit_price, v.shape, v.size, v.colour, p.name AS product_name
     FROM order_items oi
     INNER JOIN product_variants v ON v.variant_id = oi.variant_id
     INNER JOIN products p ON p.product_id = v.product_id
     WHERE oi.order_id = :oid'
);
foreach ($orders as &$ord) {
    $oiStmt->execute([':oid' => (int) $ord['order_id']]);
    $ord['items'] = $oiStmt->fetchAll();
}
unset($ord);

// Fetch ONLY this customer's custom nail requests
$cStmt = $pdo->prepare('SELECT * FROM custom_requests WHERE user_id = :uid ORDER BY created_at DESC');
$cStmt->execute([':uid' => $userId]);
$customRequests = $cStmt->fetchAll();

// Fetch ONLY this customer's salon bookings
$bStmt = $pdo->prepare(
    'SELECT b.*, s.name AS service_name, s.price AS service_price, s.duration_min, t.name AS tech_name
     FROM bookings b
     INNER JOIN services s ON s.service_id = b.service_id
     INNER JOIN technicians t ON t.technician_id = b.technician_id
     WHERE b.user_id = :uid
     ORDER BY b.starts_at DESC'
);
$bStmt->execute([':uid' => $userId]);
$bookings = $bStmt->fetchAll();

$pageTitle  = 'My Account — MANIVERSE';
$activePage = 'account';
require __DIR__ . '/src/views/header.php';
?>

<section class="mv-container py-12 lg:py-16 space-y-10">
    <!-- Account Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-[#eadadd] pb-6">
        <div class="space-y-1">
            <span class="mv-eyebrow">Private Client Portal</span>
            <h1 class="mv-section-title">Hello, <?= e($profile['name']) ?></h1>
            <p class="text-sm text-[#644a52] m-0"><?= e($profile['email']) ?></p>
        </div>
        <div class="flex flex-wrap gap-2.5">
            <?php if (($user['role'] ?? '') === 'admin'): ?>
                <a href="<?= e(url('admin/index.php')) ?>" class="mv-btn mv-btn-dark">Owner Dashboard</a>
            <?php endif; ?>
            <a href="<?= e(url('custom-request.php')) ?>" class="mv-btn mv-btn-primary">New Custom Request</a>
            <a href="<?= e(url('logout.php')) ?>" class="mv-btn mv-btn-outline">Sign Out</a>
        </div>
    </div>

    <?php if ($notice !== ''): ?>
        <div class="p-4 rounded-sm bg-[#eef7f2] border border-[#2d6a4f]/30 text-sm text-[#1b4332]" role="status">
            <?= e($notice) ?>
        </div>
    <?php endif; ?>

    <!-- 1. CUSTOM NAIL DESIGN REQUESTS & QUOTE APPROVAL LOOP -->
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-editorial text-3xl text-[#26131a] m-0">My Custom Nail Requests (<?= count($customRequests) ?>)</h2>
            <a href="<?= e(url('custom-request.php')) ?>" class="text-xs font-semibold text-[#b80f48] underline">+ Submit New Design</a>
        </div>

        <?php if ($customRequests === []): ?>
            <p class="bg-white border border-[#eadadd] rounded-sm p-6 text-sm text-[#644a52] m-0">No custom requests submitted yet.</p>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <?php foreach ($customRequests as $req): ?>
                    <article class="bg-white border border-[#eadadd] rounded-sm p-5 space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-[#644a52] m-0">Request #<?= (int) $req['request_id'] ?> • <?= e(substr((string) $req['created_at'], 0, 10)) ?></p>
                                <h3 class="font-editorial text-2xl text-[#26131a] m-0"><?= e($req['length'] . ' ' . $req['shape'] . ' — ' . $req['colour']) ?></h3>
                            </div>
                            <span class="px-2.5 py-1 text-xs font-semibold rounded-sm bg-[#f8ecef] text-[#b80f48] whitespace-nowrap">
                                <?= e($req['quote_status']) ?>
                            </span>
                        </div>

                        <div class="flex gap-4 items-start">
                            <?php if (!empty($req['image_path'])): ?>
                                <img src="<?= e(url('api/private_image.php?request_id=' . (int) $req['request_id'])) ?>"
                                     alt="Private inspiration photo for request #<?= (int) $req['request_id'] ?>"
                                     class="w-20 h-20 object-cover rounded-sm border border-[#eadadd] shrink-0">
                            <?php endif; ?>
                            <div class="text-xs text-[#644a52] space-y-1">
                                <p class="m-0"><strong>Measurements:</strong> <?= e($req['measurements']) ?></p>
                                <?php if (!empty($req['design_notes'])): ?>
                                    <p class="m-0 whitespace-pre-line"><strong>Notes:</strong> <?= e($req['design_notes']) ?></p>
                                <?php endif; ?>
                                <p class="m-0"><strong>Production:</strong> <span class="text-[#26131a] font-semibold"><?= e($req['production_status']) ?></span></p>
                            </div>
                        </div>

                        <?php if ($req['quote_amount'] !== null): ?>
                            <div class="p-3.5 rounded-sm bg-[#fcf7f6] border border-[#eadadd] flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <span class="text-xs uppercase tracking-wider text-[#644a52] block">Studio Quote</span>
                                    <strong class="text-lg text-[#b80f48]"><?= e(format_aud($req['quote_amount'])) ?></strong>
                                </div>

                                <?php if ($req['quote_status'] === 'Quoted'): ?>
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button" class="mv-btn mv-btn-primary !min-h-[40px] !px-4 !text-xs" data-quote-decision="approve" data-rid="<?= (int) $req['request_id'] ?>">
                                            Approve Quote
                                        </button>
                                        <button type="button" class="mv-btn mv-btn-outline !min-h-[40px] !px-3 !text-xs" data-quote-decision="revise" data-rid="<?= (int) $req['request_id'] ?>">
                                            Request Changes
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- 2. SALON APPOINTMENTS WITH .ICS CALENDAR EXPORT -->
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-editorial text-3xl text-[#26131a] m-0">My Salon Bookings (<?= count($bookings) ?>)</h2>
            <a href="<?= e(url('book.php')) ?>" class="text-xs font-semibold text-[#b80f48] underline">+ Book New Ritual</a>
        </div>

        <?php if ($bookings === []): ?>
            <p class="bg-white border border-[#eadadd] rounded-sm p-6 text-sm text-[#644a52] m-0">No salon appointments booked yet.</p>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php foreach ($bookings as $bk): ?>
                    <article class="bg-white border border-[#eadadd] rounded-sm p-5 flex flex-col justify-between gap-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-[#644a52] m-0">
                                    <?= e(date('D, d M Y • g:i A', strtotime($bk['starts_at']))) ?>
                                </p>
                                <h3 class="font-editorial text-2xl text-[#26131a] m-0"><?= e($bk['service_name']) ?></h3>
                                <p class="text-xs text-[#644a52] m-0">Artist: <?= e($bk['tech_name']) ?> • <?= (int) $bk['duration_min'] ?> min • <?= e(format_aud($bk['service_price'])) ?></p>
                            </div>
                            <span class="px-2.5 py-1 text-xs font-semibold rounded-sm <?= $bk['status'] === 'Confirmed' ? 'bg-[#eef7f2] text-[#1b4332]' : 'bg-[#f8ecef] text-[#644a52]' ?>">
                                <?= e($bk['status']) ?>
                            </span>
                        </div>

                        <div class="flex flex-wrap gap-2 pt-2 border-t border-[#f2e4e7]">
                            <?php if ($bk['status'] === 'Confirmed'): ?>
                                <button type="button"
                                        class="mv-btn mv-btn-outline !min-h-[38px] !px-3 !text-xs"
                                        data-ics-btn
                                        data-title="<?= e('MANIVERSE: ' . $bk['service_name']) ?>"
                                        data-start="<?= e($bk['starts_at']) ?>"
                                        data-end="<?= e($bk['ends_at']) ?>"
                                        data-desc="<?= e('Nail Artist: ' . $bk['tech_name']) ?>">
                                    Add to Calendar (.ics)
                                </button>
                                <form method="post" action="<?= e(url('account.php')) ?>" class="m-0">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="cancel_booking">
                                    <input type="hidden" name="booking_id" value="<?= (int) $bk['booking_id'] ?>">
                                    <button type="submit" class="mv-btn !min-h-[38px] !px-3 !text-xs text-[#b80f48] border-[#eadadd] bg-white hover:bg-[#fdf1f4]">Cancel Slot</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- 3. READY-TO-WEAR PRESS-ON ORDERS -->
    <div class="space-y-4">
        <h2 class="font-editorial text-3xl text-[#26131a] m-0">My Press-On Orders (<?= count($orders) ?>)</h2>
        <?php if ($orders === []): ?>
            <p class="bg-white border border-[#eadadd] rounded-sm p-6 text-sm text-[#644a52] m-0">No press-on orders placed yet.</p>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($orders as $ord): ?>
                    <article class="bg-white border border-[#eadadd] rounded-sm p-5 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#f2e4e7] pb-3">
                            <div>
                                <strong class="text-sm text-[#26131a]">Order #<?= (int) $ord['order_id'] ?></strong>
                                <span class="text-xs text-[#644a52] ml-2"><?= e($ord['created_at']) ?> • <?= e($ord['payment_method']) ?></span>
                            </div>
                            <div class="flex items-center gap-2 text-xs font-semibold">
                                <span class="px-2.5 py-1 rounded-sm bg-[#f8ecef] text-[#b80f48]"><?= e($ord['payment_status']) ?></span>
                                <span class="px-2.5 py-1 rounded-sm bg-[#fcf7f6] border border-[#eadadd] text-[#26131a]"><?= e($ord['order_status']) ?></span>
                                <span class="text-base text-[#26131a] ml-2"><?= e(format_aud($ord['total'])) ?></span>
                            </div>
                        </div>
                        <ul class="text-xs text-[#644a52] space-y-1 m-0 pl-4">
                            <?php foreach ($ord['items'] as $it): ?>
                                <li><?= (int) $it['qty'] ?>× <strong><?= e($it['product_name']) ?></strong> (<?= e($it['colour']) ?>, <?= e($it['shape']) ?>, Size <?= e($it['size']) ?>) @ <?= e(format_aud($it['unit_price'])) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- 4. OAIC PRIVACY & MARKETING OPT-OUT CONTROL -->
    <form method="post" action="<?= e(url('account.php')) ?>" class="bg-white border border-[#eadadd] rounded-sm p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_privacy">
        <label class="flex items-center gap-3 text-sm text-[#26131a] cursor-pointer">
            <input type="checkbox" name="marketing_opt_in" value="1" <?= !empty($profile['marketing_opt_in']) ? 'checked' : '' ?> class="accent-[#b80f48]">
            <span>Receive optional MANIVERSE promotional emails (OAIC opt-in / opt-out control)</span>
        </label>
        <button type="submit" class="mv-btn mv-btn-outline !min-h-[40px] !text-xs">Save Preference</button>
    </form>
</section>

<script>
(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    // Handle Quote Approve / Request Design Revision via AJAX
    document.querySelectorAll('[data-quote-decision]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const decision = btn.dataset.quoteDecision;
            const rid      = parseInt(btn.dataset.rid || '0', 10);
            let note       = '';

            if (decision === 'revise') {
                note = window.prompt('What design or price adjustment would you like to request?') || '';
                if (!note.trim()) return;
            }
            const res = await fetch(<?= json_encode(url('api/quote_action.php')) ?>, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
                body: JSON.stringify({ request_id: rid, decision, note })
            });
            const data = await res.json();
            if (data.ok) window.location.reload();
            else window.alert(data.error || 'Could not update quote.');
        });
    });

    // Generate clean .ics calendar file download for confirmed appointments
    document.querySelectorAll('[data-ics-btn]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const fmt = (dt) => dt.replace(/[-:]/g, '').replace(' ', 'T');
            const ics = [
                'BEGIN:VCALENDAR',
                'VERSION:2.0',
                'PRODID:-//MANIVERSE//Salon Booking//EN',
                'BEGIN:VEVENT',
                'DTSTART:' + fmt(btn.dataset.start || ''),
                'DTEND:' + fmt(btn.dataset.end || ''),
                'SUMMARY:' + (btn.dataset.title || 'MANIVERSE Appointment'),
                'DESCRIPTION:' + (btn.dataset.desc || ''),
                'LOCATION:MANIVERSE Beauty Atelier',
                'END:VEVENT',
                'END:VCALENDAR'
            ].join('\r\n');
            const blob = new Blob([ics], { type: 'text/calendar;charset=utf-8' });
            const a    = document.createElement('a');
            a.href     = URL.createObjectURL(blob);
            a.download = 'maniverse-appointment.ics';
            a.click();
            URL.revokeObjectURL(a.href);
        });
    });
})();
</script>

<?php require __DIR__ . '/src/views/footer.php'; ?>
