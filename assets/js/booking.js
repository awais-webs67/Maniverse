/**
 * =============================================================================
 * MANIVERSE — Live AJAX Free-Slot Loader (assets/js/booking.js)
 * Queries /api/slots.php whenever service, artist, or date changes so only
 * genuinely open windows appear, with one-click Next Earliest Slot jump.
 * =============================================================================
 */

'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const form        = document.getElementById('booking-form');
    const serviceEl   = document.getElementById('bk-service');
    const techEl      = document.getElementById('bk-tech');
    const dateEl      = document.getElementById('bk-date');
    const gridEl      = document.getElementById('bk-slots-grid');
    const statusEl    = document.getElementById('bk-slots-status');
    const hiddenStart = document.getElementById('bk-start-time');
    const submitBtn   = document.getElementById('bk-submit-btn');
    const earlyWrap   = document.getElementById('bk-earliest-wrap');
    const earlyBtn    = document.getElementById('bk-earliest-btn');

    if (!form || !serviceEl || !techEl || !dateEl || !gridEl) return;

    const endpoint = form.dataset.slotsEndpoint || 'api/slots.php';

    async function refreshSlots() {
        gridEl.innerHTML = '';
        if (hiddenStart) hiddenStart.value = '';
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Select a Time Slot to Confirm';
        }
        earlyWrap?.classList.add('hidden');
        if (statusEl) statusEl.textContent = 'Loading open slots...';

        const params = new URLSearchParams({
            service_id: serviceEl.value,
            technician_id: techEl.value,
            date: dateEl.value,
        });

        try {
            const res  = await fetch(`${endpoint}?${params.toString()}`);
            const data = await res.json();

            if (statusEl) statusEl.textContent = data.message || '';

            if (!data.ok || !Array.isArray(data.slots) || data.slots.length === 0) {
                if (data.next_earliest && earlyWrap && earlyBtn) {
                    earlyWrap.classList.remove('hidden');
                    earlyBtn.textContent = `Jump to next earliest slot: ${data.next_earliest.date} at ${data.next_earliest.label} →`;
                    earlyBtn.onclick = () => {
                        dateEl.value = data.next_earliest.date;
                        refreshSlots();
                    };
                }
                return;
            }

            data.slots.forEach((slot) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'min-h-[44px] px-3 py-2 text-xs font-semibold rounded-sm border border-[#eadadd] bg-white hover:border-[#b80f48] text-[#26131a] cursor-pointer transition-all';
                btn.textContent = slot.label;
                btn.dataset.slotTime = slot.time;

                btn.addEventListener('click', () => {
                    gridEl.querySelectorAll('button').forEach((b) => {
                        b.classList.remove('bg-[#240d17]', 'text-white', 'border-[#240d17]');
                        b.classList.add('bg-white', 'text-[#26131a]', 'border-[#eadadd]');
                    });
                    btn.classList.remove('bg-white', 'text-[#26131a]', 'border-[#eadadd]');
                    btn.classList.add('bg-[#240d17]', 'text-white', 'border-[#240d17]');

                    if (hiddenStart) hiddenStart.value = slot.time;
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = `Confirm Booking for ${slot.label}`;
                    }
                });

                gridEl.appendChild(btn);
            });
        } catch (err) {
            if (statusEl) statusEl.textContent = 'Could not load slots. Please refresh.';
        }
    }

    serviceEl.addEventListener('change', refreshSlots);
    techEl.addEventListener('change', refreshSlots);
    dateEl.addEventListener('change', refreshSlots);
    refreshSlots();
});
