<script setup>
import { ref, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    /**
     * Visual intensity & positioning preset:
     * - 'landing': full intensity with cargo trace telemetry, shipping corridors, AIS blips, fixed across whole page
     * - 'hero': full intensity for hero section
     * - 'auth': full intensity with soft radial vignette (Login / Register)
     * - 'dashboard': subtle intensity fixed backdrop for tables/charts (AuthenticatedLayout)
     */
    variant: {
        type: String,
        default: 'landing',
        validator: (v) => ['landing', 'hero', 'auth', 'dashboard'].includes(v),
    },
    fixed: {
        type: Boolean,
        default: false,
    },
});

const canvasRef = ref(null);
let resizeObserver = null;
let resizeTimer = null;
let lastWidth = 0;
let lastHeight = 0;

// Deterministic PRNG so telemetry geometry stays stable across renders
const mulberry32 = (seed) => {
    let a = seed;
    return () => {
        a = (a + 0x6D2B79F5) | 0;
        let t = Math.imul(a ^ (a >>> 15), 1 | a);
        t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
};

// Organic diagonal wave curve (bottom-left -> top-right)
const waveY = (xNorm, phaseOffset, ampScale, freqScale) => {
    const diag = 0.86 - xNorm * 0.76;
    const w1 = Math.sin(xNorm * 8.2 * freqScale + phaseOffset) * 0.055 * ampScale;
    const w2 = Math.cos(xNorm * 14.5 + phaseOffset * 1.4) * 0.022 * ampScale;
    const w3 = Math.sin(xNorm * 4.1 - phaseOffset * 0.5) * 0.035 * ampScale;
    return diag + w1 + w2 + w3;
};

const renderWave = () => {
    const canvas = canvasRef.value;
    if (!canvas) return;

    // Use window dimensions when fixed or full-viewport
    const W = props.fixed ? window.innerWidth : (canvas.parentElement?.getBoundingClientRect().width || window.innerWidth);
    const H = props.fixed ? window.innerHeight : (canvas.parentElement?.getBoundingClientRect().height || window.innerHeight);

    if (W === 0 || H === 0) return;
    if (W === lastWidth && H === lastHeight) return;
    lastWidth = W;
    lastHeight = H;

    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    canvas.width = W * dpr;
    canvas.height = H * dpr;

    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

    const isLanding = props.variant === 'landing' || props.variant === 'hero';
    const intensity = props.variant === 'dashboard' ? 0.52 : 1.0;
    const rand = mulberry32(99);

    // 1. Deep Obsidian Base (#101820)
    ctx.fillStyle = '#101820';
    ctx.fillRect(0, 0, W, H);

    // 2. Diagonal Volumetric Atmospheric Mist (Lighter blending)
    ctx.globalCompositeOperation = 'lighter';
    const mistStops = [
        { x: W * 0.15, y: H * 0.85, r: W * 0.38, c1: `rgba(53, 75, 96, ${(0.38 * intensity).toFixed(3)})`, c2: 'rgba(16, 24, 32, 0)' },
        { x: W * 0.52, y: H * 0.46, r: W * 0.42, c1: `rgba(115, 148, 172, ${(0.28 * intensity).toFixed(3)})`, c2: `rgba(53, 59, 96, ${(0.09 * intensity).toFixed(3)})` },
        { x: W * 0.84, y: H * 0.16, r: W * 0.35, c1: `rgba(184, 208, 222, ${(0.24 * intensity).toFixed(3)})`, c2: 'rgba(16, 24, 32, 0)' },
    ];
    for (const m of mistStops) {
        const g = ctx.createRadialGradient(m.x, m.y, 0, m.x, m.y, m.r);
        g.addColorStop(0, m.c1);
        g.addColorStop(0.55, m.c2);
        g.addColorStop(1, 'rgba(16, 24, 32, 0)');
        ctx.fillStyle = g;
        ctx.fillRect(0, 0, W, H);
    }

    // 3. Soft Volumetric Spine Ribbon
    for (let k = 0; k < 5; k++) {
        ctx.beginPath();
        for (let i = 0; i <= 100; i++) {
            const xn = i / 100;
            const x = xn * W;
            const y = waveY(xn, 0.35 + k * 0.12, 1.0, 1.0) * H;
            if (i === 0) ctx.moveTo(x, y);
            else ctx.lineTo(x, y);
        }
        const spineGrad = ctx.createLinearGradient(0, H * 0.9, W, H * 0.1);
        spineGrad.addColorStop(0, 'rgba(53, 59, 96, 0)');
        spineGrad.addColorStop(0.3, `rgba(115, 148, 172, ${(0.08 * intensity).toFixed(3)})`);
        spineGrad.addColorStop(0.6, `rgba(184, 208, 222, ${(0.11 * intensity).toFixed(3)})`);
        spineGrad.addColorStop(1, 'rgba(115, 148, 172, 0)');
        ctx.strokeStyle = spineGrad;
        ctx.lineWidth = 48 - k * 7;
        ctx.lineCap = 'round';
        ctx.stroke();
    }

    // 4. Wireframe Plexus Mesh (Lower Flank)
    ctx.globalCompositeOperation = 'source-over';
    const nodes = [];
    for (let i = 0; i < 65; i++) {
        const xn = 0.02 + rand() * 0.96;
        const yBase = waveY(xn, 0.4, 1.0, 1.0);
        const yOff = 0.005 + rand() * 0.19;
        nodes.push({ x: xn * W, y: (yBase + yOff) * H, xn });
    }
    const maxDist = Math.max(95, Math.min(140, W * 0.09));
    for (let i = 0; i < nodes.length; i++) {
        for (let j = i + 1; j < nodes.length; j++) {
            const dx = nodes[i].x - nodes[j].x;
            const dy = nodes[i].y - nodes[j].y;
            const dist = Math.hypot(dx, dy);
            if (dist < maxDist) {
                const fade = (1 - dist / maxDist) * 0.25 * intensity * Math.sin(nodes[i].xn * Math.PI);
                ctx.beginPath();
                ctx.moveTo(nodes[i].x, nodes[i].y);
                ctx.lineTo(nodes[j].x, nodes[j].y);
                ctx.strokeStyle = `rgba(184, 208, 222, ${fade.toFixed(3)})`;
                ctx.lineWidth = 0.65;
                ctx.stroke();
            }
        }
    }

    // 5. 28 Silky Additive Filaments
    ctx.globalCompositeOperation = 'lighter';
    for (let f = 0; f < 28; f++) {
        const phase = 0.15 + (f - 14) * 0.13;
        const amp = 0.78 + rand() * 0.62;
        const freq = 0.9 + rand() * 0.2;
        const yShift = (f - 14) * 0.0065;
        const isCrest = f >= 12 && f <= 16;

        ctx.beginPath();
        for (let i = 0; i <= 140; i++) {
            const xn = (i / 140) * 1.08 - 0.04;
            const x = xn * W;
            const y = (waveY(xn, phase, amp, freq) + yShift) * H;
            if (i === 0) ctx.moveTo(x, y);
            else ctx.lineTo(x, y);
        }

        const lg = ctx.createLinearGradient(0, H * 0.9, W, H * 0.1);
        lg.addColorStop(0, 'rgba(53, 59, 96, 0)');
        lg.addColorStop(0.22, `rgba(115, 148, 172, ${((isCrest ? 0.35 : 0.12) * intensity).toFixed(3)})`);
        lg.addColorStop(0.55, isCrest
            ? `rgba(240, 245, 247, ${(0.62 * intensity).toFixed(3)})`
            : `rgba(184, 208, 222, ${(0.20 * intensity).toFixed(3)})`
        );
        lg.addColorStop(0.85, `rgba(184, 208, 222, ${((isCrest ? 0.42 : 0.12) * intensity).toFixed(3)})`);
        lg.addColorStop(1, 'rgba(53, 59, 96, 0)');

        ctx.strokeStyle = lg;
        ctx.lineWidth = isCrest ? (0.9 + rand() * 0.9) : (0.45 + rand() * 0.55);
        ctx.stroke();
    }

    // 6. Bokeh Particles & Micro Telemetry Nodes
    for (let i = 0; i < 40; i++) {
        const xn = 0.05 + rand() * 0.90;
        const yn = waveY(xn, 0.4, 1.0, 1.0) + (rand() - 0.45) * 0.28;
        const px = xn * W;
        const py = yn * H;
        const isBokeh = rand() > 0.55;

        if (isBokeh) {
            const r = 4 + rand() * 10;
            const bg = ctx.createRadialGradient(px, py, 0, px, py, r);
            bg.addColorStop(0, `rgba(184, 208, 222, ${(0.35 * intensity).toFixed(3)})`);
            bg.addColorStop(0.45, `rgba(115, 148, 172, ${(0.12 * intensity).toFixed(3)})`);
            bg.addColorStop(1, 'rgba(16, 24, 32, 0)');
            ctx.fillStyle = bg;
            ctx.beginPath();
            ctx.arc(px, py, r, 0, Math.PI * 2);
            ctx.fill();
        } else {
            ctx.fillStyle = `rgba(240, 245, 247, ${((0.35 + rand() * 0.55) * intensity).toFixed(3)})`;
            ctx.beginPath();
            ctx.arc(px, py, 0.8 + rand() * 1.4, 0, Math.PI * 2);
            ctx.fill();
        }
    }

    // =========================================================================
    // 7. CARGOTRACE THEMATIC ELEMENTS (Nautical corridors, Waypoints, AIS Blips)
    // =========================================================================
    if (isLanding) {
        ctx.globalCompositeOperation = 'source-over';

        // 7a. Geodesic Nautical Shipping Lane Corridor (Dashed parallel vectors)
        const corridorOffsets = [-0.028, 0.038];
        ctx.save();
        ctx.setLineDash([6, 8]);
        for (const offset of corridorOffsets) {
            ctx.beginPath();
            for (let i = 0; i <= 100; i++) {
                const xn = (i / 100) * 1.05 - 0.02;
                const x = xn * W;
                const y = (waveY(xn, 0.4, 0.95, 1.0) + offset) * H;
                if (i === 0) ctx.moveTo(x, y);
                else ctx.lineTo(x, y);
            }
            ctx.strokeStyle = 'rgba(184, 208, 222, 0.16)';
            ctx.lineWidth = 1.0;
            ctx.stroke();
        }
        ctx.restore();

        // 7b. Tactical Nautical Radar / Range Rings in Upper-Right Quadrant
        const radarX = W * 0.88;
        const radarY = H * 0.22;
        ctx.save();
        // Concentric range rings
        [40, 80, 130].forEach((r, idx) => {
            ctx.beginPath();
            ctx.arc(radarX, radarY, r, 0, Math.PI * 2);
            ctx.strokeStyle = idx === 1 ? 'rgba(184, 208, 222, 0.18)' : 'rgba(115, 148, 172, 0.10)';
            ctx.lineWidth = 0.8;
            if (idx === 1) ctx.setLineDash([3, 4]);
            ctx.stroke();
            ctx.setLineDash([]);
        });
        // Crosshair reticle
        ctx.beginPath();
        ctx.moveTo(radarX - 145, radarY);
        ctx.lineTo(radarX + 145, radarY);
        ctx.moveTo(radarX, radarY - 145);
        ctx.lineTo(radarX, radarY + 145);
        ctx.strokeStyle = 'rgba(184, 208, 222, 0.12)';
        ctx.lineWidth = 0.6;
        ctx.stroke();
        ctx.restore();

        // 7c. Specific CargoTrace Waypoint nodes along the corridor (clean telemetry nodes, no text clutter)
        const waypointNodes = [0.18, 0.42, 0.68, 0.90];

        for (const xn of waypointNodes) {
            const wx = xn * W;
            const wy = waveY(xn, 0.4, 1.0, 1.0) * H;

            // Target core dot
            ctx.beginPath();
            ctx.arc(wx, wy, 2.5, 0, Math.PI * 2);
            ctx.fillStyle = xn === 0.68 ? '#F43F5E' : '#B8D0DE';
            ctx.fill();

            // Concentric pulse ring
            ctx.beginPath();
            ctx.arc(wx, wy, 6.5, 0, Math.PI * 2);
            ctx.strokeStyle = xn === 0.68 ? 'rgba(244, 63, 94, 0.45)' : 'rgba(184, 208, 222, 0.22)';
            ctx.lineWidth = 0.8;
            ctx.stroke();
        }
    }

    ctx.globalCompositeOperation = 'source-over';
};

onMounted(() => {
    renderWave();
    requestAnimationFrame(renderWave);

    window.addEventListener('resize', () => {
        if (resizeTimer) clearTimeout(resizeTimer);
        resizeTimer = setTimeout(renderWave, 100);
    });

    if (typeof ResizeObserver !== 'undefined' && canvasRef.value?.parentElement) {
        resizeObserver = new ResizeObserver(() => {
            if (resizeTimer) clearTimeout(resizeTimer);
            resizeTimer = setTimeout(renderWave, 100);
        });
        resizeObserver.observe(canvasRef.value.parentElement);
    }
});

onUnmounted(() => {
    if (resizeObserver) resizeObserver.disconnect();
    if (resizeTimer) clearTimeout(resizeTimer);
});
</script>

<template>
    <div
        :class="[
            'pointer-events-none inset-0 overflow-hidden select-none',
            fixed ? 'fixed z-0' : 'absolute z-0'
        ]"
        aria-hidden="true"
    >
        <canvas ref="canvasRef" class="block h-full w-full"></canvas>

        <!-- Readability vignette tailored per layout -->
        <div
            v-if="variant === 'landing' || variant === 'hero'"
            class="absolute inset-0"
            style="background: linear-gradient(95deg, rgba(16,24,32,0.85) 0%, rgba(16,24,32,0.65) 28%, rgba(16,24,32,0.10) 65%, rgba(16,24,32,0.40) 100%);"
        ></div>
        <div
            v-else-if="variant === 'auth'"
            class="absolute inset-0"
            style="background: radial-gradient(circle at 50% 50%, rgba(16,24,32,0.25) 0%, rgba(16,24,32,0.72) 100%);"
        ></div>
        <div
            v-else
            class="absolute inset-0"
            style="background: linear-gradient(180deg, rgba(16,24,32,0.35) 0%, rgba(16,24,32,0.55) 100%);"
        ></div>
    </div>
</template>
