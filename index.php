<?php
/**
 * =============================================================================
 * MANIVERSE — Responsive Ladies' Luxury Home Page (index.php)
 * Combines editorial beauty art direction with full multi-device responsiveness
 * (360px Mobile -> 768px Tablet -> 1024px Laptop -> 1440px+ Wide Desktop):
 *   1. Full-Bleed Responsive Editorial Beauty Hero + Live Feature Strip
 *   2. The Three-Door Universe (Press-Ons | Live AR & Custom | Private Salon)
 *   3. Interactive Live Nail Shade & Shape Preview Stage
 *   4. Live DB-Backed Bestselling Press-On Collections Grid
 *   5. Responsive Salon Quick-Book Ribbon + Atelier Promise Band
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';
require_once __DIR__ . '/src/services/HomeService.php';

// Load dynamic catalogue & salon booking data from MySQL (with graceful fallback)
$featuredProducts  = get_featured_products(4);
$salonServices     = get_active_services();
$salonTechnicians  = get_active_technicians();
$interactiveShades = get_interactive_shades();
$nailShapes        = ['Almond', 'Coffin', 'Oval', 'Stiletto', 'Square'];
$minBookingDate    = date('Y-m-d', strtotime('+1 day'));

// Page SEO & active nav state
$pageTitle  = 'MANIVERSE — Your Nails, Your Universe | Luxury Press-Ons, Custom Art & Salon';
$activePage = 'home';

require __DIR__ . '/src/views/header.php';
?>

<!-- ===========================================================================
     SECTION 1: RESPONSIVE EDITORIAL BEAUTY HERO
     Reframes seamlessly across phones (86dvh), tablets, and widescreen desktops.
     =========================================================================== -->
<section class="mv-hero" aria-label="MANIVERSE Featured Collection">
    <img src="<?= e(asset('images/hero-editorial.jpg')) ?>"
         alt="Woman showcasing sculpted glossy ruby-crimson MANIVERSE almond nails with delicate gold rings"
         class="mv-hero-media"
         width="1600"
         height="900"
         fetchpriority="high">
    <div class="mv-hero-scrim" aria-hidden="true"></div>

    <div class="mv-container flex-1 flex items-end lg:items-center">
        <div class="mv-hero-content space-y-5">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[#f3d1dc] m-0">
                Issue 01 • Handcrafted Press-Ons • Custom Art • Salon
            </p>
            <h1 class="mv-hero-title text-white">
                Your Nails,<br>
                <span class="italic font-normal text-[#f9dfe7]">Your Universe.</span>
            </h1>
            <p class="text-base sm:text-lg text-[#f7eaee] max-w-lg leading-relaxed m-0">
                Salon-sculpted reusable press-on sets, made-to-measure custom nail quotations, live camera try-on, and conflict-free private salon appointments.
            </p>

            <!-- Thumb-Friendly Responsive CTA Group -->
            <div class="flex flex-col sm:flex-row gap-3 pt-2">
                <a href="<?= e(url('shop.php')) ?>" class="mv-btn mv-btn-primary">
                    Shop Press-On Sets
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                    </svg>
                </a>
                <a href="<?= e(url('try-on.php')) ?>" class="mv-btn mv-btn-outline-light">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/>
                        <circle cx="12" cy="13" r="3"/>
                    </svg>
                    Open Live Camera Try-On
                </a>
            </div>
        </div>
    </div>

    <!-- Editorial Bottom Strip (Featured Look Metadata) -->
    <div class="mv-hero-strip">
        <div class="mv-container py-3.5 flex flex-wrap items-center justify-between gap-3 text-xs sm:text-sm">
            <div class="flex items-center gap-3">
                <span class="inline-block w-3.5 h-3.5 rounded-full bg-[#9e0b3b] border border-black/15" aria-hidden="true"></span>
                <span><strong>Featured Look:</strong> Ruby Satin Couture Almond — <?= e(format_aud(38)) ?></span>
            </div>
            <div class="flex items-center gap-5 font-medium">
                <a href="<?= e(url('book.php')) ?>" class="text-[#b80f48] hover:underline underline-offset-4">Book Salon Ritual →</a>
                <button type="button" class="text-[#26131a] hover:text-[#b80f48] cursor-pointer bg-transparent border-0 p-0 font-medium" data-open-ai>
                    Ask AI Stylist
                </button>
            </div>
        </div>
    </div>
</section>

<!-- ===========================================================================
     SECTION 2: THE THREE-DOOR UNIVERSE
     Stacks cleanly into 1 column on phones and opens into 3 living portals on
     tablet & desktop — showcasing all three MANIVERSE proposal journeys.
     =========================================================================== -->
<section id="three-doors" class="mv-container py-16 lg:py-24" aria-labelledby="doors-heading">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
        <div class="space-y-2">
            <span class="mv-eyebrow">Three Signature Journeys</span>
            <h2 id="doors-heading" class="mv-section-title">Enter the MANIVERSE Atelier</h2>
        </div>
        <p class="text-sm sm:text-base text-[#644a52] max-w-md m-0">
            Shop curated press-on editions, request a private made-to-measure quote, or reserve your nail artist with live slot verification.
        </p>
    </div>

    <div class="mv-portals-grid">
        <!-- Portal 01: Ready-to-Wear Press-On Boutique -->
        <a href="<?= e(url('shop.php')) ?>" class="mv-portal-card group">
            <img src="<?= e(asset('images/portal-pressons.jpg')) ?>"
                 alt="Graceful hands wearing sheer rose-blush glazed almond press-on nails on silk satin"
                 width="900"
                 height="1200"
                 loading="lazy">
            <div class="mv-portal-overlay" aria-hidden="true"></div>
            <div class="relative z-10 p-6 sm:p-7 space-y-2">
                <span class="text-xs tracking-[0.18em] uppercase text-[#f4d4de]">01 / Ready-to-Wear</span>
                <h3 class="font-editorial text-2xl sm:text-3xl text-white m-0">Press-On Boutique</h3>
                <p class="text-sm text-[#f3e3e8] m-0">Reusable gel press-on sets across five sculpted shapes with offline checkout.</p>
                <span class="inline-flex items-center gap-1.5 pt-2 text-xs font-semibold uppercase tracking-widest text-white group-hover:text-[#f4c6d5]">
                    Explore Collection →
                </span>
            </div>
        </a>

        <!-- Portal 02: Custom Nail Art Quotes & Live AR Studio -->
        <a href="<?= e(url('custom-request.php')) ?>" class="mv-portal-card group">
            <img src="<?= e(asset('images/portal-custom-ar.jpg')) ?>"
                 alt="Couture ruby-crimson almond nails with fine gold-leaf detail against burgundy velvet"
                 width="900"
                 height="1200"
                 loading="lazy">
            <div class="mv-portal-overlay" aria-hidden="true"></div>
            <div class="relative z-10 p-6 sm:p-7 space-y-2">
                <span class="text-xs tracking-[0.18em] uppercase text-[#f4d4de]">02 / Bespoke &amp; Live AR</span>
                <h3 class="font-editorial text-2xl sm:text-3xl text-white m-0">Custom Studio &amp; Quotes</h3>
                <p class="text-sm text-[#f3e3e8] m-0">Submit 10-finger measurements &amp; inspiration photos privately — production starts only after you approve your quote.</p>
                <span class="inline-flex items-center gap-1.5 pt-2 text-xs font-semibold uppercase tracking-widest text-white group-hover:text-[#f4c6d5]">
                    Open Custom Studio →
                </span>
            </div>
        </a>

        <!-- Portal 03: Private Salon Appointments -->
        <a href="<?= e(url('book.php')) ?>" class="mv-portal-card group">
            <img src="<?= e(asset('images/portal-salon.jpg')) ?>"
                 alt="Sunlit Parisian luxury ladies manicure salon table with cream marble and pink garden roses"
                 width="900"
                 height="1200"
                 loading="lazy">
            <div class="mv-portal-overlay" aria-hidden="true"></div>
            <div class="relative z-10 p-6 sm:p-7 space-y-2">
                <span class="text-xs tracking-[0.18em] uppercase text-[#f4d4de]">03 / In-Salon Ritual</span>
                <h3 class="font-editorial text-2xl sm:text-3xl text-white m-0">Private Salon Booking</h3>
                <p class="text-sm text-[#f3e3e8] m-0">Choose your treatment, artist, and live open slot with conflict-safe confirmation.</p>
                <span class="inline-flex items-center gap-1.5 pt-2 text-xs font-semibold uppercase tracking-widest text-white group-hover:text-[#f4c6d5]">
                    Book Live Slot →
                </span>
            </div>
        </a>
    </div>
</section>

<!-- ===========================================================================
     SECTION 3: INTERACTIVE LIVE NAIL SHADE & SHAPE PREVIEW STAGE
     Mobile-first horizontal droplet swatches -> Desktop 3-column luxury stage.
     =========================================================================== -->
<section id="shade-stage" class="mv-container pb-16 lg:pb-24" aria-labelledby="stage-heading">
    <div class="mv-stage-shell">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
            <div class="space-y-2">
                <span class="mv-eyebrow">Interactive Shade Atelier</span>
                <h2 id="stage-heading" class="mv-section-title">Tap a Shade &amp; Silhouette Live</h2>
            </div>
            <p class="text-sm text-[#644a52] max-w-md m-0">
                Compare our signature lacquer shades and sculpted nail shapes instantly — on mobile, tablet, or desktop.
            </p>
        </div>

        <div class="mv-stage-grid">
            <!-- Left Zone: Tactile Lacquer Droplet Swatches -->
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-[#644a52] mb-3">1. Select Lacquer Shade</p>
                <div class="mv-swatch-list" role="group" aria-label="Choose nail lacquer shade">
                    <?php foreach ($interactiveShades as $shade): ?>
                        <?php $isDefault = ($shade['id'] === 'velvet-crimson'); ?>
                        <button type="button"
                                class="mv-swatch-btn"
                                data-shade-btn
                                data-name="<?= e($shade['name']) ?>"
                                data-hex="<?= e($shade['hex']) ?>"
                                data-tip-hex="<?= e($shade['tip_hex']) ?>"
                                data-finish="<?= e($shade['finish']) ?>"
                                data-price="<?= e(format_aud($shade['price'])) ?>"
                                data-stock="<?= (int) $shade['stock'] ?> sets in stock"
                                data-note="<?= e($shade['note']) ?>"
                                aria-pressed="<?= $isDefault ? 'true' : 'false' ?>">
                            <span class="mv-droplet" style="background-color: <?= e($shade['hex']) ?>;" aria-hidden="true"></span>
                            <span class="text-sm font-medium text-[#26131a] whitespace-nowrap"><?= e($shade['name']) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Center Zone: Live Sculpted 5-Nail Interactive Stage -->
            <div class="mv-nail-canvas">
                <div id="stage-nail-row" class="mv-nail-row" data-shape="Almond" aria-label="Live sculpted nail preview">
                    <div class="mv-nail-tip" data-finger="thumb"></div>
                    <div class="mv-nail-tip" data-finger="index"></div>
                    <div class="mv-nail-tip" data-finger="middle"></div>
                    <div class="mv-nail-tip" data-finger="ring"></div>
                    <div class="mv-nail-tip" data-finger="pinky"></div>
                </div>
                <p id="stage-shade-meta" class="mt-6 mb-0 text-xs font-semibold uppercase tracking-[0.16em] text-[#644a52]">
                    Almond • High-Gloss
                </p>
            </div>

            <!-- Right Zone: Nail Shape Selector + Live Product Details -->
            <div class="space-y-5">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-[#644a52] mb-3">2. Sculpt Silhouette</p>
                    <div class="flex flex-wrap gap-2" role="group" aria-label="Choose nail shape">
                        <?php foreach ($nailShapes as $shape): ?>
                            <button type="button"
                                    class="mv-shape-btn"
                                    data-shape-btn
                                    data-shape="<?= e($shape) ?>"
                                    aria-pressed="<?= $shape === 'Almond' ? 'true' : 'false' ?>">
                                <?= e($shape) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="bg-white border border-[#eadadd] rounded-sm p-5 space-y-3">
                    <div class="flex items-baseline justify-between gap-2">
                        <h3 id="stage-shade-name" class="font-editorial text-2xl m-0 text-[#26131a]">Velvet Crimson</h3>
                        <span id="stage-shade-price" class="text-lg font-semibold text-[#b80f48] tabular-nums">A$38</span>
                    </div>
                    <p id="stage-shade-note" class="text-sm text-[#644a52] m-0 leading-relaxed">
                        Signature MANIVERSE ruby lacquer with mirror-gloss depth.
                    </p>
                    <p id="stage-shade-stock" class="text-xs font-medium text-[#2d6a4f] m-0">32 sets in stock</p>
                    <div class="flex flex-col sm:flex-row gap-2.5 pt-2">
                        <a href="<?= e(url('try-on.php')) ?>" class="mv-btn mv-btn-primary flex-1 text-center">Try Live on Camera</a>
                        <a href="<?= e(url('shop.php')) ?>" class="mv-btn mv-btn-outline flex-1 text-center">Shop All Sets</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===========================================================================
     SECTION 4: BESTSELLING PRESS-ON SETS (Live MySQL / Seeded Catalogue Grid)
     Adapts smoothly: 1 col (360px) -> 2 col (560px+) -> 4 col (1024px+).
     =========================================================================== -->
<section id="bestsellers" class="mv-container pb-16 lg:pb-24" aria-labelledby="bestsellers-heading">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
        <div class="space-y-2">
            <span class="mv-eyebrow">Curated Ready-to-Wear</span>
            <h2 id="bestsellers-heading" class="mv-section-title">Signature Press-On Sets</h2>
        </div>
        <p class="text-sm text-[#644a52] m-0">
            10 hand-finished gel nails • Full prep kit included • Reusable up to 4 wears
        </p>
    </div>

    <div class="mv-products-grid">
        <?php foreach ($featuredProducts as $product): ?>
            <article class="mv-product-card">
                <div class="mv-product-img-wrap">
                    <img src="<?= e(url($product['image'])) ?>"
                         alt="<?= e($product['name']) ?> luxury press-on nail set"
                         width="600"
                         height="600"
                         loading="lazy">
                    <span class="absolute top-3 left-3 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider bg-white/92 text-[#26131a]">
                        <?= e($product['primary_shape']) ?>
                    </span>
                </div>

                <div class="p-5 flex-1 flex flex-col justify-between gap-4">
                    <div class="space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#644a52] m-0">
                                    <?= e($product['category']) ?>
                                </p>
                                <h3 class="font-editorial text-2xl text-[#26131a] m-0 leading-snug">
                                    <?= e($product['name']) ?>
                                </h3>
                            </div>
                            <span class="text-base font-semibold text-[#b80f48] tabular-nums whitespace-nowrap">
                                <?= e(format_aud($product['min_price'])) ?>
                            </span>
                        </div>

                        <p class="text-sm text-[#644a52] m-0 leading-relaxed">
                            <?= e($product['description']) ?>
                        </p>
                    </div>

                    <div class="space-y-3 pt-2 border-t border-[#f2e4e7]">
                        <!-- Colour Swatch Dots & Live Stock Indicator -->
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5" aria-label="Available shades">
                                <?php foreach ($product['swatches'] as $swatch): ?>
                                    <span class="w-4 h-4 rounded-full border border-black/15"
                                          style="background-color: <?= e($swatch['colour_hex']) ?>;"
                                          title="<?= e($swatch['colour']) ?>"></span>
                                <?php endforeach; ?>
                            </div>
                            <span class="text-xs font-medium text-[#2d6a4f]">
                                <?= (int) $product['total_stock'] > 0 ? 'In Stock (' . (int) $product['total_stock'] . ')' : 'Sold Out' ?>
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <a href="<?= e(url('try-on.php?hex=' . urlencode($product['swatches'][0]['colour_hex'] ?? '#9E0B3B') . '&shape=' . urlencode($product['primary_shape']) . '&finish=' . urlencode($product['primary_finish']) . '&name=' . urlencode($product['name']))) ?>" class="mv-btn mv-btn-outline !min-h-[42px] !px-3 !text-xs">Try on Hand</a>
                            <a href="<?= e(url('product.php?slug=' . urlencode($product['slug']))) ?>" class="mv-btn mv-btn-dark !min-h-[42px] !px-3 !text-xs">Select Variant</a>
                        </div>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<!-- ===========================================================================
     SECTION 5: RESPONSIVE SALON QUICK-BOOK RIBBON
     Pulls live services & nail artists from MySQL; stacks cleanly on phones.
     =========================================================================== -->
<section id="quick-book" class="mv-container pb-16 lg:pb-24" aria-labelledby="quick-book-heading">
    <div class="mv-booking-ribbon">
        <div class="max-w-2xl mb-7 space-y-2">
            <span class="text-xs font-semibold uppercase tracking-[0.18em] text-[#c9a489]">Private Salon Appointments</span>
            <h2 id="quick-book-heading" class="mv-section-title text-white">Reserve Your Salon Ritual</h2>
            <p class="text-sm sm:text-base text-[#e3cfd5] m-0">
                Select your treatment, preferred nail artist, and date. Our server checks technician shifts and prevents overlapping bookings in a single InnoDB transaction.
            </p>
        </div>

        <form id="home-quick-book-form" method="get" action="<?= e(url('book.php')) ?>" class="mv-booking-form-grid">
            <!-- Treatment Selector -->
            <div>
                <label for="qb-service" class="block text-xs font-semibold uppercase tracking-wider text-[#e8d2d9] mb-2">
                    Treatment
                </label>
                <select id="qb-service" name="service_id" class="mv-field-dark">
                    <?php foreach ($salonServices as $srv): ?>
                        <option value="<?= (int) $srv['service_id'] ?>">
                            <?= e($srv['name']) ?> (<?= (int) $srv['duration_min'] ?> min • <?= e(format_aud($srv['price'])) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Nail Artist Selector -->
            <div>
                <label for="qb-tech" class="block text-xs font-semibold uppercase tracking-wider text-[#e8d2d9] mb-2">
                    Nail Artist
                </label>
                <select id="qb-tech" name="technician_id" class="mv-field-dark">
                    <?php foreach ($salonTechnicians as $tech): ?>
                        <option value="<?= (int) $tech['technician_id'] ?>">
                            <?= e($tech['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Preferred Date Picker -->
            <div>
                <label for="qb-date" class="block text-xs font-semibold uppercase tracking-wider text-[#e8d2d9] mb-2">
                    Preferred Date
                </label>
                <input id="qb-date"
                       type="date"
                       name="booking_date"
                       min="<?= e($minBookingDate) ?>"
                       value="<?= e($minBookingDate) ?>"
                       class="mv-field-dark">
            </div>

            <!-- Submit Button -->
            <button type="submit" class="mv-btn mv-btn-primary w-full lg:w-auto whitespace-nowrap">
                Check Free Slots
            </button>
        </form>

        <!-- Accessible Inline Slot Feedback -->
        <p id="quick-book-feedback"
           class="hidden mt-5 p-4 rounded-sm bg-white/10 border border-[#c9a489]/40 text-sm text-[#fcf4f6] m-0"
           role="status"
           aria-live="polite"></p>
    </div>
</section>

<!-- ===========================================================================
     SECTION 6: ATELIER PROMISE & PRECISION SIZING HIGHLIGHTS
     =========================================================================== -->
<section id="atelier-promise" class="mv-container" aria-labelledby="promise-heading">
    <h2 id="promise-heading" class="sr-only">The MANIVERSE Atelier Promise</h2>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 border-t border-[#eadadd] pt-12">
        <div class="space-y-2">
            <span class="mv-eyebrow">Precision Fit</span>
            <h3 class="font-editorial text-2xl text-[#26131a] m-0">Millimetre Nail Sizing</h3>
            <p class="text-sm text-[#644a52] m-0 leading-relaxed">
                Standard XS–L press-on sets plus exact 10-finger custom measurements so every nail hugs your natural cuticle seamlessly.
            </p>
        </div>

        <div class="space-y-2">
            <span class="mv-eyebrow">Quote Transparency</span>
            <h3 class="font-editorial text-2xl text-[#26131a] m-0">Approve Before Crafting</h3>
            <p class="text-sm text-[#644a52] m-0 leading-relaxed">
                Every custom request receives an itemized studio quote. Production never starts until you review and approve—or request revisions.
            </p>
        </div>

        <div class="space-y-2">
            <span class="mv-eyebrow">Privacy First</span>
            <h3 class="font-editorial text-2xl text-[#26131a] m-0">Private Client Records</h3>
            <p class="text-sm text-[#644a52] m-0 leading-relaxed">
                Inspiration photos and hand measurements are stored securely outside the public web root and visible only to you and our studio owner.
            </p>
        </div>
    </div>
</section>

<?php require __DIR__ . '/src/views/footer.php'; ?>
