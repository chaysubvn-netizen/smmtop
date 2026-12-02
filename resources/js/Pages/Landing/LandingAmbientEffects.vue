<template>
    <div v-if="enabled" class="lae-layer" aria-hidden="true">
        <span
            v-for="f in snowflakes"
            :key="`sf-${f.id}`"
            class="lae-flake"
            :style="{
                left: `${f.left}%`,
                width: `${f.size}px`,
                height: `${f.size}px`,
                background: snowColor,
                boxShadow: snowShadow,
                '--dur': `${f.duration}s`,
                '--delay': `${f.delay}s`,
                '--drift': `${f.drift}px`,
                '--op': f.opacity,
            }"
        />
    </div>

    <button
        type="button"
        class="lae-toggle-btn"
        @click="enabled = !enabled"
        :title="enabled ? 'Tắt hiệu ứng tuyết rơi' : 'Bật hiệu ứng tuyết rơi'"
        :style="{
            background: isDark ? 'rgba(24, 24, 27, 0.85)' : 'rgba(255, 255, 255, 0.9)',
            color: isDark ? '#e9d5ff' : '#1e293b',
            border: isDark ? '1px solid rgba(192, 132, 252, 0.35)' : '1px solid rgba(148, 163, 184, 0.35)',
            boxShadow: '0 8px 20px rgba(15, 23, 42, 0.14)',
        }"
    >
        <i :class="enabled ? 'ti ti-snowflake text-info' : 'ti ti-snowflake-off text-muted'" style="font-size: 15px;"></i>
        <span>{{ enabled ? 'Tuyết rơi: Bật' : 'Tuyết rơi: Tắt' }}</span>
    </button>
</template>

<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
    theme: {
        type: String,
        default: 'indigo',
    },
});

const enabled = ref(true);

const snowflakes = Array.from({ length: 34 }, (_, i) => {
    const seed = (i * 37 + 13) % 100;
    const size = 4 + (i % 5) * 1.8;
    const left = (i * 3.03 + (seed % 7)) % 99;
    const duration = 7 + (i % 7) * 1.6;
    const delay = -((i * 1.1) % 12);
    const drift = (i % 2 === 0 ? 1 : -1) * (18 + (seed % 34));
    const opacity = 0.45 + (i % 4) * 0.14;
    return { id: i, size, left, duration, delay, drift, opacity };
});

const isDark = computed(() => props.theme === 'neon' || props.theme === 'dark');

const snowColor = computed(() => {
    if (isDark.value) return 'rgba(255, 255, 255, 0.92)';
    if (props.theme === 'emerald') return 'rgba(209, 250, 229, 0.95)';
    return 'rgba(219, 234, 254, 0.95)';
});

const snowShadow = computed(() => {
    if (isDark.value) return '0 0 8px rgba(192, 132, 252, 0.85)';
    return '0 0 6px rgba(37, 99, 235, 0.35)';
});
</script>

<style scoped>
.lae-layer {
    position: fixed;
    inset: 0;
    pointer-events: none;
    overflow: hidden;
    z-index: 60;
}
.lae-flake {
    position: absolute;
    top: -20px;
    border-radius: 50%;
    will-change: transform, opacity;
    animation: laeSnowFall var(--dur) linear var(--delay) infinite;
}
@keyframes laeSnowFall {
    0% {
        transform: translate3d(0, -10px, 0) rotate(0deg);
        opacity: 0;
    }
    10% {
        opacity: var(--op);
    }
    85% {
        opacity: var(--op);
    }
    100% {
        transform: translate3d(var(--drift), 106vh, 0) rotate(360deg);
        opacity: 0;
    }
}
.lae-toggle-btn {
    position: fixed;
    left: 18px;
    bottom: 22px;
    z-index: 95;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius: 999px;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
    backdrop-filter: blur(10px);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.lae-toggle-btn:hover {
    transform: translateY(-2px);
}
.lae-toggle-btn:active {
    transform: scale(0.94);
}
</style>
