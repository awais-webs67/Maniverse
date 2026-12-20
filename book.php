<?php
/**
 * =============================================================================
 * MANIVERSE — Technician-Aware Conflict-Safe Salon Booking Page (book.php)
 * Implements Proposal UC05 & Figure 9:
 *  - Choose service, nail technician & date -> live AJAX lookup (/api/slots.php)
 *  - Shows ONLY open time slots respecting shift hours, leaves & service duration
 *  - Confirming locks technician row in one InnoDB transaction (zero double-book)
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';
require_once __DIR__ . '/src/services/HomeService.php';
require_once __DIR__ . '/src/services/BookingService.php';

$services = get_active_services();
$techs    = get_active_technicians();
$user     = current_user();

$selectedService = (int) ($_GET['service_id'] ?? $_POST['service_id'] ?? ($services[0]['service_id'] ?? 1));
$selectedTech    = (int) ($_GET['technician_id'] ?? $_POST['technician_id'] ?? ($techs[0]['technician_id'] ?? 1));
$selectedDate    = (string) ($_GET['date'] ?? $_POST['booking_date'] ?? date('Y-m-d', strtotime('+1 day')));
// If tomorrow happens to be Sunday, default neatly to Monday
if (date('w', strtotime($selectedDate)) === '0') {
    $selectedDate = date('Y-m-d', strtotime($selectedDate . ' +1 day'));
}

$bookingError   = '';
$bookingSuccess = null;

// Process Booking Confirmation POST (Requires Login per Proposal Figure 6 & 9)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $user = require_login(false);

    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $bookingError = 'Session expired. Please refresh and confirm your slot again.';
    } else {
        $startTime = trim((string) ($_POST['start_time'] ?? ''));
        $notes     = trim((string) ($_POST['notes'] ?? ''));
        $res       = create_booking((int) $user['user_id'], $selectedService, $selectedTech, $selectedDate, $startTime, $notes);

        if ($res['ok']) {
            $bookingSuccess = $res;
        } else {
            $bookingError = (string) ($res['error'] ?? 'Could not complete booking.');
        }
    }
}

$pageTitle  = 'Book Salon Appointment — MANIVERSE';
$activePage = 'book';
require __DIR__ . '/src/views/header.php';
?>

<section class="bg-[#240d17] text-white py-12 lg:py-16 border-b border-[rgba(201,164,137,0.28)]">
    <div class="mv-container max-w-4xl mx-0 space-y-2">
        <span class="text-xs font-semibold uppercase tracking-[0.18em] text-[#c9a489]">Private In-Salon Rituals</span>
        <h1 class="mv-section-title text-white">Book Your Nail Artist Live</h1>
        <p class="text-sm sm:text-base text-[#e3cfd5] m-0">
            Real-time availability computed from each technician’s working shifts and service duration — protected by InnoDB technician row locking so double-bookings never occur.
        </p>
    </div>
</section>

<section class="mv-container py-10 lg:py-14">
    <?php if ($bookingSuccess !== null): ?>
        <div class="bg-white border border-[#2d6a4f]/40 rounded-sm p-8 max-w-2xl space-y-4">
            <span class="inline-block px-3 py-1 text-xs font-semibold uppercase tracking-wider bg-[#eef7f2] text-[#1b4332]">
                Appointment Confirmed • Booking #<?= (int) $bookingSuccess['booking_id'] ?>
            </span>
            <h2 class="font-editorial text-3xl text-[#26131a] m-0">We Can’t Wait to Welcome You</h2>
            <p class="text-sm text-[#644a52] m-0">
                Your slot is locked from <strong><?= e(date('D, d M Y • g:i A', strtotime($bookingSuccess['starts_at']))) ?></strong>
                to <strong><?= e(date('g:i A', strtotime($bookingSuccess['ends_at']))) ?></strong>.
            </p>
            <div class="flex flex-wrap gap-3 pt-2">
                <a href="<?= e(url('account.php')) ?>" class="mv-btn mv-btn-primary">View &amp; Download .ics in Account</a>
                <a href="<?= e(url('book.php')) ?>" class="mv-btn mv-btn-outline">Book Another Ritual</a>
            </div>
        </div>
    <?php else: ?>
        <?php if ($bookingError !== ''): ?>
            <div class="mb-6 p-4 rounded-sm bg-[#fdf1f4] border border-[#b80f48]/40 text-sm text-[#960a3a]" role="alert">
                <?= e($bookingError) ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <!-- Left 5 Cols: Service Menu Overview -->
            <div class="lg:col-span-5 space-y-4">
                <h2 class="font-editorial text-3xl text-[#26131a] m-0">Salon Treatment Menu</h2>
                <?php foreach ($services as $srv): ?>
                    <div class="bg-white border border-[#eadadd] rounded-sm p-4 space-y-1">
                        <div class="flex items-baseline justify-between gap-2">
                            <h3 class="font-editorial text-2xl text-[#26131a] m-0"><?= e($srv['name']) ?></h3>
                            <strong class="text-sm text-[#b80f48] tabular-nums"><?= e(format_aud($srv['price'])) ?></strong>
                        </div>
                        <p class="text-xs text-[#644a52] m-0"><?= (int) $srv['duration_min'] ?> minutes • Mon–Sat Studio</p>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Right 7 Cols: Live AJAX Free-Slot Picker & Confirmation Form -->
            <div class="lg:col-span-7 bg-white border border-[#eadadd] rounded-sm p-6 sm:p-8 space-y-6">
                <h2 class="font-editorial text-3xl text-[#26131a] m-0 border-b border-[#f2e4e7] pb-3">Select Artist, Date &amp; Open Slot</h2>

                <form method="post" action="<?= e(url('book.php')) ?>" id="booking-form" data-slots-endpoint="<?= e(url('api/slots.php')) ?>" class="space-y-5">
                    <?= csrf_field() ?>
                    <input type="hidden" id="bk-start-time" name="start_time" value="">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="bk-service" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">1. Choose Treatment</label>
                            <select id="bk-service" name="service_id" class="w-full min-h-[46px] px-3 text-sm border border-[#eadadd] rounded-sm bg-white">
                                <?php foreach ($services as $srv): ?>
                                    <option value="<?= (int) $srv['service_id'] ?>" <?= (int) $srv['service_id'] === $selectedService ? 'selected' : '' ?>>
                                        <?= e($srv['name']) ?> (<?= (int) $srv['duration_min'] ?>m • <?= e(format_aud($srv['price'])) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label for="bk-tech" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">2. Choose Nail Artist</label>
                            <select id="bk-tech" name="technician_id" class="w-full min-h-[46px] px-3 text-sm border border-[#eadadd] rounded-sm bg-white">
                                <?php foreach ($techs as $t): ?>
                                    <option value="<?= (int) $t['technician_id'] ?>" <?= (int) $t['technician_id'] === $selectedTech ? 'selected' : '' ?>>
                                        <?= e($t['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="bk-date" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">3. Choose Date (Mon–Sat)</label>
                        <input id="bk-date" name="booking_date" type="date" min="<?= e(date('Y-m-d')) ?>" value="<?= e($selectedDate) ?>"
                               class="w-full min-h-[46px] px-3.5 text-sm border border-[#eadadd] rounded-sm">
                    </div>

                    <!-- Live AJAX Free Slots Container -->
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wider text-[#644a52]">4. Available Time Slots</span>
                            <span id="bk-slots-status" class="text-xs text-[#644a52]" role="status" aria-live="polite">Checking live slots...</span>
                        </div>
                        <div id="bk-slots-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2.5"></div>
                        <div id="bk-earliest-wrap" class="hidden pt-1">
                            <button type="button" id="bk-earliest-btn" class="text-xs font-semibold text-[#b80f48] underline bg-transparent border-0 cursor-pointer"></button>
                        </div>
                    </div>

                    <div>
                        <label for="bk-notes" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">Appointment Notes (Optional)</label>
                        <input id="bk-notes" name="notes" type="text" maxlength="255" placeholder="e.g., Need existing gel removal or bridal consultation"
                               class="w-full min-h-[46px] px-3.5 text-sm border border-[#eadadd] rounded-sm">
                    </div>

                    <?php if ($user === null): ?>
                        <div class="p-4 rounded-sm bg-[#fcf7f6] border border-[#eadadd] flex flex-col sm:flex-row items-center justify-between gap-3 text-sm">
                            <span class="text-[#644a52]">Sign in to lock and confirm your salon slot.</span>
                            <a href="<?= e(url('login.php?next=' . urlencode(url('book.php')))) ?>" class="mv-btn mv-btn-primary whitespace-nowrap">Sign In to Book</a>
                        </div>
                    <?php else: ?>
                        <button type="submit" id="bk-submit-btn" class="mv-btn mv-btn-primary w-full" disabled>
                            Select a Time Slot to Confirm
                        </button>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    <?php endif; ?>
</section>

<script src="<?= e(asset('js/booking.js')) ?>" defer></script>
<?php require __DIR__ . '/src/views/footer.php'; ?>
