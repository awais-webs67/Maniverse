<?php
/**
 * =============================================================================
 * MANIVERSE — Owner Admin Sub-Navigation Partial (src/views/admin_nav.php)
 * Responsive horizontal pill navigation across all owner management modules.
 * =============================================================================
 */

declare(strict_types=1);

$adminTab = $adminTab ?? 'dashboard';
$adminTabs = [
    'dashboard' => ['Dashboard',        'admin/index.php'],
    'products'  => ['Products & Stock', 'admin/products.php'],
    'orders'    => ['Orders',           'admin/orders.php'],
    'custom'    => ['Custom Quotes',    'admin/custom-requests.php'],
    'services'  => ['Services & Hours', 'admin/services.php'],
    'bookings'  => ['Bookings',         'admin/bookings.php'],
    'reports'   => ['Reports & Audit',  'admin/reports.php'],
];
?>
<div class="bg-[#240d17] text-white border-b border-[rgba(201,164,137,0.28)]">
    <div class="mv-container py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div>
            <span class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#c9a489]">Owner Administration</span>
            <h1 class="font-editorial text-2xl sm:text-3xl text-white m-0 leading-tight">MANIVERSE Studio Console</h1>
        </div>
        <nav class="flex gap-2 overflow-x-auto pb-1 lg:pb-0" aria-label="Admin Navigation">
            <?php foreach ($adminTabs as $key => [$label, $path]): ?>
                <a href="<?= e(url($path)) ?>"
                   class="px-3.5 py-2 rounded-sm text-xs font-semibold whitespace-nowrap transition-colors <?= $adminTab === $key ? 'bg-[#b80f48] text-white' : 'bg-white/10 text-[#f3dfe5] hover:bg-white/20' ?>">
                    <?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
</div>
