<?php
/**
 * =============================================================================
 * MANIVERSE — AJAX Shopping Bag & Transactional Offline Checkout (cart.php)
 * Implements Proposal UC02 & Figure 7:
 *  - Live AJAX quantity updates, item removal & coupon validation (MANI10)
 *  - Offline checkout requiring login (Cash on Delivery / Bank Transfer / In-Salon)
 *  - Atomic InnoDB transaction locking variants, verifying stock >= qty & saving unit_price
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';
require_once __DIR__ . '/src/services/OrderService.php';

$checkoutError   = '';
$checkoutSuccess = null;
$user            = current_user();

// Process Offline Checkout Form POST
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'checkout') {
    $user = require_login(false);

    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $checkoutError = 'Session expired. Please refresh and confirm your order again.';
    } else {
        $address       = trim((string) ($_POST['address'] ?? ''));
        $paymentMethod = trim((string) ($_POST['payment_method'] ?? 'Cash on Delivery'));
        $result        = place_order((int) $user['user_id'], $address, $paymentMethod);

        if ($result['ok']) {
            $checkoutSuccess = $result;
        } else {
            $checkoutError = (string) ($result['error'] ?? 'Could not place order.');
        }
    }
}

$cart       = get_cart_summary();
$pageTitle  = 'Shopping Bag & Checkout — MANIVERSE';
$activePage = 'cart';
require __DIR__ . '/src/views/header.php';
?>

<section class="mv-container py-12 lg:py-16">
    <div class="mb-8 space-y-2">
        <span class="mv-eyebrow">Your Bag &amp; Offline Checkout</span>
        <h1 class="mv-section-title">Shopping Bag</h1>
    </div>

    <?php if ($checkoutSuccess !== null): ?>
        <!-- Order Confirmation State (Proposal Figure 7) -->
        <div class="bg-white border border-[#2d6a4f]/40 rounded-sm p-8 max-w-2xl space-y-4">
            <span class="inline-block px-3 py-1 text-xs font-semibold uppercase tracking-wider bg-[#eef7f2] text-[#1b4332]">
                Order Confirmed • Payment Status: Unpaid (Offline)
            </span>
            <h2 class="font-editorial text-3xl text-[#26131a] m-0">
                Thank you! Order #<?= (int) $checkoutSuccess['order_id'] ?> has been placed.
            </h2>
            <p class="text-sm text-[#644a52] m-0">
                Your server-verified total is <strong><?= e(format_aud($checkoutSuccess['total'])) ?></strong> and your press-on stock has been reserved atomically. You can track your order and payment status anytime inside your Account portal.
            </p>
            <div class="flex flex-wrap gap-3 pt-2">
                <a href="<?= e(url('account.php')) ?>" class="mv-btn mv-btn-primary">View My Order History</a>
                <a href="<?= e(url('shop.php')) ?>" class="mv-btn mv-btn-outline">Continue Shopping</a>
            </div>
        </div>
    <?php elseif ($cart['items'] === []): ?>
        <div class="bg-white border border-[#eadadd] rounded-sm p-12 text-center space-y-4">
            <h2 class="font-editorial text-3xl text-[#26131a] m-0">Your shopping bag is empty</h2>
            <p class="text-sm text-[#644a52] m-0">Explore our handcrafted press-on collections or preview shades live on your hand.</p>
            <div class="flex flex-wrap justify-center gap-3">
                <a href="<?= e(url('shop.php')) ?>" class="mv-btn mv-btn-primary">Shop Press-On Sets</a>
                <a href="<?= e(url('try-on.php')) ?>" class="mv-btn mv-btn-outline">Open Live Camera Try-On</a>
            </div>
        </div>
    <?php else: ?>
        <?php if ($checkoutError !== ''): ?>
            <div class="mb-6 p-4 rounded-sm bg-[#fdf1f4] border border-[#b80f48]/40 text-sm text-[#960a3a]" role="alert">
                <?= e($checkoutError) ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
            <!-- Left 2 Cols: Cart Items & Coupon -->
            <div class="lg:col-span-2 space-y-4" id="cart-items-list">
                <?php foreach ($cart['items'] as $item): ?>
                    <div class="bg-white border border-[#eadadd] rounded-sm p-4 sm:p-5 flex flex-col sm:flex-row gap-4 items-start sm:items-center" data-cart-row="<?= (int) $item['variant_id'] ?>">
                        <img src="<?= e(url($item['image'])) ?>" alt="<?= e($item['product_name']) ?>" class="w-24 h-24 object-cover rounded-sm border border-[#eadadd] shrink-0">

                        <div class="flex-1 space-y-1">
                            <h2 class="font-editorial text-2xl text-[#26131a] m-0">
                                <a href="<?= e(url('product.php?slug=' . urlencode($item['slug']))) ?>" class="hover:text-[#b80f48]">
                                    <?= e($item['product_name']) ?>
                                </a>
                            </h2>
                            <p class="text-xs text-[#644a52] m-0">
                                <?= e($item['colour']) ?> • <?= e($item['shape']) ?> • Size <?= e($item['size']) ?> • <?= e($item['length']) ?>
                            </p>
                            <p class="text-xs font-medium <?= $item['in_stock'] ? 'text-[#2d6a4f]' : 'text-[#b80f48]' ?> m-0">
                                <?= $item['in_stock'] ? 'Available (' . (int) $item['stock_qty'] . ' in stock)' : 'Only ' . (int) $item['stock_qty'] . ' left — reduce qty' ?>
                            </p>
                        </div>

                        <div class="flex items-center gap-3 w-full sm:w-auto justify-between sm:justify-end">
                            <div class="flex items-center border border-[#eadadd] rounded-sm">
                                <button type="button" class="w-9 h-9 cursor-pointer bg-transparent border-0 text-base" data-qty-step="-1" data-vid="<?= (int) $item['variant_id'] ?>" aria-label="Decrease quantity">&minus;</button>
                                <span class="w-8 text-center text-sm font-semibold" data-qty-val="<?= (int) $item['variant_id'] ?>"><?= (int) $item['qty'] ?></span>
                                <button type="button" class="w-9 h-9 cursor-pointer bg-transparent border-0 text-base" data-qty-step="1" data-vid="<?= (int) $item['variant_id'] ?>" aria-label="Increase quantity">+</button>
                            </div>

                            <span class="text-base font-semibold text-[#26131a] tabular-nums min-w-[64px] text-right">
                                <?= e(format_aud($item['line_total'])) ?>
                            </span>

                            <button type="button" class="text-xs text-[#b80f48] underline cursor-pointer bg-transparent border-0" data-remove-vid="<?= (int) $item['variant_id'] ?>">
                                Remove
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- Coupon Bar (Should-Scope Feature: Code MANI10) -->
                <div class="bg-white border border-[#eadadd] rounded-sm p-4 sm:p-5 flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
                    <div class="flex-1">
                        <label for="coupon-input" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">Promo Code (Try <strong>MANI10</strong>)</label>
                        <input id="coupon-input" type="text" value="<?= e((string) ($cart['coupon_code'] ?? '')) ?>" placeholder="Enter coupon code"
                               class="w-full min-h-[44px] px-3.5 text-sm border border-[#eadadd] rounded-sm uppercase">
                    </div>
                    <button type="button" id="apply-coupon-btn" class="mv-btn mv-btn-outline !min-h-[44px]">Apply Code</button>
                </div>
                <p id="coupon-feedback" class="text-xs text-[#644a52] m-0"><?= e($cart['coupon_message']) ?></p>
            </div>

            <!-- Right Col: Order Summary & Offline Checkout -->
            <aside class="bg-white border border-[#eadadd] rounded-sm p-6 space-y-5">
                <h2 class="font-editorial text-3xl text-[#26131a] m-0 border-b border-[#f2e4e7] pb-3">Order Summary</h2>

                <dl class="space-y-2 text-sm m-0">
                    <div class="flex justify-between"><dt class="text-[#644a52]">Subtotal</dt><dd class="m-0 font-medium tabular-nums"><?= e(format_aud($cart['subtotal'])) ?></dd></div>
                    <?php if ($cart['discount'] > 0): ?>
                        <div class="flex justify-between text-[#2d6a4f]"><dt>Discount (<?= e((string) $cart['coupon_code']) ?>)</dt><dd class="m-0 font-semibold tabular-nums">-<?= e(format_aud($cart['discount'])) ?></dd></div>
                    <?php endif; ?>
                    <div class="flex justify-between"><dt class="text-[#644a52]">Standard Delivery</dt><dd class="m-0 font-medium tabular-nums"><?= e(format_aud($cart['delivery_fee'])) ?></dd></div>
                    <div class="flex justify-between pt-3 border-t border-[#eadadd] text-base font-semibold text-[#26131a]">
                        <dt>Server-Verified Total</dt>
                        <dd class="m-0 text-[#b80f48] tabular-nums"><?= e(format_aud($cart['total'])) ?></dd>
                    </div>
                </dl>

                <?php if ($user === null): ?>
                    <div class="p-4 rounded-sm bg-[#fcf7f6] border border-[#eadadd] space-y-3 text-sm">
                        <p class="m-0 text-[#644a52]">Please sign in or register to complete your offline checkout and track your order status.</p>
                        <a href="<?= e(url('login.php?next=' . urlencode(url('cart.php')))) ?>" class="mv-btn mv-btn-primary w-full">Sign In to Checkout</a>
                    </div>
                <?php else: ?>
                    <form method="post" action="<?= e(url('cart.php')) ?>" class="space-y-4 pt-2 border-t border-[#f2e4e7]">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="checkout">

                        <div>
                            <label for="co-address" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">Delivery Address (or Salon Pickup Note)</label>
                            <textarea id="co-address" name="address" rows="3" required placeholder="Street address, suburb, state & postcode"
                                      class="w-full p-3 text-sm border border-[#eadadd] rounded-sm"></textarea>
                        </div>

                        <div>
                            <label for="co-payment" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">Offline Payment Method</label>
                            <select id="co-payment" name="payment_method" class="w-full min-h-[46px] px-3 text-sm border border-[#eadadd] rounded-sm bg-white">
                                <option value="Cash on Delivery">Cash on Delivery (A$8 Delivery)</option>
                                <option value="Bank Transfer">Direct Bank Transfer (A$8 Delivery)</option>
                                <option value="Pay In-Salon">Pay In-Salon on Pickup (Free Delivery)</option>
                            </select>
                        </div>

                        <button type="submit" class="mv-btn mv-btn-primary w-full">Confirm Offline Order</button>
                        <p class="text-[11px] text-[#644a52] m-0 leading-relaxed">
                            Order saves with status <strong>Unpaid (Offline)</strong>. Variant prices and stock are locked and verified inside a single database transaction.
                        </p>
                    </form>
                <?php endif; ?>
            </aside>
        </div>
    <?php endif; ?>
</section>

<script>
(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const api  = <?= json_encode(url('api/cart.php')) ?>;

    async function postCart(payload) {
        const res = await fetch(api, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
            body: JSON.stringify(payload)
        });
        return res.json();
    }

    document.querySelectorAll('[data-qty-step]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const vid  = parseInt(btn.dataset.vid || '0', 10);
            const step = parseInt(btn.dataset.qtyStep || '0', 10);
            const cur  = parseInt(document.querySelector(`[data-qty-val="${vid}"]`)?.textContent || '1', 10);
            await postCart({ action: 'update', variant_id: vid, qty: cur + step });
            window.location.reload();
        });
    });

    document.querySelectorAll('[data-remove-vid]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const vid = parseInt(btn.dataset.removeVid || '0', 10);
            await postCart({ action: 'remove', variant_id: vid });
            window.location.reload();
        });
    });

    document.getElementById('apply-coupon-btn')?.addEventListener('click', async () => {
        const code = document.getElementById('coupon-input')?.value || '';
        const data = await postCart({ action: 'coupon', code });
        if (data.ok) {
            window.location.reload();
        } else {
            const fb = document.getElementById('coupon-feedback');
            if (fb) {
                fb.textContent = data.error || 'Invalid coupon code.';
                fb.className = 'text-xs text-[#b80f48] font-medium m-0';
            }
        }
    });
})();
</script>

<?php require __DIR__ . '/src/views/footer.php'; ?>
