<template>
    <div class="stat-card flex items-center gap-4 rounded-2xl border p-5">
        <div class="stat-icon w-12 h-12 rounded-xl flex items-center justify-center text-2xl flex-shrink-0" :style="{ background: palette.soft, color: palette.accent }">
            {{ stat.icon }}
        </div>
        <div class="min-w-0 flex-1">
            <p class="text-[11px] font-semibold uppercase tracking-[0.13em] text-slate-500">{{ stat.label }}</p>
            <p v-if="loading" class="mt-1 h-7 w-16 rounded-md bg-slate-200 animate-pulse" />
            <p v-else class="mt-0.5 text-2xl font-bold text-slate-800">{{ stat.value }}</p>
        </div>
        <div class="stat-edge h-10 w-1.5 rounded-full" :style="{ background: palette.edge }" />
    </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
    stat: { type: Object, required: true },
    loading: { type: Boolean, default: false },
})

const palettes = {
    teal: {
        accent: '#0f766e',
        soft: 'rgba(15, 118, 110, 0.14)',
        edge: 'linear-gradient(180deg, rgba(15, 118, 110, 0.8), rgba(15, 118, 110, 0.2))',
    },
    amber: {
        accent: '#c2410c',
        soft: 'rgba(249, 115, 22, 0.14)',
        edge: 'linear-gradient(180deg, rgba(249, 115, 22, 0.8), rgba(249, 115, 22, 0.2))',
    },
    blue: {
        accent: '#0369a1',
        soft: 'rgba(3, 105, 161, 0.14)',
        edge: 'linear-gradient(180deg, rgba(3, 105, 161, 0.82), rgba(3, 105, 161, 0.2))',
    },
    green: {
        accent: '#15803d',
        soft: 'rgba(21, 128, 61, 0.14)',
        edge: 'linear-gradient(180deg, rgba(21, 128, 61, 0.8), rgba(21, 128, 61, 0.2))',
    },
}

const palette = computed(() => palettes[props.stat.color] ?? palettes.teal)
</script>

<style scoped>
.stat-card {
    border-color: var(--line-soft);
    background: linear-gradient(160deg, rgba(255, 255, 255, 0.92), rgba(245, 250, 255, 0.82));
    box-shadow: var(--card-shadow-soft);
    transition: transform 0.22s ease, box-shadow 0.22s ease;
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--card-shadow);
}

.stat-icon {
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.7);
}
</style>
