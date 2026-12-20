<?php
/**
 * =============================================================================
 * MANIVERSE — Press-On Nail Catalogue & Search Page (shop.php)
 * Implements Proposal UC02 Discovery: live search, shape/category filters,
 * skin-tone undertone swatch visualizer, real DB pricing/stock & AR deep links.
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

// Read clean filter query parameters
$search   = trim((string) ($_GET['q'] ?? ''));
$shape    = trim((string) ($_GET['shape'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));
$sort     = trim((string) ($_GET['sort'] ?? 'featured'));

$pdo = db();

// Build dynamic prepared SQL query safely
$where  = ['p.active = 1'];
$params = [];

if ($search !== '') {
    $where[]      = '(p.name LIKE :q1 OR p.description LIKE :q2 OR v.colour LIKE :q3 OR v.shape LIKE :q4)';
    $like         = '%' . $search . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
}
if ($shape !== '') {
    $where[]          = 'v.shape = :shape';
    $params[':shape'] = $shape;
}
if ($category !== '') {
    $where[]        = 'p.category = :cat';
    $params[':cat'] = $category;
}

$orderSql = match ($sort) {
    'price_asc'  => 'min_price ASC',
    'price_desc' => 'min_price DESC',
    'newest'     => 'p.product_id DESC',
    default      => 'p.featured DESC, p.product_id ASC',
};

$sql = '
    SELECT
        p.product_id, p.name, p.slug, p.category, p.description, p.image,
        MIN(v.price) AS min_price,
        MAX(v.price) AS max_price,
        SUM(v.stock_qty) AS total_stock,
        MIN(v.shape) AS primary_shape,
        MIN(v.colour_hex) AS primary_hex,
        MIN(v.finish) AS primary_finish
    FROM products p
    INNER JOIN product_variants v ON v.product_id = p.product_id
    WHERE ' . implode(' AND ', $where) . '
    GROUP BY p.product_id
    ORDER BY ' . $orderSql;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Hydrate available colour swatches & shapes per product
$swStmt = $pdo->prepare('SELECT DISTINCT colour, colour_hex, shape FROM product_variants WHERE product_id = :pid');
foreach ($products as &$prod) {
    $swStmt->execute([':pid' => (int) $prod['product_id']]);
    $prod['variants_preview'] = $swStmt->fetchAll();
}
unset($prod);

$allShapes     = ['Almond', 'Coffin', 'Oval', 'Stiletto', 'Square'];
$allCategories = ['Signature Gloss', 'Sheer & Glazed', 'Classic French', 'Metallic & Chrome'];
$skinTones     = [
    ['name' => 'Fair',   'hex' => '#F7DFD2'],
    ['name' => 'Light',  'hex' => '#ECC5AE'],
    ['name' => 'Medium', 'hex' => '#D9A483'],
    ['name' => 'Olive',  'hex' => '#C38E6B'],
    ['name' => 'Tan',    'hex' => '#9E6A4C'],
    ['name' => 'Deep',   'hex' => '#663E2C'],
];

$pageTitle  = 'Shop Press-On Nails — MANIVERSE';
$activePage = 'shop';
require __DIR__ . '/src/views/header.php';
?>

<!-- Catalogue Header Banner -->
<section class="bg-[#f8ecef] border-b border-[#eadadd] py-12 lg:py-16">
    <div class="mv-container flex flex-col lg:flex-row lg:items-end justify-between gap-6">
        <div class="space-y-2 max-w-2xl">
            <span class="mv-eyebrow">Ready-to-Wear Press-On Boutique</span>
            <h1 class="mv-section-title">Handcrafted Gel Press-On Sets</h1>
            <p class="text-sm sm:text-base text-[#644a52] m-0">
                Browse by nail silhouette, colour mood, or finish. Tap any skin-tone swatch below to preview contrast, or launch Live Camera Try-On directly on your hand.
            </p>
        </div>

        <!-- Skin-Tone Undertone Visualizer Bar -->
        <div class="bg-white border border-[#eadadd] rounded-sm p-3.5 space-y-2">
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#644a52] m-0">Skin-Tone Swatch Preview</p>
            <div class="flex items-center gap-2" role="group" aria-label="Preview nail shades on skin tone">
                <?php foreach ($skinTones as $idx => $tone): ?>
                    <button type="button"
                            class="w-7 h-7 rounded-full border-2 cursor-pointer transition-transform hover:scale-110"
                            style="background-color: <?= e($tone['hex']) ?>; border-color: <?= $idx === 1 ? '#b80f48' : 'rgba(38,19,26,0.18)' ?>;"
                            title="<?= e($tone['name']) ?> undertone"
                            aria-label="Preview <?= e($tone['name']) ?> skin tone"
                            data-skin-tone="<?= e($tone['hex']) ?>"></button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- Search, Shape & Category Filters -->
<section class="mv-container py-8">
    <form method="get" action="<?= e(url('shop.php')) ?>" class="bg-white border border-[#eadadd] rounded-sm p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
        <div class="lg:col-span-2">
            <label for="shop-q" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1">Search Sets or Shades</label>
            <input id="shop-q" name="q" type="search" value="<?= e($search) ?>" placeholder="e.g., Ruby, French, Almond, Chrome..."
                   class="w-full min-h-[44px] px-3.5 text-sm border border-[#eadadd] rounded-sm">
        </div>

        <div>
            <label for="shop-shape" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1">Nail Shape</label>
            <select id="shop-shape" name="shape" class="w-full min-h-[44px] px-3 text-sm border border-[#eadadd] rounded-sm bg-white">
                <option value="">All Shapes</option>
                <?php foreach ($allShapes as $s): ?>
                    <option value="<?= e($s) ?>" <?= $shape === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="shop-cat" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1">Collection</label>
            <select id="shop-cat" name="category" class="w-full min-h-[44px] px-3 text-sm border border-[#eadadd] rounded-sm bg-white">
                <option value="">All Collections</option>
                <?php foreach ($allCategories as $c): ?>
                    <option value="<?= e($c) ?>" <?= $category === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="mv-btn mv-btn-primary flex-1 !min-h-[44px]">Filter</button>
            <?php if ($search !== '' || $shape !== '' || $category !== ''): ?>
                <a href="<?= e(url('shop.php')) ?>" class="mv-btn mv-btn-outline !min-h-[44px] !px-3">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Results Count & Sort -->
    <div class="flex flex-wrap items-center justify-between gap-3 mt-6 mb-6 text-sm text-[#644a52]">
        <p class="m-0">Showing <strong><?= count($products) ?></strong> luxury press-on set(s)</p>
        <div class="flex items-center gap-2">
            <span>Sort:</span>
            <a href="<?= e(url('shop.php?' . http_build_query(['q' => $search, 'shape' => $shape, 'category' => $category, 'sort' => 'featured']))) ?>" class="<?= $sort === 'featured' ? 'font-semibold text-[#b80f48]' : '' ?>">Featured</a>
            <span aria-hidden="true">•</span>
            <a href="<?= e(url('shop.php?' . http_build_query(['q' => $search, 'shape' => $shape, 'category' => $category, 'sort' => 'price_asc']))) ?>" class="<?= $sort === 'price_asc' ? 'font-semibold text-[#b80f48]' : '' ?>">Price Low–High</a>
            <span aria-hidden="true">•</span>
            <a href="<?= e(url('shop.php?' . http_build_query(['q' => $search, 'shape' => $shape, 'category' => $category, 'sort' => 'price_desc']))) ?>" class="<?= $sort === 'price_desc' ? 'font-semibold text-[#b80f48]' : '' ?>">Price High–Low</a>
        </div>
    </div>

    <?php if ($products === []): ?>
        <div class="bg-white border border-[#eadadd] rounded-sm p-10 text-center space-y-4">
            <h2 class="font-editorial text-3xl text-[#26131a] m-0">No matching sets found</h2>
            <p class="text-sm text-[#644a52] m-0">Looking for a one-of-a-kind shade or shape? Request a private custom nail design instead.</p>
            <div class="flex flex-wrap justify-center gap-3">
                <a href="<?= e(url('shop.php')) ?>" class="mv-btn mv-btn-outline">View All Press-Ons</a>
                <a href="<?= e(url('custom-request.php')) ?>" class="mv-btn mv-btn-primary">Request Custom Nails</a>
            </div>
        </div>
    <?php else: ?>
        <div class="mv-products-grid">
            <?php foreach ($products as $prod): ?>
                <article class="mv-product-card">
                    <a href="<?= e(url('product.php?slug=' . urlencode($prod['slug']))) ?>" class="mv-product-img-wrap block">
                        <img src="<?= e(url($prod['image'])) ?>" alt="<?= e($prod['name']) ?>" width="600" height="600" loading="lazy">
                        <span class="absolute top-3 left-3 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider bg-white/92 text-[#26131a]">
                            <?= e($prod['primary_shape']) ?>
                        </span>
                    </a>

                    <div class="p-5 flex-1 flex flex-col justify-between gap-4">
                        <div class="space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#644a52] m-0"><?= e($prod['category']) ?></p>
                                    <h2 class="font-editorial text-2xl text-[#26131a] m-0 leading-snug">
                                        <a href="<?= e(url('product.php?slug=' . urlencode($prod['slug']))) ?>" class="hover:text-[#b80f48]">
                                            <?= e($prod['name']) ?>
                                        </a>
                                    </h2>
                                </div>
                                <span class="text-base font-semibold text-[#b80f48] tabular-nums whitespace-nowrap">
                                    <?= e(format_aud($prod['min_price'])) ?>
                                </span>
                            </div>

                            <p class="text-sm text-[#644a52] m-0 leading-relaxed"><?= e($prod['description']) ?></p>
                        </div>

                        <div class="space-y-3 pt-3 border-t border-[#f2e4e7]">
                            <!-- Skin-tone contrast preview strip -->
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 px-2.5 py-1.5 rounded-full transition-colors" data-skin-backdrop style="background-color: #ECC5AE;">
                                    <?php foreach ($prod['variants_preview'] as $vp): ?>
                                        <span class="w-4 h-5 rounded-t-full rounded-b-sm border border-black/15 shadow-sm"
                                              style="background-color: <?= e($vp['colour_hex']) ?>;"
                                              title="<?= e($vp['colour'] . ' (' . $vp['shape'] . ')') ?>"></span>
                                    <?php endforeach; ?>
                                </div>
                                <span class="text-xs font-medium <?= (int) $prod['total_stock'] > 0 ? 'text-[#2d6a4f]' : 'text-[#b80f48]' ?>">
                                    <?= (int) $prod['total_stock'] > 0 ? (int) $prod['total_stock'] . ' in stock' : 'Out of stock' ?>
                                </span>
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                <a href="<?= e(url('try-on.php?hex=' . urlencode($prod['primary_hex']) . '&shape=' . urlencode($prod['primary_shape']) . '&finish=' . urlencode($prod['primary_finish']) . '&name=' . urlencode($prod['name']))) ?>"
                                   class="mv-btn mv-btn-outline !min-h-[42px] !px-2.5 !text-xs">Try on Hand</a>
                                <a href="<?= e(url('product.php?slug=' . urlencode($prod['slug']))) ?>"
                                   class="mv-btn mv-btn-dark !min-h-[42px] !px-2.5 !text-xs">Choose Size</a>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Lightweight Skin-Tone Visualizer Script -->
<script>
document.querySelectorAll('[data-skin-tone]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const hex = btn.getAttribute('data-skin-tone');
        document.querySelectorAll('[data-skin-tone]').forEach((b) => b.style.borderColor = 'rgba(38,19,26,0.18)');
        btn.style.borderColor = '#b80f48';
        document.querySelectorAll('[data-skin-backdrop]').forEach((strip) => strip.style.backgroundColor = hex);
    });
});
</script>

<?php require __DIR__ . '/src/views/footer.php'; ?>
