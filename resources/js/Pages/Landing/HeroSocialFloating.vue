<template>
    <div class="hsf-layer" aria-hidden="true">
        <div
            v-for="(orb, idx) in orbs"
            :key="idx"
            class="hsf-orb"
            :style="{
                left: orb.left,
                top: orb.top,
                width: `${orb.size}px`,
                height: `${orb.size}px`,
                color: orb.color,
                fontSize: `${Math.round(orb.size * 0.5)}px`,
                boxShadow: `0 0 22px ${orb.glow}, inset 0 0 10px rgba(255,255,255,0.12)`,
                '--dur': `${orb.dur}s`,
                '--delay': `${orb.delay}s`,
            }"
        >
            <i :class="orb.icon"></i>
        </div>
    </div>
</template>

<script setup>
const orbs = [
    { icon: 'ti ti-brand-facebook', color: '#60a5fa', glow: 'rgba(59, 130, 246, 0.45)', left: '7%', top: '20%', size: 46, dur: 6.2, delay: 0 },
    { icon: 'ti ti-brand-tiktok', color: '#f472b6', glow: 'rgba(236, 72, 153, 0.45)', left: '44%', top: '16%', size: 42, dur: 7.4, delay: -1.8 },
    { icon: 'ti ti-brand-instagram', color: '#fb7185', glow: 'rgba(244, 63, 94, 0.45)', left: '89%', top: '22%', size: 48, dur: 6.8, delay: -3.1 },
    { icon: 'ti ti-brand-youtube', color: '#f87171', glow: 'rgba(239, 68, 68, 0.45)', left: '12%', top: '76%', size: 44, dur: 7.8, delay: -2.4 },
    { icon: 'ti ti-brand-telegram', color: '#38bdf8', glow: 'rgba(14, 165, 233, 0.45)', left: '52%', top: '78%', size: 44, dur: 6.6, delay: -0.9 },
    { icon: 'ti ti-heart-filled', color: '#fb7185', glow: 'rgba(244, 63, 94, 0.5)', left: '91%', top: '68%', size: 38, dur: 5.8, delay: -4.2 },
    { icon: 'ti ti-thumb-up-filled', color: '#93c5fd', glow: 'rgba(96, 165, 250, 0.45)', left: '34%', top: '82%', size: 38, dur: 7.1, delay: -2.7 },
    { icon: 'ti ti-flame', color: '#fb923c', glow: 'rgba(249, 115, 22, 0.45)', left: '74%', top: '14%', size: 40, dur: 6.4, delay: -1.3 },
];
</script>

<style scoped>
.hsf-layer {
    position: absolute;
    inset: 0;
    pointer-events: none;
    overflow: hidden;
    z-index: 1;
}
.hsf-orb {
    position: absolute;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(255, 255, 255, 0.24);
    will-change: transform, opacity;
    animation: hsfFloatOrb var(--dur) ease-in-out var(--delay) infinite;
}
@keyframes hsfFloatOrb {
    0%, 100% {
        transform: translate3d(0, 0, 0) rotate(-6deg) scale(0.96);
        opacity: 0.72;
    }
    50% {
        transform: translate3d(8px, -18px, 0) rotate(8deg) scale(1.06);
        opacity: 0.98;
    }
}
@media (max-width: 768px) {
    .hsf-orb {
        opacity: 0.45 !important;
        transform: scale(0.8);
    }
}
</style>
