/**
 * =============================================================================
 * MANIVERSE — Core Client-Side Interactive Module (assets/js/app.js)
 * Powers:
 *  1. Cross-browser <dialog closedby="any"> light-dismiss fallback (Safari)
 *  2. Mobile Slide-Out Navigation Drawer
 *  3. Interactive Live Nail Shade & Shape Preview Stage on the Home Page
 *  4. Salon Quick-Book interactive validation & feedback
 *  5. Live AJAX AI Nail Stylist Concierge Chat (/api/ai_chat.php)
 * =============================================================================
 */

'use strict';

document.addEventListener('DOMContentLoaded', () => {
    initDialogLightDismissFallback();
    initMobileDrawer();
    initShadePreviewStage();
    initQuickBookForm();
    initAiConcierge();
});

/**
 * 1. Progressive Light-Dismiss Fallback for Browsers Lacking <dialog closedby>
 * Checks pointer coordinates on both pointerdown and pointerup so text-selection
 * drags ending outside a modal never accidentally dismiss it.
 */
function initDialogLightDismissFallback() {
    if ('closedBy' in HTMLDialogElement.prototype) {
        return;
    }

    const isOutsideDialog = (event, dialog) => {
        const rect = dialog.getBoundingClientRect();
        return (
            event.clientX < rect.left ||
            event.clientX > rect.right ||
            event.clientY < rect.top ||
            event.clientY > rect.bottom
        );
    };

    document.querySelectorAll('dialog[closedby="any"]').forEach((dialog) => {
        let pressedOutside = false;
        dialog.addEventListener('pointerdown', (e) => {
            pressedOutside = isOutsideDialog(e, dialog);
        });
        dialog.addEventListener('pointerup', (e) => {
            if (pressedOutside && isOutsideDialog(e, dialog)) {
                dialog.close();
            }
        });
    });
}

/**
 * 2. Mobile Navigation Drawer Controller
 * Opens the native <dialog> drawer and closes cleanly on navigation taps.
 */
function initMobileDrawer() {
    const drawer  = document.getElementById('mobile-nav-drawer');
    const openBtn = document.getElementById('open-mobile-drawer');
    if (!drawer || !openBtn) {
        return;
    }

    openBtn.addEventListener('click', () => {
        if (!drawer.open) {
            drawer.showModal();
        }
    });

    // Close drawer whenever a link or action inside it is tapped
    drawer.querySelectorAll('[data-close-drawer]').forEach((el) => {
        el.addEventListener('click', () => {
            if (drawer.open) {
                drawer.close();
            }
        });
    });
}

/**
 * 3. Interactive Nail Shade & Shape Preview Stage (Home Page)
 * Updates the live 5-nail sculpted stage whenever a visitor picks a glossy
 * lacquer droplet or switches nail shape (Almond, Coffin, Oval, Stiletto, Square).
 */
function initShadePreviewStage() {
    const nailRow      = document.getElementById('stage-nail-row');
    const shadeTitle   = document.getElementById('stage-shade-name');
    const shadeMeta    = document.getElementById('stage-shade-meta');
    const shadeNote    = document.getElementById('stage-shade-note');
    const shadePrice   = document.getElementById('stage-shade-price');
    const shadeStock   = document.getElementById('stage-shade-stock');
    const swatchBtns   = document.querySelectorAll('[data-shade-btn]');
    const shapeBtns    = document.querySelectorAll('[data-shape-btn]');

    if (!nailRow || swatchBtns.length === 0) {
        return;
    }

    // Track current interactive state so shade & shape stay synchronized
    const state = {
        name:   'Velvet Crimson',
        hex:    '#9E0B3B',
        tipHex: '#C91852',
        finish: 'High-Gloss',
        price:  'A$38',
        stock:  '32 sets in stock',
        note:   'Signature MANIVERSE ruby lacquer with mirror-gloss depth.',
        shape:  'Almond',
    };

    const renderStage = () => {
        // Apply live colour, French-tip opacity, and silhouette shape CSS variables
        nailRow.style.setProperty('--nail-color', state.hex);
        nailRow.style.setProperty('--nail-tip-color', state.tipHex);
        nailRow.style.setProperty('--nail-french-opacity', state.finish === 'French Tip' ? '0.94' : '0');
        nailRow.setAttribute('data-shape', state.shape);

        if (shadeTitle) shadeTitle.textContent = state.name;
        if (shadeMeta)  shadeMeta.textContent  = `${state.shape} • ${state.finish}`;
        if (shadeNote)  shadeNote.textContent  = state.note;
        if (shadePrice) shadePrice.textContent = state.price;
        if (shadeStock) shadeStock.textContent = state.stock;
    };

    // Bind glossy droplet swatch clicks
    swatchBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            swatchBtns.forEach((other) => other.setAttribute('aria-pressed', 'false'));
            btn.setAttribute('aria-pressed', 'true');

            state.name   = btn.dataset.name || state.name;
            state.hex    = btn.dataset.hex || state.hex;
            state.tipHex = btn.dataset.tipHex || state.tipHex;
            state.finish = btn.dataset.finish || state.finish;
            state.price  = btn.dataset.price || state.price;
            state.stock  = btn.dataset.stock || state.stock;
            state.note   = btn.dataset.note || state.note;
            renderStage();
        });
    });

    // Bind nail shape selector clicks
    shapeBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            shapeBtns.forEach((other) => other.setAttribute('aria-pressed', 'false'));
            btn.setAttribute('aria-pressed', 'true');

            state.shape = btn.dataset.shape || 'Almond';
            renderStage();
        });
    });

    renderStage();
}

/**
 * 4. Salon Quick-Book Ribbon Feedback
 * Validates selected service, artist, and date and displays available preview slots.
 */
function initQuickBookForm() {
    const form     = document.getElementById('home-quick-book-form');
    const feedback = document.getElementById('quick-book-feedback');
    if (!form || !feedback) {
        return;
    }

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const serviceEl = form.querySelector('#qb-service');
        const techEl    = form.querySelector('#qb-tech');
        const dateEl    = form.querySelector('#qb-date');

        const serviceName = serviceEl?.options[serviceEl.selectedIndex]?.text || 'Selected service';
        const techName    = techEl?.options[techEl.selectedIndex]?.text || 'Selected artist';
        const dateVal     = dateEl?.value || '';

        if (!dateVal) {
            feedback.textContent = 'Please select your preferred appointment date first.';
            feedback.classList.remove('hidden');
            dateEl?.focus();
            return;
        }

        // Prevent Sunday selection since regular salon shifts run Monday–Saturday
        const pickedDay = new Date(dateVal + 'T12:00:00').getDay();
        if (pickedDay === 0) {
            feedback.textContent = 'Our studio is open Mon–Sat (9:30 AM – 6:00 PM). Please pick a weekday or Saturday.';
            feedback.classList.remove('hidden');
            return;
        }

        feedback.textContent = `Open slots preview for ${techName} (${serviceName}) on ${dateVal}: 10:00 AM • 11:30 AM • 2:00 PM • 3:45 PM. Full real-time InnoDB slot locking launches in Phase 4!`;
        feedback.classList.remove('hidden');
    });
}

/**
 * 5. AI Nail Stylist Concierge Chat Controller
 * Opens the native <dialog> chat panel and sends CSRF-protected AJAX POST calls
 * to /api/ai_chat.php with live DB-grounded responses.
 */
function initAiConcierge() {
    const dialog   = document.getElementById('ai-concierge-dialog');
    const form     = document.getElementById('ai-chat-form');
    const input    = document.getElementById('ai-chat-input');
    const messages = document.getElementById('ai-chat-messages');
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');

    if (!dialog || !form || !input || !messages) {
        return;
    }

    // Open dialog from any [data-open-ai] trigger across header, drawer, hero, or FAB
    document.querySelectorAll('[data-open-ai]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            if (!dialog.open) {
                dialog.showModal();
            }
        });
    });

    // Helper to append a sanitized message bubble into the chat feed
    const appendMessage = (text, sender = 'bot', links = []) => {
        const bubble = document.createElement('div');
        bubble.className = sender === 'user'
            ? 'ml-auto max-w-[85%] bg-[#b80f48] text-white rounded-md px-3.5 py-2.5 text-sm'
            : 'mr-auto max-w-[90%] bg-white border border-[#eadadd] text-[#26131a] rounded-md px-3.5 py-2.5 text-sm space-y-2';

        const p = document.createElement('p');
        p.className = 'm-0 leading-relaxed';
        p.textContent = text;
        bubble.appendChild(p);

        if (Array.isArray(links) && links.length > 0) {
            const linkRow = document.createElement('div');
            linkRow.className = 'flex flex-wrap gap-2 pt-1';
            links.forEach((item) => {
                const a = document.createElement('a');
                a.href = item.href;
                a.textContent = item.label + ' →';
                a.className = 'text-xs font-semibold text-[#b80f48] underline underline-offset-2';
                a.addEventListener('click', () => dialog.close());
                linkRow.appendChild(a);
            });
            bubble.appendChild(linkRow);
        }

        messages.appendChild(bubble);
        messages.scrollTop = messages.scrollHeight;
    };

    // Send user question to /api/ai_chat.php
    const sendQuestion = async (questionText) => {
        const trimmed = questionText.trim();
        if (!trimmed) return;

        appendMessage(trimmed, 'user');
        input.value = '';
        input.disabled = true;

        try {
            const response = await fetch(form.dataset.endpoint || 'api/ai_chat.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfMeta?.getAttribute('content') || '',
                },
                body: JSON.stringify({ message: trimmed }),
            });

            const payload = await response.json();
            if (payload.ok && payload.reply) {
                appendMessage(payload.reply, 'bot', payload.links || []);
            } else {
                appendMessage(payload.error || 'Could not reach the stylist right now. Please try again.', 'bot');
            }
        } catch (err) {
            appendMessage('Connection interrupted — please check your local server and try again.', 'bot');
        } finally {
            input.disabled = false;
            input.focus();
        }
    };

    // Handle quick prompt chips
    dialog.querySelectorAll('[data-ai-prompt]').forEach((chip) => {
        chip.addEventListener('click', () => {
            sendQuestion(chip.getAttribute('data-ai-prompt') || '');
        });
    });

    // Handle chat form submit
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        sendQuestion(input.value);
    });
}
