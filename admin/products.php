<?php
/**
 * =============================================================================
 * MANIVERSE — Owner Products, Variants & Stock Management (admin/products.php)
 * Implements Proposal UC06: create products/variants & update prices/stock with
 * strict CSRF + InnoDB transaction + audit trail.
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
        $error = 'Invalid CSRF token. Please refresh.';
    } else {
        $act = (string) ($_POST['action'] ?? '');

        if ($act === 'update_variant') {
            $vid   = (int) ($_POST['variant_id'] ?? 0);
            $price = (float) ($_POST['price'] ?? 0);
            $stock = max(0, (int) ($_POST['stock_qty'] ?? 0));

            if ($vid > 0 && $price > 0) {
                $stmt = $pdo->prepare('UPDATE product_variants SET price = :p, stock_qty = :s WHERE variant_id = :id');
                $stmt->execute([':p' => $price, ':s' => $stock, ':id' => $vid]);
                audit_log('ADMIN_VARIANT_UPDATED', 'product_variant', $vid, sprintf('Price=%s, Stock=%d', format_aud($price), $stock));
                $notice = 'Variant #' . $vid . ' updated.';
            } else {
                $error = 'Price must be positive and stock cannot be negative.';
            }
        } elseif ($act === 'add_product') {
            $name  = trim((string) ($_POST['name'] ?? ''));
            $cat   = trim((string) ($_POST['category'] ?? 'Signature Gloss'));
            $desc  = trim((string) ($_POST['description'] ?? ''));
            $img   = trim((string) ($_POST['image'] ?? 'assets/images/prod-ruby-satin.jpg'));
            $slug  = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name) ?? '', '-'));

            if (mb_strlen($name) < 3 || $slug === '') {
                $error = 'Please enter a valid product name.';
            } else {
                try {
                    $pdo->beginTransaction();
                    $ins = $pdo->prepare('INSERT INTO products (name, slug, category, description, image, featured, active) VALUES (:n, :sl, :c, :d, :im, 0, 1)');
                    $ins->execute([':n' => $name, ':sl' => $slug, ':c' => $cat, ':d' => $desc ?: 'Hand-finished press-on nail set.', ':im' => $img]);
                    $pid = (int) $pdo->lastInsertId();

                    // Create initial variant immediately so product appears in Shop
                    $vIns = $pdo->prepare('INSERT INTO product_variants (product_id, shape, size, length, colour, colour_hex, finish, price, stock_qty) VALUES (:pid, :sh, :sz, :ln, :co, :hx, :fn, :pr, :st)');
                    $vIns->execute([
                        ':pid' => $pid,
                        ':sh'  => (string) ($_POST['shape'] ?? 'Almond'),
                        ':sz'  => (string) ($_POST['size'] ?? 'M'),
                        ':ln'  => (string) ($_POST['length'] ?? 'Medium'),
                        ':co'  => trim((string) ($_POST['colour'] ?? 'Velvet Crimson')),
                        ':hx'  => (string) ($_POST['colour_hex'] ?? '#9E0B3B'),
                        ':fn'  => (string) ($_POST['finish'] ?? 'High-Gloss'),
                        ':pr'  => max(1.0, (float) ($_POST['price'] ?? 38.00)),
                        ':st'  => max(0, (int) ($_POST['stock_qty'] ?? 10)),
                    ]);
                    $pdo->commit();
                    audit_log('ADMIN_PRODUCT_CREATED', 'product', $pid, 'Created ' . $name);
                    $notice = 'Product "' . $name . '" and its initial variant were added.';
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $error = 'Could not create product (ensure product name is unique).';
                }
            }
        }
    }
}

$variants = $pdo->query(
    'SELECT v.*, p.name AS product_name, p.category, p.active
     FROM product_variants v
     INNER JOIN products p ON p.product_id = v.product_id
     ORDER BY p.product_id ASC, v.variant_id ASC'
)->fetchAll();

$pageTitle  = 'Products & Inventory — Owner Console';
$activePage = 'admin';
$adminTab   = 'products';
require dirname(__DIR__) . '/src/views/header.php';
require dirname(__DIR__) . '/src/views/admin_nav.php';
?>

<section class="mv-container py-8 lg:py-12 space-y-8">
    <?php if ($notice !== ''): ?><div class="p-4 rounded-sm bg-[#eef7f2] border border-[#2d6a4f]/40 text-sm text-[#1b4332]"><?= e($notice) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="p-4 rounded-sm bg-[#fdf1f4] border border-[#b80f48]/40 text-sm text-[#960a3a]"><?= e($error) ?></div><?php endif; ?>

    <!-- Live Variant Price & Stock Table -->
    <div class="bg-white border border-[#eadadd] rounded-sm p-5 space-y-4">
        <h2 class="font-editorial text-2xl text-[#26131a] m-0">Active Press-On Inventory (<?= count($variants) ?> Variants)</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-[#eadadd] text-[#644a52] uppercase">
                        <th class="py-2.5">Product</th>
                        <th>Shape / Size / Shade</th>
                        <th>Price (AUD)</th>
                        <th>Stock Qty</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($variants as $v): ?>
                        <tr class="border-b border-[#f5ebee]">
                            <td class="py-3 font-semibold text-[#26131a]"><?= e($v['product_name']) ?></td>
                            <td>
                                <span class="inline-block w-3 h-3 rounded-full align-middle mr-1 border border-black/15" style="background:<?= e($v['colour_hex']) ?>"></span>
                                <?= e($v['colour'] . ' • ' . $v['shape'] . ' • ' . $v['size'] . ' (' . $v['length'] . ')') ?>
                            </td>
                            <td colspan="3">
                                <form method="post" action="<?= e(url('admin/products.php')) ?>" class="flex flex-wrap items-center justify-end gap-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update_variant">
                                    <input type="hidden" name="variant_id" value="<?= (int) $v['variant_id'] ?>">
                                    <input type="number" step="0.50" min="1" name="price" value="<?= e((string) $v['price']) ?>" aria-label="Price" class="w-24 px-2 py-1.5 border border-[#eadadd] rounded-sm">
                                    <input type="number" min="0" name="stock_qty" value="<?= (int) $v['stock_qty'] ?>" aria-label="Stock quantity" class="w-20 px-2 py-1.5 border border-[#eadadd] rounded-sm">
                                    <button type="submit" class="mv-btn mv-btn-dark !min-h-[34px] !px-3 !text-xs">Save</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add New Product + Initial Variant Form -->
    <form method="post" action="<?= e(url('admin/products.php')) ?>" class="bg-white border border-[#eadadd] rounded-sm p-6 space-y-4">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_product">
        <h2 class="font-editorial text-2xl text-[#26131a] m-0">Add New Press-On Product</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <input name="name" required placeholder="Product Name (e.g. Ballet Slipper)" class="min-h-[42px] px-3 text-sm border border-[#eadadd] rounded-sm">
            <select name="category" class="min-h-[42px] px-3 text-sm border border-[#eadadd] rounded-sm bg-white">
                <option>Signature Gloss</option><option>Sheer &amp; Glazed</option><option>Classic French</option><option>Metallic &amp; Chrome</option>
            </select>
            <input name="colour" required placeholder="Initial Shade (e.g. Dusty Rose)" class="min-h-[42px] px-3 text-sm border border-[#eadadd] rounded-sm">
            <input name="colour_hex" type="color" value="#B81449" class="min-h-[42px] w-full px-1 border border-[#eadadd] rounded-sm">
            <select name="shape" class="min-h-[42px] px-3 text-sm border border-[#eadadd] rounded-sm bg-white">
                <option>Almond</option><option>Coffin</option><option>Oval</option><option>Stiletto</option><option>Square</option>
            </select>
            <select name="size" class="min-h-[42px] px-3 text-sm border border-[#eadadd] rounded-sm bg-white">
                <option>XS</option><option>S</option><option selected>M</option><option>L</option>
            </select>
            <input name="price" type="number" step="0.50" min="1" value="38.00" placeholder="Price AUD" class="min-h-[42px] px-3 text-sm border border-[#eadadd] rounded-sm">
            <input name="stock_qty" type="number" min="0" value="15" placeholder="Stock" class="min-h-[42px] px-3 text-sm border border-[#eadadd] rounded-sm">
        </div>
        <textarea name="description" rows="2" placeholder="Short luxury product description..." class="w-full p-3 text-sm border border-[#eadadd] rounded-sm"></textarea>
        <button type="submit" class="mv-btn mv-btn-primary">Create Product &amp; Variant</button>
    </form>
</section>

<?php require dirname(__DIR__) . '/src/views/footer.php'; ?>
