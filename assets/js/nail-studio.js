/**
 * =============================================================================
 * MANIVERSE — 10-Finger Mix-and-Match Studio & Digital Nail Measurer (nail-studio.js)
 * =============================================================================
 */

'use strict';

document.addEventListener('DOMContentLoaded', () => {
    // 1. 10-Finger Mix-and-Match Studio Painter
    let activeHex  = '#9E0B3B';
    let activeName = 'Velvet Crimson';

    document.querySelectorAll('[data-brush-hex]').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('[data-brush-hex]').forEach((b) => {
                b.classList.remove('border-[#b80f48]', 'bg-[#f8ecef]');
                b.classList.add('border-[#eadadd]', 'bg-white');
            });
            btn.classList.remove('border-[#eadadd]', 'bg-white');
            btn.classList.add('border-[#b80f48]', 'bg-[#f8ecef]');
            activeHex  = btn.dataset.brushHex || '#9E0B3B';
            activeName = btn.dataset.brushName || 'Velvet Crimson';
        });
    });

    document.querySelectorAll('[data-studio-nail]').forEach((nail) => {
        nail.addEventListener('click', () => {
            nail.style.backgroundColor = activeHex;
            nail.dataset.nailColour    = activeName;
        });
    });

    document.getElementById('apply-studio-to-form')?.addEventListener('click', () => {
        const parts = [];
        document.querySelectorAll('[data-studio-nail]').forEach((n) => {
            parts.push(`${n.dataset.studioNail}: ${n.dataset.nailColour}`);
        });
        const notesEl = document.getElementById('cr-notes');
        if (notesEl) {
            notesEl.value = `10-Finger Mix: ${parts.join(', ')}`;
            notesEl.focus();
        }
    });

    // 2. Digital Nail Measurer Sliders -> Auto-Size Recommendation
    const sliders = document.querySelectorAll('[data-mm-finger]');
    const recEl   = document.getElementById('recommended-size');

    const computeSummary = () => {
        const vals = {};
        sliders.forEach((s) => {
            const finger = s.dataset.mmFinger;
            const v      = parseInt(s.value, 10);
            vals[finger] = v;
            const out = document.querySelector(`[data-mm-out="${finger}"]`);
            if (out) out.textContent = `${v}mm`;
        });

        const thumb = vals.Thumb || 15;
        let sizeCode = 'Custom';
        if (thumb <= 14) sizeCode = 'XS';
        else if (thumb === 15) sizeCode = 'S';
        else if (thumb <= 17) sizeCode = 'M';
        else sizeCode = 'L';

        const seq = `${vals.Thumb}-${vals.Index}-${vals.Middle}-${vals.Ring}-${vals.Pinky}mm`;
        if (recEl) recEl.textContent = `Size ${sizeCode} (${seq})`;
        return `Thumb ${vals.Thumb}mm, Index ${vals.Index}mm, Middle ${vals.Middle}mm, Ring ${vals.Ring}mm, Pinky ${vals.Pinky}mm (Suggested Size: ${sizeCode})`;
    };

    sliders.forEach((s) => s.addEventListener('input', computeSummary));

    document.getElementById('apply-mm-to-form')?.addEventListener('click', () => {
        const summary = computeSummary();
        const measEl  = document.getElementById('cr-measurements');
        if (measEl) {
            measEl.value = summary;
            measEl.focus();
        }
    });

    if (sliders.length > 0) computeSummary();
});
