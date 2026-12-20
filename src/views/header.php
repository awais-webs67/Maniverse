<?php
/**
 * =============================================================================
 * MANIVERSE — Shared Page Header & Responsive Navigation Drawer
 * Implements semantic HTML5 landmarks, WCAG 2.2 keyboard navigation, crisp SVG
 * icons (zero emojis), and a native <dialog> mobile slide-out drawer.
 * =============================================================================
 */

declare(strict_types=1);

$pageTitle   = $pageTitle   ?? 'MANIVERSE — Your Nails, Your Universe';
$pageDesc    = $pageDesc    ?? 'Handcrafted luxury press-on nail sets, bespoke custom nail art quotes, real-time camera try-on, and private salon bookings.';
$activePage  = $activePage  ?? 'home';
$user        = current_user();
$cartQty     = cart_count();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDesc) ?>">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">

    <!-- Luxury Editorial Serif & Refined UI Sans Typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS Utility Layer (Responsive Layout & Spacing Helpers) -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- MANIVERSE Curated Ladies' Luxury Design System -->
    <link rel="stylesheet" href="<?= e(asset('css/maniverse.css')) ?>">
</head>
<body>
    <!-- Keyboard Skip Link (WCAG 2.2 Bypass Blocks) -->
    <a href="#main-content" class="skip-link">Skip to main content</a>

    <!-- Top Luxury Announcement Ribbon -->
    <div class="mv-announcement">
        <span>Complimentary Digital Nail Sizing</span>
        <span class="mx-2 opacity-50" aria-hidden="true">•</span>
        <span>Zero-Lag Live Camera Try-On</span>
        <span class="hidden sm:inline"><span class="mx-2 opacity-50" aria-hidden="true">•</span>10% Off First Order with Code <strong>MANI10</strong></span>
    </div>

    <!-- Sticky Responsive Header -->
    <header class="mv-header">
        <div class="mv-container mv-header-inner">
            <!-- Brand Wordmark -->
            <a href="<?= e(url('index.php')) ?>" class="mv-brand" aria-label="MANIVERSE Home">
                MANI<span>VERSE</span>
            </a>

            <!-- Desktop Primary Navigation (Visible >= 1024px) -->
            <nav class="mv-nav-desktop" aria-label="Primary Navigation">
                <a href="<?= e(url('index.php')) ?>" class="mv-nav-link" <?= $activePage === 'home' ? 'aria-current="page"' : '' ?>>Home</a>
                <a href="<?= e(url('shop.php')) ?>" class="mv-nav-link" <?= $activePage === 'shop' ? 'aria-current="page"' : '' ?>>Shop Press-Ons</a>
                <a href="<?= e(url('try-on.php')) ?>" class="mv-nav-link" <?= $activePage === 'try-on' ? 'aria-current="page"' : '' ?>>Live Camera Try-On</a>
                <a href="<?= e(url('custom-request.php')) ?>" class="mv-nav-link" <?= $activePage === 'custom' ? 'aria-current="page"' : '' ?>>Custom Nails</a>
                <a href="<?= e(url('book.php')) ?>" class="mv-nav-link" <?= $activePage === 'book' ? 'aria-current="page"' : '' ?>>Book Salon</a>
                <a href="<?= e(url('gallery.php')) ?>" class="mv-nav-link" <?= $activePage === 'gallery' ? 'aria-current="page"' : '' ?>>Gallery</a>
                <a href="<?= e(url('contact.php')) ?>" class="mv-nav-link" <?= $activePage === 'contact' ? 'aria-current="page"' : '' ?>>Contact</a>
            </nav>

            <!-- Right Utility Actions (Account, Cart, Mobile Drawer Trigger) -->
            <div class="flex items-center gap-1 sm:gap-2">
                <!-- Account / Owner Dashboard Link -->
                <a href="<?= e($user ? ($user['role'] === 'admin' ? url('admin/index.php') : url('account.php')) : url('login.php')) ?>"
                   class="mv-icon-btn"
                   aria-label="<?= e($user ? 'My Account (' . $user['name'] . ')' : 'Sign in or Register') ?>">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                </a>

                <!-- Shopping Bag Button with Live Counter -->
                <a href="<?= e(url('cart.php')) ?>" class="mv-icon-btn" aria-label="Shopping Bag (<?= $cartQty ?> items)">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/>
                        <path d="M3 6h18"/>
                        <path d="M16 10a4 4 0 0 1-8 0"/>
                    </svg>
                    <span class="mv-cart-badge" id="nav-cart-count"><?= $cartQty ?></span>
                </a>

                <!-- Mobile & Tablet Menu Button (< 1024px) -->
                <button type="button"
                        id="open-mobile-drawer"
                        class="mv-icon-btn mv-mobile-menu-btn"
                        aria-label="Open navigation menu"
                        aria-controls="mobile-nav-drawer">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                        <line x1="3" y1="6" x2="21" y2="6"/>
                        <line x1="3" y1="12" x2="21" y2="12"/>
                        <line x1="3" y1="18" x2="21" y2="18"/>
                    </svg>
                </button>
            </div>
        </div>
    </header>

    <!-- Native Top-Layer Mobile Navigation Drawer (Esc + Backdrop Light Dismiss) -->
    <dialog id="mobile-nav-drawer" class="mv-drawer" closedby="any" aria-labelledby="drawer-title">
        <div class="flex items-center justify-between px-5 py-4 border-b border-[#eadadd]">
            <h1 id="drawer-title" class="mv-brand text-2xl m-0">MANI<span>VERSE</span></h1>
            <form method="dialog">
                <button type="submit" class="mv-icon-btn" aria-label="Close navigation menu">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </form>
        </div>

        <nav class="flex flex-col p-5 gap-1 flex-1 overflow-y-auto" aria-label="Mobile Navigation">
            <a href="<?= e(url('index.php')) ?>" class="py-3 px-3 text-lg font-editorial border-b border-[#f3e6e9] hover:text-[#b80f48]" data-close-drawer>Home</a>
            <a href="<?= e(url('shop.php')) ?>" class="py-3 px-3 text-lg font-editorial border-b border-[#f3e6e9] hover:text-[#b80f48]" data-close-drawer>Shop Press-On Sets</a>
            <a href="<?= e(url('try-on.php')) ?>" class="py-3 px-3 text-lg font-editorial border-b border-[#f3e6e9] hover:text-[#b80f48]" data-close-drawer>Live Camera Virtual Try-On</a>
            <a href="<?= e(url('custom-request.php')) ?>" class="py-3 px-3 text-lg font-editorial border-b border-[#f3e6e9] hover:text-[#b80f48]" data-close-drawer>Bespoke Custom Nails</a>
            <a href="<?= e(url('book.php')) ?>" class="py-3 px-3 text-lg font-editorial border-b border-[#f3e6e9] hover:text-[#b80f48]" data-close-drawer>Book Salon Ritual</a>
            <a href="<?= e(url('gallery.php')) ?>" class="py-3 px-3 text-lg font-editorial border-b border-[#f3e6e9] hover:text-[#b80f48]" data-close-drawer>Lookbook Gallery</a>
            <a href="<?= e(url('contact.php')) ?>" class="py-3 px-3 text-lg font-editorial border-b border-[#f3e6e9] hover:text-[#b80f48]" data-close-drawer>Contact &amp; FAQ</a>
            <a href="<?= e($user ? ($user['role'] === 'admin' ? url('admin/index.php') : url('account.php')) : url('login.php')) ?>" class="py-3 px-3 text-lg font-editorial text-[#b80f48]" data-close-drawer>
                <?= $user ? ($user['role'] === 'admin' ? 'Owner Console' : 'My Account') : 'Sign In / Register' ?>
            </a>
        </nav>

        <div class="p-5 bg-[#f8ecef] border-t border-[#eadadd] space-y-2.5">
            <button type="button" class="mv-btn mv-btn-primary w-full" data-open-ai data-close-drawer>
                Ask AI Nail Stylist
            </button>
            <p class="text-xs text-[#644a52] text-center m-0">Mon–Sat • 9:30 AM – 6:00 PM • Melbourne Atelier</p>
        </div>
    </dialog>

    <main id="main-content">
