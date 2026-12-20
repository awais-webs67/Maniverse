<?php
/**
 * =============================================================================
 * MANIVERSE — Lookbook & "Shop This Look" Gallery (gallery.php)
 * Implements Proposal Must (Gallery) + Should (Gallery Filters) with direct
 * links to Shop, Live Camera Try-On, and Custom Nail Quotes.
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

$activeFilter = trim((string) ($_GET['filter'] ?? 'All'));

$looks = [
    [
        'title'    => 'Ruby Satin Editorial',
        'category' => 'Signature Gloss',
        'shape'    => 'Almond',
        'hex'      => '#9E0B3B',
        'finish'   => 'High-Gloss',
        'image'    => 'assets/images/hero-editorial.jpg',
        'slug'     => 'ruby-satin-couture',
        'caption'  => 'Mirror-gloss ruby almond set paired with a single pearl ring-finger accent.',
    ],
    [
        'title'    => 'Rose Silk Glaze',
        'category' => 'Sheer & Glazed',
        'shape'    => 'Almond',
        'hex'      => '#EABCC8',
        'finish'   => 'Pearl Glaze',
        'image'    => 'assets/images/portal-pressons.jpg',
        'slug'     => 'rose-quartz-glaze',
        'caption'  => 'Luminous sheer rose-blush press-ons sculpted for natural everyday radiance.',
    ],
    [
        'title'    => 'Couture Gold-Leaf Ruby',
        'category' => 'Couture Custom',
        'shape'    => 'Almond',
        'hex'      => '#9E0B3B',
        'finish'   => 'High-Gloss',
        'image'    => 'assets/images/portal-custom-ar.jpg',
        'slug'     => '',
        'caption'  => 'Bespoke hand-painted gold leaf over deep velvet crimson — available via Custom Quote.',
    ],
    [
        'title'    => 'Pearl Micro-French',
        'category' => 'Classic French',
        'shape'    => 'Oval',
        'hex'      => '#F4DDD9',
        'finish'   => 'French Tip',
        'image'    => 'assets/images/prod-pearl-french.jpg',
        'slug'     => 'pearl-micro-french',
        'caption'  => 'Crisp milky-white micro-French tips over sheer warm nude oval nails.',
    ],
    [
        'title'    => 'Champagne Velvet Chrome',
        'category' => 'Metallic & Chrome',
        'shape'    => 'Coffin',
        'hex'      => '#D6B9A5',
        'finish'   => 'Mirror Chrome',
        'image'    => 'assets/images/prod-champagne-chrome.jpg',
        'slug'     => 'champagne-chrome',
        'caption'  => 'Luminous rose-gold mirror chrome sculpted into sleek evening coffin tips.',
    ],
    [
        'title'    => 'Private Salon Sanctuary',
        'category' => 'Salon Ritual',
        'shape'    => 'Oval',
        'hex'      => '#F5E4E6',
        'finish'   => 'Pearl Glaze',
        'image'    => 'assets/images/portal-salon.jpg',
        'slug'     => '',
        'caption'  => 'Calm sunlit BIAB, Gel-X, and bridal nail preparation in our private atelier.',
    ],
];

$filters = ['All', 'Signature Gloss', 'Sheer & Glazed', 'Classic French', 'Metallic & Chrome', 'Couture Custom', 'Salon Ritual'];
$visible = $activeFilter === 'All'
    ? $looks
    : array_values(array_filter($looks, static fn(array $l): bool => $l['category'] === $activeFilter));

$pageTitle  = 'Lookbook Gallery — MANIVERSE';
$activePage = 'gallery';
require __DIR__ . '/src/views/header.php';
?>

<section class="bg-[#f8ecef] border-b border-[#eadadd] py-12 lg:py-16">
    <div class="mv-container space-y-5">
        <div class="space-y-2 max-w-2xl">
            <span class="mv-eyebrow">Editorial Nail Lookbook</span>
            <h1 class="mv-section-title">Shop This Look</h1>
            <p class="text-sm sm:text-base text-[#644a52] m-0">
                Explore real MANIVERSE finishes and silhouettes — tap any look to try it live on your own hand or request a made-to-measure custom version.
            </p>
        </div>

        <!-- Accessible Category Filter Pills -->
        <div class="flex flex-wrap gap-2" role="navigation" aria-label="Gallery style filters">
            <?php foreach ($filters as $f): ?>
                <a href="<?= e(url('gallery.php?filter=' . urlencode($f))) ?>"
                   class="mv-shape-btn !inline-flex items-center"
                   aria-pressed="<?= $activeFilter === $f ? 'true' : 'false' ?>">
                    <?= e($f) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="mv-container py-10 lg:py-14">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($visible as $look): ?>
            <article class="bg-white border border-[#eadadd] rounded-sm overflow-hidden flex flex-col">
                <div class="aspect-[4/3] overflow-hidden bg-[#f8ecef]">
                    <img src="<?= e(url($look['image'])) ?>" alt="<?= e($look['title']) ?>" class="w-full h-full object-cover" loading="lazy">
                </div>
                <div class="p-5 flex-1 flex flex-col justify-between gap-4">
                    <div class="space-y-1.5">
                        <span class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#b80f48]"><?= e($look['category']) ?></span>
                        <h2 class="font-editorial text-2xl text-[#26131a] m-0"><?= e($look['title']) ?></h2>
                        <p class="text-sm text-[#644a52] m-0"><?= e($look['caption']) ?></p>
                    </div>
                    <div class="grid grid-cols-2 gap-2 pt-3 border-t border-[#f2e4e7]">
                        <a href="<?= e(url('try-on.php?hex=' . urlencode($look['hex']) . '&shape=' . urlencode($look['shape']) . '&finish=' . urlencode($look['finish']) . '&name=' . urlencode($look['title']))) ?>"
                           class="mv-btn mv-btn-outline !min-h-[40px] !px-2 !text-xs">Try Live AR</a>
                        <?php if ($look['slug'] !== ''): ?>
                            <a href="<?= e(url('product.php?slug=' . urlencode($look['slug']))) ?>" class="mv-btn mv-btn-dark !min-h-[40px] !px-2 !text-xs">Shop Set</a>
                        <?php elseif ($look['category'] === 'Salon Ritual'): ?>
                            <a href="<?= e(url('book.php')) ?>" class="mv-btn mv-btn-dark !min-h-[40px] !px-2 !text-xs">Book Salon</a>
                        <?php else: ?>
                            <a href="<?= e(url('custom-request.php?shape=' . urlencode($look['shape']) . '&colour=' . urlencode($look['title']))) ?>" class="mv-btn mv-btn-dark !min-h-[40px] !px-2 !text-xs">Request Custom</a>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<?php require __DIR__ . '/src/views/footer.php'; ?>
