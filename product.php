<?php
/**
 * =============================================================================
 * MANIVERSE — Product Detail & Variant Selector Page (product.php)
 * Implements Proposal UC02: displays live variant prices/stock, Nail Sizing
 * Guide modal, Live Camera Try-On deep link, and AJAX Add-to-Bag (/api/cart.php).
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$pdo  = db();

$stmt = $pdo->prepare('SELECT * FROM products WHERE slug = :slug AND active = 1 LIMIT 1');
$stmt->execute([':slug' => $slug]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product Not Found — MANIVERSE';
    require __DIR__ . '/src/views/header.php';
    echo '<section class="mv-container py-20 text-center space-y-4"><h1 class="mv-section-title">Press-On Set Not Found</h1><p class="text-[#644a52]">This set may have been archived.</p><a href="' . e(url('shop.php')) . '" class="mv-btn mv-btn-primary">Back to Shop</a></section>';
    require __DIR__ . '/src/views/footer.php';
    exit;
}

// Fetch all variants belonging to this product
$vStmt = $pdo->prepare(
    'SELECT variant_id, shape, size, length, colour, colour_hex, finish, price, stock_qty
     FROM product_variants
     WHERE product_id = :pid
     ORDER BY variant_id ASC'
);
$vStmt->execute([':pid' => (int) $product['product_id']]);
$variants = $vStmt->fetchAll();

$firstVariant = $variants[0] ?? null;

$pageTitle  = $product['name'] . ' — MANIVERSE';
$activePage = 'shop';
require __DIR__ . '/src/views/header.php';
?>

<section class="mv-container py-10 lg:py-16">
    <!-- Breadcrumb Trail -->
    <nav aria-label="Breadcrumb" class="text-xs text-[#644a52] mb-6 flex items-center gap-2">
        <a href="<?= e(url('index.php')) ?>" class="hover:text-[#b80f48]">Home</a>
        <span aria-hidden="true">/</span>
        <a href="<?= e(url('shop.php')) ?>" class="hover:text-[#b80f48]">Press-On Shop</a>
        <span aria-hidden="true">/</span>
        <span class="text-[#26131a] font-medium"><?= e($product['name']) ?></span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 lg:gap-14 items-start">
        <!-- Left: Studio Product Image & Live AR CTA -->
        <div class="space-y-4">
            <div class="aspect-square bg-[#f8ecef] border border-[#eadadd] rounded-sm overflow-hidden">
                <img src="<?= e(url($product['image'])) ?>" alt="<?= e($product['name']) ?>" class="w-full h-full object-cover">
            </div>

            <div class="grid grid-cols-3 gap-3 text-center text-xs text-[#644a52]">
                <div class="bg-white border border-[#eadadd] p-3 rounded-sm">
                    <strong class="block text-[#26131a]">10 Hand-Finished</strong>
                    Salon-grade gel nails
                </div>
                <div class="bg-white border border-[#eadadd] p-3 rounded-sm">
                    <strong class="block text-[#26131a]">Reusable 4×</strong>
                    Glue &amp; sticky tabs included
                </div>
                <div class="bg-white border border-[#eadadd] p-3 rounded-sm">
                    <strong class="block text-[#26131a]">Offline Pay</strong>
                    Cash, Bank or In-Salon
                </div>
            </div>
        </div>

        <!-- Right: Live Variant Picker, Pricing, Stock & AJAX Add-to-Bag -->
        <div class="bg-white border border-[#eadadd] rounded-sm p-6 sm:p-8 space-y-6">
            <div class="space-y-2 border-b border-[#f2e4e7] pb-5">
                <span class="mv-eyebrow"><?= e($product['category']) ?></span>
                <h1 class="mv-section-title"><?= e($product['name']) ?></h1>
                <div class="flex items-baseline gap-4 pt-1">
                    <span id="pd-price" class="text-2xl font-semibold text-[#b80f48] tabular-nums">
                        <?= $firstVariant ? e(format_aud($firstVariant['price'])) : 'A$0' ?>
                    </span>
                    <span id="pd-stock" class="text-xs font-semibold uppercase tracking-wider text-[#2d6a4f]">
                        <?= $firstVariant && (int) $firstVariant['stock_qty'] > 0 ? 'In Stock (' . (int) $firstVariant['stock_qty'] . ' left)' : 'Out of Stock' ?>
                    </span>
                </div>
                <p class="text-sm text-[#644a52] leading-relaxed m-0 pt-2"><?= e($product['description']) ?></p>
            </div>

            <?php if ($variants !== []): ?>
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <label for="variant-select" class="text-xs font-semibold uppercase tracking-wider text-[#644a52]">
                            Choose Variant (Shape • Size • Length • Shade)
                        </label>
                        <button type="button" id="open-sizing-modal" class="text-xs font-semibold text-[#b80f48] underline underline-offset-4 bg-transparent border-0 cursor-pointer">
                            Nail Sizing Guide
                        </button>
                    </div>

                    <!-- Interactive Variant Cards (Accessible Radio Group feel) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5" id="variant-cards">
                        <?php foreach ($variants as $idx => $v): ?>
                            <button type="button"
                                    class="text-left p-3.5 rounded-sm border transition-all cursor-pointer flex items-center gap-3 <?= $idx === 0 ? 'border-[#b80f48] bg-[#f8ecef]' : 'border-[#eadadd] bg-white hover:border-[#b80f48]' ?>"
                                    data-variant-btn
                                    data-id="<?= (int) $v['variant_id'] ?>"
                                    data-price="<?= e(format_aud($v['price'])) ?>"
                                    data-stock="<?= (int) $v['stock_qty'] ?>"
                                    data-shape="<?= e($v['shape']) ?>"
                                    data-hex="<?= e($v['colour_hex']) ?>"
                                    data-finish="<?= e($v['finish']) ?>"
                                    data-label="<?= e($v['colour'] . ' • ' . $v['shape'] . ' (' . $v['size'] . ', ' . $v['length'] . ')') ?>">
                                <span class="w-7 h-7 rounded-full border border-black/15 shrink-0" style="background-color: <?= e($v['colour_hex']) ?>;"></span>
                                <span class="text-xs leading-snug">
                                    <strong class="block text-sm text-[#26131a]"><?= e($v['colour']) ?></strong>
                                    <?= e($v['shape']) ?> • Size <?= e($v['size']) ?> • <?= e($v['length']) ?><br>
                                    <span class="font-semibold text-[#b80f48]"><?= e(format_aud($v['price'])) ?></span>
                                    <span class="text-[#644a52]"> • <?= (int) $v['stock_qty'] > 0 ? (int) $v['stock_qty'] . ' left' : 'Sold out' ?></span>
                                </span>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <!-- Quantity + Add to Bag + Live Camera Try-On -->
                    <div class="flex flex-col sm:flex-row gap-3 pt-2">
                        <div class="flex items-center border border-[#eadadd] rounded-sm">
                            <label for="pd-qty" class="sr-only">Quantity</label>
                            <input id="pd-qty" type="number" min="1" max="<?= (int) ($firstVariant['stock_qty'] ?? 1) ?>" value="1"
                                   class="w-20 min-h-[46px] text-center text-sm font-semibold border-0">
                        </div>

                        <button type="button" id="add-to-bag-btn" class="mv-btn mv-btn-primary flex-1">
                            Add to Shopping Bag
                        </button>

                        <a id="pd-tryon-link"
                           href="<?= e(url('try-on.php?hex=' . urlencode($firstVariant['colour_hex']) . '&shape=' . urlencode($firstVariant['shape']) . '&finish=' . urlencode($firstVariant['finish']) . '&name=' . urlencode($product['name']))) ?>"
                           class="mv-btn mv-btn-outline">
                            Try Live on Hand
                        </a>
                    </div>

                    <p id="pd-feedback" class="hidden p-3.5 rounded-sm text-sm m-0" role="status" aria-live="polite"></p>
                </div>
            <?php endif; ?>

            <div class="pt-4 border-t border-[#f2e4e7] text-xs text-[#644a52] space-y-1">
                <p class="m-0"><strong>Need mixed finger sizes or custom art?</strong> <a href="<?= e(url('custom-request.php')) ?>" class="text-[#b80f48] font-semibold underline">Start a Custom Nail Quote →</a></p>
            </div>
        </div>
    </div>
</section>

<!-- Native <dialog> Nail Sizing Guide Modal -->
<dialog id="sizing-guide-dialog" class="mv-ai-dialog !h-auto !max-w-lg !m-auto !rounded-sm" closedby="any" aria-labelledby="sizing-title">
    <div class="flex items-center justify-between px-5 py-4 bg-[#240d17] text-white">
        <h1 id="sizing-title" class="font-editorial text-2xl m-0">MANIVERSE Nail Sizing Guide (mm)</h1>
        <form method="dialog"><button type="submit" class="mv-icon-btn text-white" aria-label="Close sizing guide">&times;</button></form>
    </div>
    <div class="p-5 space-y-4 text-sm text-[#26131a]">
        <p class="m-0 text-[#644a52]">Measure the widest horizontal point of each natural nail bed in millimetres using soft tape or our interactive ruler on the Custom Studio page.</p>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-[#eadadd] text-[#644a52] uppercase">
                        <th class="py-2">Size</th><th>Thumb</th><th>Index</th><th>Middle</th><th>Ring</th><th>Pinky</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="border-b border-[#f3e6e9]"><td class="py-2 font-semibold">XS</td><td>14mm</td><td>11mm</td><td>12mm</td><td>11mm</td><td>8mm</td></tr>
                    <tr class="border-b border-[#f3e6e9]"><td class="py-2 font-semibold">S</td><td>15mm</td><td>12mm</td><td>13mm</td><td>12mm</td><td>9mm</td></tr>
                    <tr class="border-b border-[#f3e6e9]"><td class="py-2 font-semibold">M</td><td>16mm</td><td>13mm</td><td>14mm</td><td>13mm</td><td>10mm</td></tr>
                    <tr><td class="py-2 font-semibold">L</td><td>18mm</td><td>14mm</td><td>15mm</td><td>14mm</td><td>11mm</td></tr>
                </tbody>
            </table>
        </div>
        <a href="<?= e(url('custom-request.php')) ?>" class="mv-btn mv-btn-primary w-full">Open Digital Coin/Card Calibrated Ruler</a>
    </div>
</dialog>

<script>
(() => {
    let selectedVariantId = <?= (int) ($firstVariant['variant_id'] ?? 0) ?>;
    const priceEl   = document.getElementById('pd-price');
    const stockEl   = document.getElementById('pd-stock');
    const qtyEl     = document.getElementById('pd-qty');
    const addBtn    = document.getElementById('add-to-bag-btn');
    const tryonLink = document.getElementById('pd-tryon-link');
    const fb        = document.getElementById('pd-feedback');
    const csrf      = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    // Handle variant button switching
    document.querySelectorAll('[data-variant-btn]').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('[data-variant-btn]').forEach((b) => {
                b.classList.remove('border-[#b80f48]', 'bg-[#f8ecef]');
                b.classList.add('border-[#eadadd]', 'bg-white');
            });
            btn.classList.remove('border-[#eadadd]', 'bg-white');
            btn.classList.add('border-[#b80f48]', 'bg-[#f8ecef]');

            selectedVariantId = parseInt(btn.dataset.id || '0', 10);
            const stock = parseInt(btn.dataset.stock || '0', 10);
            if (priceEl) priceEl.textContent = btn.dataset.price || '';
            if (stockEl) {
                stockEl.textContent = stock > 0 ? `In Stock (${stock} left)` : 'Out of Stock';
                stockEl.className = stock > 0
                    ? 'text-xs font-semibold uppercase tracking-wider text-[#2d6a4f]'
                    : 'text-xs font-semibold uppercase tracking-wider text-[#b80f48]';
            }
            if (qtyEl) {
                qtyEl.max = String(Math.max(1, stock));
                qtyEl.value = '1';
            }
            if (addBtn) addBtn.disabled = stock <= 0;
            if (tryonLink) {
                const params = new URLSearchParams({
                    hex: btn.dataset.hex || '#9E0B3B',
                    shape: btn.dataset.shape || 'Almond',
                    finish: btn.dataset.finish || 'High-Gloss',
                    name: <?= json_encode($product['name']) ?>
                });
                tryonLink.href = <?= json_encode(url('try-on.php')) ?> + '?' + params.toString();
            }
        });
    });

    // AJAX Add-to-Bag handler
    addBtn?.addEventListener('click', async () => {
        const qty = Math.max(1, parseInt(qtyEl?.value || '1', 10));
        addBtn.disabled = true;
        try {
            const res = await fetch(<?= json_encode(url('api/cart.php')) ?>, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
                body: JSON.stringify({ action: 'add', variant_id: selectedVariantId, qty })
            });
            const data = await res.json();
            fb.classList.remove('hidden');
            if (data.ok) {
                fb.className = 'p-3.5 rounded-sm text-sm bg-[#eef7f2] border border-[#2d6a4f]/30 text-[#1b4332]';
                fb.innerHTML = 'Added to your bag! <a href="' + <?= json_encode(url('cart.php')) ?> + '" class="font-semibold underline ml-2">View Bag &amp; Checkout →</a>';
                const badge = document.getElementById('nav-cart-count');
                if (badge && data.cart) badge.textContent = String(data.cart.count);
            } else {
                fb.className = 'p-3.5 rounded-sm text-sm bg-[#fdf1f4] border border-[#b80f48]/40 text-[#960a3a]';
                fb.textContent = data.error || 'Could not add item.';
            }
        } catch (err) {
            fb.classList.remove('hidden');
            fb.textContent = 'Network error adding to bag.';
        } finally {
            addBtn.disabled = false;
        }
    });

    // Open Sizing Guide native <dialog>
    const sizingModal = document.getElementById('sizing-guide-dialog');
    document.getElementById('open-sizing-modal')?.addEventListener('click', () => sizingModal?.showModal());
})();
</script>

<?php require __DIR__ . '/src/views/footer.php'; ?>
