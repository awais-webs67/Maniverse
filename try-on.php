<?php
/**
 * =============================================================================
 * MANIVERSE — Zero-Buffer Live Camera Virtual Nail Try-On Studio (try-on.php)
 * Real-time client-side WebGL AR powered by MediaPipe HandLandmarker:
 *  - Detects 1 or 2 hands in ANY pose, tilt, or distance at 30-60 FPS locally
 *  - Zero server round-trips & zero buffering after one-time model load
 *  - Supports all 5 nail shapes, 3 lengths, 5 finishes, mirror/camera flip,
 *    before/after split slider, snapshot download & Upload-Photo fallback
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';
require_once __DIR__ . '/src/services/HomeService.php';

$shades = get_interactive_shades();

// Pre-load design if navigated from a specific press-on product card
$initHex    = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($_GET['hex'] ?? '')) ? (string) $_GET['hex'] : '#9E0B3B';
$initShape  = in_array((string) ($_GET['shape'] ?? ''), ['Almond', 'Coffin', 'Oval', 'Stiletto', 'Square'], true) ? (string) $_GET['shape'] : 'Almond';
$initFinish = (string) ($_GET['finish'] ?? 'High-Gloss');
$initName   = trim((string) ($_GET['name'] ?? 'Velvet Crimson'));

$pageTitle  = 'Live Camera Virtual Nail Try-On — MANIVERSE';
$activePage = 'try-on';
require __DIR__ . '/src/views/header.php';
?>

<section class="bg-[#240d17] text-white py-10 lg:py-12 border-b border-[rgba(201,164,137,0.28)]">
    <div class="mv-container flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div class="space-y-2 max-w-2xl">
            <span class="text-xs font-semibold uppercase tracking-[0.18em] text-[#c9a489]">Zero-Buffer Browser WebGL AR</span>
            <h1 class="mv-section-title text-white">Live Camera Virtual Nail Try-On</h1>
            <p class="text-sm text-[#e3cfd5] m-0">
                Open your camera and hold up your hand in any pose — MANIVERSE tracks every fingertip locally on your device at up to 60 FPS with zero loading delay. No webcam? Upload a hand photo instead.
            </p>
        </div>
        <div class="text-xs text-[#decad0] bg-white/10 border border-white/15 rounded-sm px-4 py-2.5">
            <strong>100% Private:</strong> Camera video never leaves your device.
        </div>
    </div>
</section>

<section class="mv-container py-8 lg:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
        <!-- Left 8 Cols: Live AR Viewport Canvas -->
        <div class="lg:col-span-8 space-y-4">
            <div class="relative bg-[#16080f] border border-[#eadadd] rounded-sm overflow-hidden aspect-[4/3] sm:aspect-[16/10] flex items-center justify-center">
                <!-- Hidden raw camera video feed & image element for photo fallback -->
                <video id="ar-video" playsinline muted class="hidden"></video>
                <img id="ar-photo-source" alt="" class="hidden">

                <!-- Real-Time Rendered Output Canvas -->
                <canvas id="ar-canvas" class="w-full h-full object-cover"></canvas>

                <!-- Clean Initial Overlay Before Camera Starts -->
                <div id="ar-start-overlay" class="absolute inset-0 flex flex-col items-center justify-center p-6 text-center bg-gradient-to-b from-[#240d17]/90 to-[#16080f]/95 text-white space-y-5">
                    <div class="w-16 h-16 rounded-full bg-white/10 border border-[#c9a489]/60 flex items-center justify-center">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#f4d4de" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/>
                            <circle cx="12" cy="13" r="3"/>
                        </svg>
                    </div>
                    <div class="space-y-1.5 max-w-md">
                        <h2 class="font-editorial text-3xl text-white m-0">Hold Your Hand Up in Any Pose</h2>
                        <p class="text-sm text-[#e3cfd5] m-0">
                            Works with 1 or 2 hands, rotated or tilted. Switch shades, shapes, and lengths live with zero lag.
                        </p>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-3 w-full max-w-md justify-center">
                        <button type="button" id="ar-start-camera-btn" class="mv-btn mv-btn-primary">
                            Start Live Camera
                        </button>
                        <label class="mv-btn mv-btn-outline-light cursor-pointer">
                            Upload Hand Photo
                            <input id="ar-photo-input" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only">
                        </label>
                    </div>
                    <p id="ar-status-text" class="text-xs text-[#c9a489] m-0" role="status" aria-live="polite">
                        Ready — click Start Live Camera to initialize real-time hand tracking.
                    </p>
                </div>

                <!-- Top Live HUD Bar (Visible When Active) -->
                <div id="ar-hud" class="hidden absolute top-3 left-3 right-3 flex flex-wrap items-center justify-between gap-2 pointer-events-none">
                    <span id="ar-live-badge" class="pointer-events-auto inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-[#240d17]/80 text-white text-xs font-medium backdrop-blur-md">
                        <span class="w-2 h-2 rounded-full bg-[#2ec4b6]"></span>
                        <span id="ar-fps-label">Tracking Ready</span>
                    </span>

                    <div class="pointer-events-auto flex items-center gap-2">
                        <button type="button" id="ar-mirror-btn" class="px-3 py-1.5 rounded-full bg-[#240d17]/80 text-white text-xs border border-white/20 cursor-pointer">Mirror</button>
                        <button type="button" id="ar-flip-btn" class="px-3 py-1.5 rounded-full bg-[#240d17]/80 text-white text-xs border border-white/20 cursor-pointer">Flip Camera</button>
                        <button type="button" id="ar-stop-btn" class="px-3 py-1.5 rounded-full bg-[#b80f48] text-white text-xs border-0 cursor-pointer">Stop</button>
                    </div>
                </div>
            </div>

            <!-- Action Toolbar Under Viewport -->
            <div class="bg-white border border-[#eadadd] rounded-sm p-4 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3 flex-1">
                    <label for="ar-split-slider" class="text-xs font-semibold uppercase tracking-wider text-[#644a52] whitespace-nowrap">Before / After</label>
                    <input id="ar-split-slider" type="range" min="0" max="100" value="100" class="w-full accent-[#b80f48]">
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" id="ar-snapshot-btn" class="mv-btn mv-btn-outline !min-h-[40px] !px-4 !text-xs">Save Snapshot PNG</button>
                    <a id="ar-send-custom-link" href="<?= e(url('custom-request.php')) ?>" class="mv-btn mv-btn-primary !min-h-[40px] !px-4 !text-xs">Order This Custom Look →</a>
                </div>
            </div>
        </div>

        <!-- Right 4 Cols: Live Nail Shade, Shape, Length & Finish Controls -->
        <aside class="lg:col-span-4 bg-white border border-[#eadadd] rounded-sm p-5 sm:p-6 space-y-6"
               id="ar-controls"
               data-init-hex="<?= e($initHex) ?>"
               data-init-shape="<?= e($initShape) ?>"
               data-init-finish="<?= e($initFinish) ?>"
               data-init-name="<?= e($initName) ?>"
               data-custom-base="<?= e(url('custom-request.php')) ?>">

            <div class="border-b border-[#f2e4e7] pb-4">
                <span class="mv-eyebrow">Active Virtual Design</span>
                <h2 id="ar-active-name" class="font-editorial text-3xl text-[#26131a] m-0"><?= e($initName) ?></h2>
                <p id="ar-active-summary" class="text-xs text-[#644a52] m-0 mt-1"><?= e($initShape . ' • Medium • ' . $initFinish) ?></p>
            </div>

            <!-- 1. Shade Swatches + Custom Color Picker -->
            <div class="space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-[#644a52]">1. Lacquer Shade</span>
                    <label class="text-xs text-[#b80f48] font-medium flex items-center gap-1.5 cursor-pointer">
                        Custom Shade
                        <input id="ar-custom-color" type="color" value="<?= e($initHex) ?>" class="w-6 h-6 border-0 bg-transparent cursor-pointer">
                    </label>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <?php foreach ($shades as $sh): ?>
                        <button type="button"
                                class="p-2 rounded-sm border text-left flex items-center gap-2 cursor-pointer text-xs transition-all <?= strcasecmp($sh['hex'], $initHex) === 0 ? 'border-[#b80f48] bg-[#f8ecef]' : 'border-[#eadadd] bg-white hover:border-[#b80f48]' ?>"
                                data-ar-shade
                                data-name="<?= e($sh['name']) ?>"
                                data-hex="<?= e($sh['hex']) ?>"
                                data-tip="<?= e($sh['tip_hex']) ?>"
                                data-finish="<?= e($sh['finish']) ?>">
                            <span class="w-5 h-5 rounded-full border border-black/15 shrink-0" style="background-color: <?= e($sh['hex']) ?>;"></span>
                            <span class="truncate font-medium text-[#26131a]"><?= e($sh['name']) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- 2. Nail Shape Selector -->
            <div class="space-y-2">
                <span class="block text-xs font-semibold uppercase tracking-wider text-[#644a52]">2. Nail Silhouette</span>
                <div class="flex flex-wrap gap-2">
                    <?php foreach (['Almond', 'Coffin', 'Oval', 'Stiletto', 'Square'] as $shapeOpt): ?>
                        <button type="button"
                                class="mv-shape-btn !min-h-[40px]"
                                data-ar-shape="<?= e($shapeOpt) ?>"
                                aria-pressed="<?= $shapeOpt === $initShape ? 'true' : 'false' ?>">
                            <?= e($shapeOpt) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- 3. Nail Length Selector -->
            <div class="space-y-2">
                <span class="block text-xs font-semibold uppercase tracking-wider text-[#644a52]">3. Nail Length</span>
                <div class="grid grid-cols-3 gap-2">
                    <?php foreach (['Short', 'Medium', 'Long'] as $lenOpt): ?>
                        <button type="button"
                                class="mv-shape-btn !min-h-[40px]"
                                data-ar-length="<?= e($lenOpt) ?>"
                                aria-pressed="<?= $lenOpt === 'Medium' ? 'true' : 'false' ?>">
                            <?= e($lenOpt) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- 4. Surface Finish Selector -->
            <div class="space-y-2">
                <span class="block text-xs font-semibold uppercase tracking-wider text-[#644a52]">4. Surface Finish</span>
                <div class="flex flex-wrap gap-2">
                    <?php foreach (['High-Gloss', 'Pearl Glaze', 'Mirror Chrome', 'French Tip', 'Velvet Matte'] as $finOpt): ?>
                        <button type="button"
                                class="mv-shape-btn !min-h-[40px]"
                                data-ar-finish="<?= e($finOpt) ?>"
                                aria-pressed="<?= $finOpt === $initFinish ? 'true' : 'false' ?>">
                            <?= e($finOpt) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- 5. Realistic Opacity / Lighting Blend Slider -->
            <div class="space-y-1.5 pt-2 border-t border-[#f2e4e7]">
                <div class="flex justify-between text-xs text-[#644a52]">
                    <label for="ar-opacity">Lacquer Opacity &amp; Blend</label>
                    <span id="ar-opacity-val">92%</span>
                </div>
                <input id="ar-opacity" type="range" min="45" max="100" value="92" class="w-full accent-[#b80f48]">
            </div>
        </aside>
    </div>
</section>

<!-- Client-Side Zero-Buffer MediaPipe HandLandmarker AR Engine (ES Module) -->
<script type="module" src="<?= e(asset('js/ar-tryon.js')) ?>"></script>

<?php require __DIR__ . '/src/views/footer.php'; ?>
