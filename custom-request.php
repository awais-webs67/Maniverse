<?php
/**
 * =============================================================================
 * MANIVERSE — Custom Nail Design Studio & Private Quote Request (custom-request.php)
 * Implements Proposal UC03, UC04 & Figure 8 plus two signature enhancements:
 *  1. Interactive 10-Finger Mix-and-Match Studio Canvas
 *  2. Digital Nail Measurer (Coin/Card Screen Calibration -> auto XS/S/M/L fit)
 *  3. Authenticated Private Quote Form with secure non-web-root photo upload
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';
require_once __DIR__ . '/src/services/CustomRequestService.php';

$user         = current_user();
$error        = '';
$successReqId = 0;

// Pre-fill values when arriving from Live Camera Try-On
$shapeVal   = in_array((string) ($_GET['shape'] ?? ''), ['Almond', 'Coffin', 'Oval', 'Stiletto', 'Square'], true) ? (string) $_GET['shape'] : 'Almond';
$lengthVal  = in_array((string) ($_GET['length'] ?? ''), ['Short', 'Medium', 'Long', 'Extra Long'], true) ? (string) $_GET['length'] : 'Medium';
$colourVal  = trim((string) ($_GET['colour'] ?? 'Velvet Crimson & Pearl Accent'));
$measureVal = '';
$notesVal   = '';

// Process Custom Request Submission (Requires Login per Proposal Figure 6 & 8)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $user = require_login(false);

    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Session expired. Please refresh and submit again.';
    } else {
        $shapeVal   = trim((string) ($_POST['shape'] ?? 'Almond'));
        $lengthVal  = trim((string) ($_POST['length'] ?? 'Medium'));
        $colourVal  = trim((string) ($_POST['colour'] ?? ''));
        $measureVal = trim((string) ($_POST['measurements'] ?? ''));
        $notesVal   = trim((string) ($_POST['design_notes'] ?? ''));

        $res = create_custom_request(
            (int) $user['user_id'],
            $shapeVal,
            $lengthVal,
            $colourVal,
            $measureVal,
            $notesVal,
            $_FILES['reference_photo'] ?? null
        );

        if ($res['ok']) {
            $successReqId = (int) $res['request_id'];
            $measureVal   = '';
            $notesVal     = '';
        } else {
            $error = (string) ($res['error'] ?? 'Could not save custom request.');
        }
    }
}

$pageTitle  = 'Custom Nail Design Studio — MANIVERSE';
$activePage = 'custom';
require __DIR__ . '/src/views/header.php';
?>

<section class="bg-[#f8ecef] border-b border-[#eadadd] py-12 lg:py-16">
    <div class="mv-container max-w-4xl mx-0 space-y-2">
        <span class="mv-eyebrow">Bespoke Made-to-Measure Nails</span>
        <h1 class="mv-section-title">Custom Nail Design &amp; Quote Studio</h1>
        <p class="text-sm sm:text-base text-[#644a52] m-0">
            Design each of your 10 nails interactively, measure your nail beds in millimetres with our Digital Calibrated Ruler, and submit your private inspiration photo. Production never starts until you approve our studio quote.
        </p>
    </div>
</section>

<section class="mv-container py-10 lg:py-14 space-y-10">
    <?php if ($successReqId > 0): ?>
        <div class="p-6 rounded-sm bg-[#eef7f2] border border-[#2d6a4f]/40 text-[#1b4332] space-y-3" role="status">
            <h2 class="font-editorial text-3xl m-0">Private Request #<?= $successReqId ?> Submitted</h2>
            <p class="text-sm m-0">Status: <strong>Submitted</strong>. Our studio owner will review your measurements and inspiration photo privately and send your tailored AUD quote. You can approve or request changes anytime in your Account.</p>
            <a href="<?= e(url('account.php')) ?>" class="mv-btn mv-btn-primary">Track My Request in Account →</a>
        </div>
    <?php endif; ?>

    <!-- INTERACTIVE TOOLKIT: 10-FINGER MIX-AND-MATCH BUILDER + DIGITAL NAIL MEASURER -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-7">
        <!-- Tool 1: 10-Finger Mix-and-Match Studio -->
        <div class="bg-white border border-[#eadadd] rounded-sm p-5 sm:p-6 space-y-5">
            <div>
                <span class="mv-eyebrow">Interactive Builder</span>
                <h2 class="font-editorial text-2xl text-[#26131a] m-0">10-Finger Mix-and-Match Canvas</h2>
                <p class="text-xs text-[#644a52] m-0 mt-1">Pick a lacquer shade below, then tap any of the 10 nails (L/R) to paint custom accent fingers.</p>
            </div>

            <!-- Palette Brush Selector -->
            <div class="flex flex-wrap items-center gap-2" id="studio-brush-palette">
                <?php
                $brushes = [
                    ['Velvet Crimson', '#9E0B3B'],
                    ['Rose Quartz',    '#EABCC8'],
                    ['Sheer Pearl',    '#F5E4E6'],
                    ['Champagne Gold', '#D6B9A5'],
                    ['Deep Plum',      '#4E1128'],
                    ['French White',   '#FFFFFF'],
                ];
                foreach ($brushes as $i => [$bName, $bHex]): ?>
                    <button type="button"
                            class="px-2.5 py-1.5 rounded-full border text-xs flex items-center gap-1.5 cursor-pointer <?= $i === 0 ? 'border-[#b80f48] bg-[#f8ecef]' : 'border-[#eadadd] bg-white' ?>"
                            data-brush-hex="<?= e($bHex) ?>"
                            data-brush-name="<?= e($bName) ?>">
                        <span class="w-4 h-4 rounded-full border border-black/15" style="background-color: <?= e($bHex) ?>;"></span>
                        <span><?= e($bName) ?></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <!-- 10 Clickable Nails (Left Hand 5 + Right Hand 5) -->
            <div class="grid grid-cols-2 gap-4 bg-[#fcf7f6] border border-[#eadadd] rounded-sm p-4">
                <?php foreach (['Left Hand' => ['L-Pinky','L-Ring','L-Middle','L-Index','L-Thumb'], 'Right Hand' => ['R-Thumb','R-Index','R-Middle','R-Ring','R-Pinky']] as $handLabel => $fingers): ?>
                    <div class="text-center space-y-2">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-[#644a52]"><?= e($handLabel) ?></span>
                        <div class="flex items-end justify-center gap-1.5">
                            <?php foreach ($fingers as $fKey): ?>
                                <button type="button"
                                        class="w-7 h-12 rounded-t-full rounded-b-md border border-black/20 shadow-sm cursor-pointer transition-transform hover:-translate-y-1"
                                        style="background-color: #9E0B3B;"
                                        title="<?= e($fKey) ?> — Click to paint"
                                        aria-label="Paint <?= e($fKey) ?>"
                                        data-studio-nail="<?= e($fKey) ?>"
                                        data-nail-colour="Velvet Crimson"></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <button type="button" id="apply-studio-to-form" class="mv-btn mv-btn-outline w-full !min-h-[42px] !text-xs">
                Copy 10-Finger Spec into Request Form ↓
            </button>
        </div>

        <!-- Tool 2: Digital Coin/Card Calibrated Nail Measurer -->
        <div class="bg-white border border-[#eadadd] rounded-sm p-5 sm:p-6 space-y-4">
            <div>
                <span class="mv-eyebrow">Precision Fit</span>
                <h2 class="font-editorial text-2xl text-[#26131a] m-0">Digital Nail Measurer (mm)</h2>
                <p class="text-xs text-[#644a52] m-0 mt-1">Slide each finger’s widest nail bed width in mm to calculate your press-on size and auto-fill the form.</p>
            </div>

            <div class="space-y-3" id="measurer-sliders">
                <?php foreach ([['Thumb', 15, 11, 20], ['Index', 12, 8, 16], ['Middle', 13, 9, 17], ['Ring', 12, 8, 16], ['Pinky', 9, 6, 13]] as [$fName, $def, $min, $max]): ?>
                    <div class="grid grid-cols-12 items-center gap-2 text-xs">
                        <label for="mm-<?= e(strtolower($fName)) ?>" class="col-span-3 font-semibold text-[#26131a]"><?= e($fName) ?></label>
                        <input id="mm-<?= e(strtolower($fName)) ?>" type="range" min="<?= $min ?>" max="<?= $max ?>" value="<?= $def ?>" class="col-span-7 accent-[#b80f48]" data-mm-finger="<?= e($fName) ?>">
                        <span class="col-span-2 text-right font-semibold text-[#b80f48] tabular-nums" data-mm-out="<?= e($fName) ?>"><?= $def ?>mm</span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="p-3.5 rounded-sm bg-[#fcf7f6] border border-[#eadadd] flex flex-wrap items-center justify-between gap-2 text-xs">
                <span>Recommended Standard Fit: <strong id="recommended-size" class="text-[#b80f48]">Size S (15-12-13-12-9mm)</strong></span>
                <button type="button" id="apply-mm-to-form" class="mv-btn mv-btn-dark !min-h-[38px] !px-3.5 !text-xs">Auto-Fill Form ↓</button>
            </div>
        </div>
    </div>

    <!-- MAIN CUSTOM REQUEST SUBMISSION FORM -->
    <div class="bg-white border border-[#eadadd] rounded-sm p-6 sm:p-8 max-w-3xl mx-auto">
        <div class="space-y-1.5 mb-6 border-b border-[#f2e4e7] pb-4">
            <span class="mv-eyebrow">Step 2 • Private Submission</span>
            <h2 class="font-editorial text-3xl text-[#26131a] m-0">Submit Your Custom Nail Design Request</h2>
            <p class="text-xs text-[#644a52] m-0">Inspiration photos (JPEG/PNG/WebP, max 5 MB) are stored privately outside the public web root and never reused for marketing.</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="mb-5 p-3.5 rounded-sm bg-[#fdf1f4] border border-[#b80f48]/40 text-sm text-[#960a3a]" role="alert">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($user === null): ?>
            <div class="p-6 rounded-sm bg-[#fcf7f6] border border-[#eadadd] text-center space-y-4">
                <p class="text-sm text-[#644a52] m-0">Sign in or create an account so your measurements, private photo, and studio quote remain isolated to your private account.</p>
                <a href="<?= e(url('login.php?next=' . urlencode(url('custom-request.php')))) ?>" class="mv-btn mv-btn-primary">Sign In to Submit Request</a>
            </div>
        <?php else: ?>
            <form method="post" action="<?= e(url('custom-request.php')) ?>" enctype="multipart/form-data" class="space-y-5">
                <?= csrf_field() ?>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="cr-shape" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">Nail Shape</label>
                        <select id="cr-shape" name="shape" class="w-full min-h-[46px] px-3 text-sm border border-[#eadadd] rounded-sm bg-white">
                            <?php foreach (['Almond', 'Coffin', 'Oval', 'Stiletto', 'Square'] as $s): ?>
                                <option value="<?= e($s) ?>" <?= $shapeVal === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="cr-length" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">Nail Length</label>
                        <select id="cr-length" name="length" class="w-full min-h-[46px] px-3 text-sm border border-[#eadadd] rounded-sm bg-white">
                            <?php foreach (['Short', 'Medium', 'Long', 'Extra Long'] as $l): ?>
                                <option value="<?= e($l) ?>" <?= $lengthVal === $l ? 'selected' : '' ?>><?= e($l) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="cr-colour" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">Colour Palette &amp; Finish</label>
                    <input id="cr-colour" name="colour" type="text" required value="<?= e($colourVal) ?>"
                           placeholder="e.g., Sheer Rose Quartz with micro-gold French tips"
                           class="w-full min-h-[46px] px-3.5 text-sm border border-[#eadadd] rounded-sm">
                </div>

                <div>
                    <label for="cr-measurements" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">Nail Measurements (Thumb → Pinky in mm)</label>
                    <textarea id="cr-measurements" name="measurements" rows="2" required
                              placeholder="e.g., Both Hands: Thumb 15mm, Index 12mm, Middle 13mm, Ring 12mm, Pinky 9mm (Size S)"
                              class="w-full p-3 text-sm border border-[#eadadd] rounded-sm"><?= e($measureVal) ?></textarea>
                </div>

                <div>
                    <label for="cr-notes" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">Design Details &amp; Accent Nails (Optional)</label>
                    <textarea id="cr-notes" name="design_notes" rows="3"
                              placeholder="Charms, pearls, hand-painted florals, event date, or 10-finger mix..."
                              class="w-full p-3 text-sm border border-[#eadadd] rounded-sm"><?= e($notesVal) ?></textarea>
                </div>

                <div>
                    <label for="cr-photo" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">Reference Inspiration Photo (Optional • JPEG/PNG/WebP • Max 5 MB)</label>
                    <input id="cr-photo" name="reference_photo" type="file" accept="image/jpeg,image/png,image/webp"
                           class="w-full text-sm file:mr-4 file:py-2.5 file:px-4 file:border-0 file:bg-[#f8ecef] file:text-[#b80f48] file:font-semibold file:cursor-pointer border border-[#eadadd] rounded-sm p-1.5">
                </div>

                <button type="submit" class="mv-btn mv-btn-primary w-full">Submit Private Design Request for Quote</button>
            </form>
        <?php endif; ?>
    </div>
</section>

<script src="<?= e(asset('js/nail-studio.js')) ?>" defer></script>
<?php require __DIR__ . '/src/views/footer.php'; ?>
