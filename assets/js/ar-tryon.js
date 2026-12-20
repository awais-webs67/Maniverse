/**
 * =============================================================================
 * MANIVERSE — Zero-Buffer Live Camera Virtual Nail Try-On Engine (ar-tryon.js)
 * Uses MediaPipe Tasks Vision (HandLandmarker via WebAssembly + WebGL GPU)
 * running 100% locally in the browser at 30–60 FPS with zero server latency.
 *
 * Key Capabilities:
 *  - Tracks 21 3D hand landmarks across 1 or 2 hands in ANY pose or rotation
 *  - Exponential Moving Average (EMA) smoothing prevents fingertip jitter
 *  - Dynamically aligns nail orientation (DIP -> TIP vector) & scales by width
 *  - Renders Almond, Coffin, Oval, Stiletto & Square silhouettes with realistic
 *    High-Gloss, Pearl Glaze, Mirror Chrome, French Tip & Velvet Matte shaders
 *  - Supports live webcam, camera flip, mirror, before/after split & photo fallback
 * =============================================================================
 */

const MEDIAPIPE_BUNDLE = 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14/vision_bundle.mjs';
const WASM_ROOT        = 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14/wasm';
const MODEL_URL        = 'https://storage.googleapis.com/mediapipe-models/hand_landmarker/hand_landmarker/float16/1/hand_landmarker.task';

// Finger landmark index triples: [PIP/MCP reference, DIP joint, TIP endpoint, width factor]
const FINGERS = [
    { pip: 2,  dip: 3,  tip: 4,  widthScale: 0.72 }, // Thumb
    { pip: 6,  dip: 7,  tip: 8,  widthScale: 0.62 }, // Index
    { pip: 10, dip: 11, tip: 12, widthScale: 0.64 }, // Middle
    { pip: 14, dip: 15, tip: 16, widthScale: 0.60 }, // Ring
    { pip: 18, dip: 19, tip: 20, widthScale: 0.54 }, // Pinky
];

const LENGTH_SCALE = { Short: 0.95, Medium: 1.28, Long: 1.62 };

// DOM references
const controlsEl  = document.getElementById('ar-controls');
const videoEl     = document.getElementById('ar-video');
const photoEl     = document.getElementById('ar-photo-source');
const canvasEl    = document.getElementById('ar-canvas');
const ctx         = canvasEl?.getContext('2d', { alpha: false });
const overlayEl   = document.getElementById('ar-start-overlay');
const hudEl       = document.getElementById('ar-hud');
const statusEl    = document.getElementById('ar-status-text');
const fpsLabelEl  = document.getElementById('ar-fps-label');

// Mutable AR rendering state
const arState = {
    name:        controlsEl?.dataset.initName || 'Velvet Crimson',
    hex:         controlsEl?.dataset.initHex || '#9E0B3B',
    tipHex:      '#FFFFFF',
    shape:       controlsEl?.dataset.initShape || 'Almond',
    length:      'Medium',
    finish:      controlsEl?.dataset.initFinish || 'High-Gloss',
    opacity:     0.92,
    splitPct:    100,
    mirrored:    true,
    facingMode:  'user',
    mode:        'idle', // 'idle' | 'camera' | 'photo'
    stream:      null,
    rafId:       0,
    lastVideoTs: -1,
    smoothed:    [],     // EMA-smoothed hand landmark cache
    photoHands:  [],
};

let videoLandmarker = null;
let imageLandmarker = null;

// -----------------------------------------------------------------------------
// 1. Lazy-Load MediaPipe HandLandmarker (WebGL GPU Delegate for Zero Buffer)
// -----------------------------------------------------------------------------
async function ensureLandmarker(runningMode = 'VIDEO') {
    if (runningMode === 'VIDEO' && videoLandmarker) return videoLandmarker;
    if (runningMode === 'IMAGE' && imageLandmarker) return imageLandmarker;

    setStatus('Loading real-time hand tracking engine (cached locally)...');
    const vision = await import(MEDIAPIPE_BUNDLE);
    const fileset = await vision.FilesetResolver.forVisionTasks(WASM_ROOT);

    const instance = await vision.HandLandmarker.createFromOptions(fileset, {
        baseOptions: {
            modelAssetPath: MODEL_URL,
            delegate: 'GPU',
        },
        runningMode,
        numHands: 2,
        minHandDetectionConfidence: 0.45,
        minHandPresenceConfidence: 0.45,
        minTrackingConfidence: 0.45,
    });

    if (runningMode === 'VIDEO') videoLandmarker = instance;
    else imageLandmarker = instance;

    return instance;
}

function setStatus(msg) {
    if (statusEl) statusEl.textContent = msg;
    if (fpsLabelEl) fpsLabelEl.textContent = msg;
}

// -----------------------------------------------------------------------------
// 2. Smooth Landmarks with Exponential Moving Average (Eliminates Micro-Jitter)
// -----------------------------------------------------------------------------
function smoothHands(rawHands) {
    const alpha = 0.58; // Responsive yet silky-smooth nail tracking
    if (!rawHands || rawHands.length === 0) {
        arState.smoothed = [];
        return [];
    }

    arState.smoothed = rawHands.map((hand, hIdx) => {
        const prev = arState.smoothed[hIdx];
        if (!prev || prev.length !== hand.length) {
            return hand.map((p) => ({ x: p.x, y: p.y, z: p.z }));
        }
        return hand.map((p, i) => ({
            x: prev[i].x + (p.x - prev[i].x) * alpha,
            y: prev[i].y + (p.y - prev[i].y) * alpha,
            z: prev[i].z + (p.z - prev[i].z) * alpha,
        }));
    });
    return arState.smoothed;
}

// -----------------------------------------------------------------------------
// 3. Draw Realistic Sculpted Nail Path + Finish Shaders on Each Detected Finger
// -----------------------------------------------------------------------------
function traceNailSilhouette(context, w, h, shape) {
    const hw = w * 0.5;
    context.beginPath();

    // Base cuticle curve sits near y = +0.28*h, free tip extends to y = -0.72*h
    const baseY = h * 0.26;
    const tipY  = -h * 0.74;

    if (shape === 'Square') {
        context.moveTo(-hw, baseY);
        context.quadraticCurveTo(0, baseY + h * 0.14, hw, baseY);
        context.lineTo(hw * 0.96, tipY + 4);
        context.quadraticCurveTo(hw * 0.96, tipY, hw * 0.80, tipY);
        context.lineTo(-hw * 0.80, tipY);
        context.quadraticCurveTo(-hw * 0.96, tipY, -hw * 0.96, tipY + 4);
    } else if (shape === 'Coffin') {
        context.moveTo(-hw, baseY);
        context.quadraticCurveTo(0, baseY + h * 0.14, hw, baseY);
        context.lineTo(hw * 0.56, tipY + 2);
        context.lineTo(-hw * 0.56, tipY + 2);
    } else if (shape === 'Stiletto') {
        context.moveTo(-hw, baseY);
        context.quadraticCurveTo(0, baseY + h * 0.14, hw, baseY);
        context.quadraticCurveTo(hw * 0.92, -h * 0.15, 0, tipY - h * 0.08);
        context.quadraticCurveTo(-hw * 0.92, -h * 0.15, -hw, baseY);
    } else if (shape === 'Oval') {
        context.moveTo(-hw, baseY);
        context.quadraticCurveTo(0, baseY + h * 0.15, hw, baseY);
        context.bezierCurveTo(hw * 1.02, -h * 0.18, hw * 0.78, tipY, 0, tipY);
        context.bezierCurveTo(-hw * 0.78, tipY, -hw * 1.02, -h * 0.18, -hw, baseY);
    } else {
        // Default: Sculpted Almond
        context.moveTo(-hw, baseY);
        context.quadraticCurveTo(0, baseY + h * 0.15, hw, baseY);
        context.bezierCurveTo(hw * 1.0, -h * 0.22, hw * 0.58, tipY + h * 0.05, 0, tipY - h * 0.02);
        context.bezierCurveTo(-hw * 0.58, tipY + h * 0.05, -hw * 1.0, -h * 0.22, -hw, baseY);
    }
    context.closePath();
}

function drawNailsForHands(hands, width, height) {
    if (!ctx || !hands || hands.length === 0) return;

    // Apply Before/After split clipping rectangle cleanly
    ctx.save();
    ctx.beginPath();
    ctx.rect(0, 0, width * (arState.splitPct / 100), height);
    ctx.clip();

    const lenFactor = LENGTH_SCALE[arState.length] || 1.28;

    for (const hand of hands) {
        // Compute reference palm scale so nails look proportional at any camera distance
        const wrist = hand[0];
        const midMcp = hand[9];
        const palmPx = Math.hypot((midMcp.x - wrist.x) * width, (midMcp.y - wrist.y) * height);

        for (const f of FINGERS) {
            const dip = hand[f.dip];
            const tip = hand[f.tip];

            const dipX = (arState.mirrored ? 1 - dip.x : dip.x) * width;
            const dipY = dip.y * height;
            const tipX = (arState.mirrored ? 1 - tip.x : tip.x) * width;
            const tipY = tip.y * height;

            const segLen = Math.hypot(tipX - dipX, tipY - dipY);
            if (segLen < 4) continue;

            // Nail orientation vector (pointing outward along finger direction)
            const angle = Math.atan2(tipY - dipY, tipX - dipX) + Math.PI / 2;

            // Blend distal segment length & palm scale to keep width steady even when finger foreshortens
            const nailWidth  = Math.max(8, Math.min(palmPx * 0.165, (segLen * 0.72 + palmPx * 0.11) * f.widthScale));
            const nailHeight = Math.max(nailWidth * 1.15, segLen * lenFactor);

            // Anchor slightly past the DIP toward the fingertip nail bed
            const anchorX = dipX + (tipX - dipX) * 0.74;
            const anchorY = dipY + (tipY - dipY) * 0.74;

            ctx.save();
            ctx.translate(anchorX, anchorY);
            ctx.rotate(angle);
            ctx.globalAlpha = arState.opacity;

            // Subtle natural contact shadow under extended nail edge
            ctx.shadowColor = 'rgba(20, 6, 12, 0.26)';
            ctx.shadowBlur  = Math.max(3, nailWidth * 0.22);
            ctx.shadowOffsetY = 2;

            traceNailSilhouette(ctx, nailWidth, nailHeight, arState.shape);

            // Base lacquer fill (Chrome & Pearl use multi-stop gradients for authentic depth)
            if (arState.finish === 'Mirror Chrome') {
                const grad = ctx.createLinearGradient(-nailWidth * 0.5, -nailHeight * 0.5, nailWidth * 0.5, nailHeight * 0.3);
                grad.addColorStop(0, arState.hex);
                grad.addColorStop(0.38, '#ffffff');
                grad.addColorStop(0.62, arState.hex);
                grad.addColorStop(1, '#3c2924');
                ctx.fillStyle = grad;
            } else if (arState.finish === 'Pearl Glaze') {
                const grad = ctx.createRadialGradient(-nailWidth * 0.12, -nailHeight * 0.18, 1, 0, 0, nailHeight * 0.85);
                grad.addColorStop(0, '#ffffff');
                grad.addColorStop(0.35, arState.hex);
                grad.addColorStop(1, arState.hex);
                ctx.fillStyle = grad;
            } else {
                ctx.fillStyle = arState.hex;
            }
            ctx.fill();

            // Clip inside nail silhouette for 3D curvature shading, French tips & specular gloss
            ctx.shadowColor = 'transparent';
            ctx.clip();

            // Natural cylindrical side shading (gives realistic rounded nail curvature)
            const curveGrad = ctx.createLinearGradient(-nailWidth * 0.5, 0, nailWidth * 0.5, 0);
            curveGrad.addColorStop(0, 'rgba(18, 5, 10, 0.26)');
            curveGrad.addColorStop(0.24, 'rgba(255, 255, 255, 0.10)');
            curveGrad.addColorStop(0.55, 'rgba(255, 255, 255, 0.00)');
            curveGrad.addColorStop(1, 'rgba(18, 5, 10, 0.30)');
            ctx.fillStyle = curveGrad;
            ctx.fillRect(-nailWidth, -nailHeight, nailWidth * 2, nailHeight * 2);

            // Optional crisp French Tip smile-line
            if (arState.finish === 'French Tip') {
                ctx.fillStyle = arState.tipHex || '#FFFFFF';
                ctx.beginPath();
                ctx.rect(-nailWidth, -nailHeight, nailWidth * 2, nailHeight * 0.54);
                ctx.fill();
            }

            // Specular gloss reflection streak (omitted on Velvet Matte)
            if (arState.finish !== 'Velvet Matte') {
                const shineGrad = ctx.createLinearGradient(0, -nailHeight * 0.62, 0, nailHeight * 0.18);
                shineGrad.addColorStop(0, 'rgba(255, 255, 255, 0.62)');
                shineGrad.addColorStop(1, 'rgba(255, 255, 255, 0)');
                ctx.fillStyle = shineGrad;
                ctx.beginPath();
                ctx.ellipse(-nailWidth * 0.16, -nailHeight * 0.22, nailWidth * 0.14, nailHeight * 0.34, -0.08, 0, Math.PI * 2);
                ctx.fill();
            }

            ctx.restore();
        }
    }

    ctx.restore();

    // Draw subtle vertical Before/After divider line when slider is between 1–99%
    if (arState.splitPct > 0 && arState.splitPct < 100) {
        const x = width * (arState.splitPct / 100);
        ctx.save();
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.85)';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.moveTo(x, 0);
        ctx.lineTo(x, height);
        ctx.stroke();
        ctx.restore();
    }
}

// -----------------------------------------------------------------------------
// 4. Real-Time 60 FPS Camera Loop (Zero Server Round-Trip)
// -----------------------------------------------------------------------------
let frameCount = 0;
let lastFpsCheck = performance.now();

function renderCameraFrame() {
    if (arState.mode !== 'camera' || !videoEl || !canvasEl || !ctx) return;

    if (videoEl.readyState >= 2 && videoEl.videoWidth > 0) {
        if (canvasEl.width !== videoEl.videoWidth || canvasEl.height !== videoEl.videoHeight) {
            canvasEl.width  = videoEl.videoWidth;
            canvasEl.height = videoEl.videoHeight;
        }

        // Draw live camera frame (mirrored when front-facing for natural feel)
        ctx.save();
        if (arState.mirrored) {
            ctx.translate(canvasEl.width, 0);
            ctx.scale(-1, 1);
        }
        ctx.drawImage(videoEl, 0, 0, canvasEl.width, canvasEl.height);
        ctx.restore();

        // Run local GPU hand detection whenever a fresh video frame arrives
        if (videoLandmarker && videoEl.currentTime !== arState.lastVideoTs) {
            arState.lastVideoTs = videoEl.currentTime;
            const res = videoLandmarker.detectForVideo(videoEl, performance.now());
            const hands = smoothHands(res.landmarks || []);
            drawNailsForHands(hands, canvasEl.width, canvasEl.height);

            frameCount++;
            const now = performance.now();
            if (now - lastFpsCheck >= 900) {
                const fps = Math.round((frameCount * 1000) / (now - lastFpsCheck));
                const handLabel = hands.length > 0 ? `${hands.length} hand(s) • ${fps} FPS` : `Show your hand • ${fps} FPS`;
                if (fpsLabelEl) fpsLabelEl.textContent = handLabel;
                frameCount = 0;
                lastFpsCheck = now;
            }
        }
    }

    arState.rafId = requestAnimationFrame(renderCameraFrame);
}

function renderPhotoFrame() {
    if (arState.mode !== 'photo' || !photoEl || !canvasEl || !ctx) return;
    canvasEl.width  = photoEl.naturalWidth;
    canvasEl.height = photoEl.naturalHeight;
    ctx.drawImage(photoEl, 0, 0, canvasEl.width, canvasEl.height);
    drawNailsForHands(arState.photoHands, canvasEl.width, canvasEl.height);
}

// -----------------------------------------------------------------------------
// 5. Camera Lifecycle & Photo Fallback Controls
// -----------------------------------------------------------------------------
async function startLiveCamera() {
    stopLiveCamera();
    try {
        await ensureLandmarker('VIDEO');
        setStatus('Requesting camera permission...');
        const stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: arState.facingMode, width: { ideal: 1280 }, height: { ideal: 720 } },
            audio: false,
        });

        arState.stream   = stream;
        arState.mode     = 'camera';
        arState.mirrored = (arState.facingMode === 'user');
        videoEl.srcObject = stream;
        await videoEl.play();

        overlayEl?.classList.add('hidden');
        hudEl?.classList.remove('hidden');
        setStatus('Live AR Active');
        arState.rafId = requestAnimationFrame(renderCameraFrame);
    } catch (err) {
        setStatus('Camera unavailable or permission denied — you can use "Upload Hand Photo" instead!');
    }
}

function stopLiveCamera() {
    if (arState.rafId) cancelAnimationFrame(arState.rafId);
    if (arState.stream) {
        arState.stream.getTracks().forEach((t) => t.stop());
        arState.stream = null;
    }
    arState.mode = 'idle';
    arState.smoothed = [];
    overlayEl?.classList.remove('hidden');
    hudEl?.classList.add('hidden');
}

async function handlePhotoUpload(file) {
    if (!file) return;
    stopLiveCamera();
    try {
        const landmarker = await ensureLandmarker('IMAGE');
        const url = URL.createObjectURL(file);
        photoEl.onload = () => {
            arState.mode     = 'photo';
            arState.mirrored = false;
            const res = landmarker.detect(photoEl);
            arState.photoHands = res.landmarks || [];
            overlayEl?.classList.add('hidden');
            hudEl?.classList.remove('hidden');
            renderPhotoFrame();
            setStatus(arState.photoHands.length > 0 ? `Photo mode • ${arState.photoHands.length} hand(s) detected` : 'No hand detected — try a clearer well-lit hand photo');
            URL.revokeObjectURL(url);
        };
        photoEl.src = url;
    } catch (err) {
        setStatus('Could not load photo try-on engine. Please try again.');
    }
}

// -----------------------------------------------------------------------------
// 6. Wire UI Controls & Deep Link Synchronization
// -----------------------------------------------------------------------------
function syncUiSummary() {
    const nameEl    = document.getElementById('ar-active-name');
    const summaryEl = document.getElementById('ar-active-summary');
    const customBtn = document.getElementById('ar-send-custom-link');

    if (nameEl) nameEl.textContent = arState.name;
    if (summaryEl) summaryEl.textContent = `${arState.shape} • ${arState.length} • ${arState.finish}`;
    if (customBtn && controlsEl?.dataset.customBase) {
        const p = new URLSearchParams({
            shape: arState.shape,
            length: arState.length,
            colour: `${arState.name} (${arState.hex}, ${arState.finish})`,
        });
        customBtn.href = `${controlsEl.dataset.customBase}?${p.toString()}`;
    }
    if (arState.mode === 'photo') renderPhotoFrame();
}

document.getElementById('ar-start-camera-btn')?.addEventListener('click', startLiveCamera);
document.getElementById('ar-stop-btn')?.addEventListener('click', stopLiveCamera);
document.getElementById('ar-photo-input')?.addEventListener('change', (e) => handlePhotoUpload(e.target.files?.[0]));

document.getElementById('ar-mirror-btn')?.addEventListener('click', () => {
    arState.mirrored = !arState.mirrored;
    if (arState.mode === 'photo') renderPhotoFrame();
});

document.getElementById('ar-flip-btn')?.addEventListener('click', () => {
    arState.facingMode = arState.facingMode === 'user' ? 'environment' : 'user';
    if (arState.mode === 'camera') startLiveCamera();
});

document.getElementById('ar-split-slider')?.addEventListener('input', (e) => {
    arState.splitPct = parseInt(e.target.value, 10);
    if (arState.mode === 'photo') renderPhotoFrame();
});

document.getElementById('ar-opacity')?.addEventListener('input', (e) => {
    const val = parseInt(e.target.value, 10);
    arState.opacity = val / 100;
    const lbl = document.getElementById('ar-opacity-val');
    if (lbl) lbl.textContent = `${val}%`;
    if (arState.mode === 'photo') renderPhotoFrame();
});

document.getElementById('ar-custom-color')?.addEventListener('input', (e) => {
    arState.hex  = e.target.value;
    arState.name = 'Custom Shade';
    syncUiSummary();
});

document.querySelectorAll('[data-ar-shade]').forEach((btn) => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('[data-ar-shade]').forEach((b) => {
            b.classList.remove('border-[#b80f48]', 'bg-[#f8ecef]');
            b.classList.add('border-[#eadadd]', 'bg-white');
        });
        btn.classList.remove('border-[#eadadd]', 'bg-white');
        btn.classList.add('border-[#b80f48]', 'bg-[#f8ecef]');

        arState.name   = btn.dataset.name || arState.name;
        arState.hex    = btn.dataset.hex || arState.hex;
        arState.tipHex = btn.dataset.tip || '#FFFFFF';
        arState.finish = btn.dataset.finish || arState.finish;
        const colorInput = document.getElementById('ar-custom-color');
        if (colorInput) colorInput.value = arState.hex;
        syncUiSummary();
    });
});

document.querySelectorAll('[data-ar-shape]').forEach((btn) => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('[data-ar-shape]').forEach((b) => b.setAttribute('aria-pressed', 'false'));
        btn.setAttribute('aria-pressed', 'true');
        arState.shape = btn.dataset.arShape || 'Almond';
        syncUiSummary();
    });
});

document.querySelectorAll('[data-ar-length]').forEach((btn) => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('[data-ar-length]').forEach((b) => b.setAttribute('aria-pressed', 'false'));
        btn.setAttribute('aria-pressed', 'true');
        arState.length = btn.dataset.arLength || 'Medium';
        syncUiSummary();
    });
});

document.querySelectorAll('[data-ar-finish]').forEach((btn) => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('[data-ar-finish]').forEach((b) => b.setAttribute('aria-pressed', 'false'));
        btn.setAttribute('aria-pressed', 'true');
        arState.finish = btn.dataset.arFinish || 'High-Gloss';
        syncUiSummary();
    });
});

document.getElementById('ar-snapshot-btn')?.addEventListener('click', () => {
    if (!canvasEl || arState.mode === 'idle') {
        setStatus('Start camera or upload a hand photo first to capture a snapshot.');
        return;
    }
    const a = document.createElement('a');
    a.href = canvasEl.toDataURL('image/png');
    a.download = `maniverse-tryon-${arState.shape.toLowerCase()}.png`;
    a.click();
});

syncUiSummary();
