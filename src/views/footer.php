<?php
/**
 * =============================================================================
 * MANIVERSE — Shared Luxury Footer & Floating AI Nail Stylist Concierge Dialog
 * Includes responsive 4-column footer, OAIC privacy note, and native <dialog>
 * AI Concierge wired live to /api/ai_chat.php.
 * =============================================================================
 */

declare(strict_types=1);
?>
    </main>

    <!-- Luxury Multi-Device Responsive Footer -->
    <footer class="bg-[#240d17] text-[#f9eef1] mt-20 border-t border-[rgba(201,164,137,0.28)]">
        <div class="mv-container py-14 lg:py-16">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-10">
                <!-- Column 1: Brand Story -->
                <div class="space-y-4">
                    <div class="font-editorial text-3xl tracking-wider text-white">
                        MANI<span class="text-[#e65783]">VERSE</span>
                    </div>
                    <p class="text-sm text-[#decad0] leading-relaxed m-0">
                        Your Nails, Your Universe. Hand-finished press-on sets, made-to-measure custom nail art quotations, and private technician salon rituals.
                    </p>
                    <p class="text-xs text-[#c9a489] tracking-wide uppercase m-0">
                        Nails • Beauty • Self Care
                    </p>
                </div>

                <!-- Column 2: Explore Journeys -->
                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-[#c9a489] mb-4">Explore</h2>
                    <ul class="space-y-2.5 text-sm text-[#e8d8dd] list-none p-0 m-0">
                        <li><a href="<?= e(url('shop.php')) ?>" class="hover:text-white transition-colors">Ready-to-Wear Press-Ons</a></li>
                        <li><a href="<?= e(url('try-on.php')) ?>" class="hover:text-white transition-colors">Live Camera Virtual Try-On</a></li>
                        <li><a href="<?= e(url('custom-request.php')) ?>" class="hover:text-white transition-colors">Bespoke Custom Nail Quotes</a></li>
                        <li><a href="<?= e(url('book.php')) ?>" class="hover:text-white transition-colors">Private Salon Booking</a></li>
                        <li><a href="<?= e(url('gallery.php')) ?>" class="hover:text-white transition-colors">Lookbook Gallery</a></li>
                        <li><a href="<?= e(url('contact.php')) ?>" class="hover:text-white transition-colors">Contact &amp; FAQ</a></li>
                    </ul>
                </div>

                <!-- Column 3: Salon Hours & Support -->
                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-[#c9a489] mb-4">Atelier Hours</h2>
                    <ul class="space-y-2 text-sm text-[#e8d8dd] list-none p-0 m-0">
                        <li>Mon – Sat: 9:30 AM – 6:00 PM</li>
                        <li>Sunday: By Private Appointment</li>
                        <li>Offline Payments: Cash, Bank Transfer &amp; In-Salon</li>
                        <li>Email: hello@maniverse.com.au</li>
                    </ul>
                </div>

                <!-- Column 4: Privacy & Craft Assurance -->
                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-[#c9a489] mb-4">Privacy &amp; Care</h2>
                    <p class="text-sm text-[#decad0] leading-relaxed m-0">
                        Custom inspiration photos and nail measurements remain strictly private to you and our studio owner in line with Australian Privacy Principles (OAIC).
                    </p>
                </div>
            </div>

            <div class="mt-12 pt-6 pb-10 sm:pb-4 border-t border-[rgba(248,236,239,0.14)] flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-[#c8aeb6]">
                <p class="m-0">&copy; <?= date('Y') ?> MANIVERSE Beauty Atelier. All rights reserved.</p>
                <p class="m-0">WCAG 2.2 Accessible • Mobile-First Responsive Craft</p>
            </div>
        </div>
    </footer>

    <!-- Floating AI Nail Stylist Concierge Trigger (Compact icon pill on narrow phones, full label on sm+) -->
    <button type="button"
            id="open-ai-concierge"
            class="mv-ai-fab"
            data-open-ai
            aria-label="Open AI Nail Stylist Concierge"
            aria-controls="ai-concierge-dialog">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/>
        </svg>
        <span class="hidden sm:inline">AI Nail Stylist</span>
    </button>

    <!-- Native Top-Layer AI Nail Stylist Concierge Dialog -->
    <dialog id="ai-concierge-dialog" class="mv-ai-dialog" closedby="any" aria-labelledby="ai-dialog-title">
        <!-- Dialog Header -->
        <div class="flex items-center justify-between px-5 py-4 bg-[#240d17] text-white">
            <div>
                <h1 id="ai-dialog-title" class="font-editorial text-xl m-0 leading-tight">MANIVERSE AI Nail Stylist</h1>
                <p class="text-xs text-[#decad0] m-0">Live catalogue, sizing &amp; salon concierge</p>
            </div>
            <form method="dialog">
                <button type="submit" class="mv-icon-btn text-white hover:bg-white/10 hover:text-white" aria-label="Close AI Nail Stylist">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </form>
        </div>

        <!-- Chat Message Transcript -->
        <div id="ai-chat-messages" class="flex-1 overflow-y-auto p-4 space-y-3 bg-[#fcf7f6]" aria-live="polite">
            <div class="bg-white border border-[#eadadd] rounded-md p-3.5 text-sm text-[#26131a]">
                Hello gorgeous — I'm your MANIVERSE Nail Stylist. Ask me about press-on shades, finding your nail size, custom bridal quotes, or salon slots!
            </div>
            <!-- Quick Prompt Chips -->
            <div class="flex flex-wrap gap-2">
                <button type="button" class="text-xs px-3 py-2 rounded-full bg-[#f8ecef] border border-[#eadadd] hover:border-[#b80f48] text-[#26131a] cursor-pointer" data-ai-prompt="Recommend bestselling press-on sets">Bestselling sets</button>
                <button type="button" class="text-xs px-3 py-2 rounded-full bg-[#f8ecef] border border-[#eadadd] hover:border-[#b80f48] text-[#26131a] cursor-pointer" data-ai-prompt="How do I measure my nail size?">How to measure size</button>
                <button type="button" class="text-xs px-3 py-2 rounded-full bg-[#f8ecef] border border-[#eadadd] hover:border-[#b80f48] text-[#26131a] cursor-pointer" data-ai-prompt="What salon services can I book?">Salon services</button>
            </div>
        </div>

        <!-- Chat Input Bar -->
        <form id="ai-chat-form" class="p-3 bg-white border-t border-[#eadadd] flex gap-2" data-endpoint="<?= e(url('api/ai_chat.php')) ?>">
            <label for="ai-chat-input" class="sr-only">Ask your AI Nail Stylist</label>
            <input id="ai-chat-input"
                   type="text"
                   maxlength="500"
                   required
                   placeholder="Ask about shades, sizing, or booking..."
                   class="flex-1 min-h-[44px] px-3.5 text-sm border border-[#eadadd] rounded-sm focus:border-[#b80f48]"
                   autofocus>
            <button type="submit" class="mv-btn mv-btn-primary px-4">Send</button>
        </form>
    </dialog>

    <!-- Core Interactive JavaScript -->
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
