<template>
    <div class="nav-group">
        <button
            @click="toggle"
            class="nav-group-header group mx-1 flex w-[calc(100%-0.5rem)] items-center gap-3 rounded-xl px-4 py-2.5 text-sm font-medium transition-all duration-200"
            :class="isChildActive ? 'text-white/95' : 'text-slate-300/80 hover:text-white hover:bg-white/[0.06]'"
        >
            <component
                :is="iconComponent"
                class="w-4 h-4 flex-shrink-0 transition-all duration-200"
                :class="isChildActive ? 'opacity-100 scale-110' : 'opacity-60 group-hover:opacity-100'"
            />
            <span class="truncate flex-1 text-left">{{ group.label }}</span>
            <svg
                class="w-3.5 h-3.5 flex-shrink-0 transition-transform duration-200"
                :class="{ 'rotate-90': isOpen }"
                fill="none"
                viewBox="0 0 24 24"
                stroke-width="2"
                stroke="currentColor"
            >
                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
            </svg>
        </button>

        <Transition name="nav-collapse">
            <div v-show="isOpen" class="nav-group-children mt-0.5 space-y-0.5 overflow-hidden">
                <router-link
                    v-for="child in group.children"
                    :key="child.to"
                    :to="child.to"
                    class="nav-child-item group mx-1 flex items-center gap-3 rounded-lg px-4 py-2 text-[13px] font-medium transition-all duration-200"
                    :class="isRouteActive(child.to) ? 'nav-child-active' : 'nav-child-normal'"
                    :style="{ paddingLeft: '2.75rem' }"
                >
                    <span class="w-1 h-1 rounded-full flex-shrink-0 transition-all duration-200"
                          :class="isRouteActive(child.to) ? 'bg-orange-400 scale-125' : 'bg-slate-500 group-hover:bg-slate-400'"
                    />
                    <span class="truncate">{{ child.label }}</span>
                </router-link>
            </div>
        </Transition>
    </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { useRoute } from 'vue-router'

// Icon imports
import IconDashboard from '@/components/icons/IconDashboard.vue'
import IconCollector from '@/components/icons/IconCollector.vue'
import IconTransform from '@/components/icons/IconTransform.vue'
import IconReport from '@/components/icons/IconReport.vue'
import IconSettings from '@/components/icons/IconSettings.vue'
import IconShield from '@/components/icons/IconShield.vue'

const props = defineProps({
    group: { type: Object, required: true },
})

const route = useRoute()

const iconMap = {
    dashboard: IconDashboard,
    collector: IconCollector,
    transform: IconTransform,
    report: IconReport,
    settings: IconSettings,
    shield: IconShield,
}

const iconComponent = computed(() => iconMap[props.group.icon] ?? IconDashboard)

const isChildActive = computed(() => {
    return (props.group.children || []).some(child => isRouteActive(child.to))
})

const isOpen = ref(isChildActive.value)

watch(isChildActive, (val) => {
    if (val) isOpen.value = true
})

watch(() => route.path, () => {
    if (isChildActive.value) isOpen.value = true
})

function toggle() {
    isOpen.value = !isOpen.value
}

function isRouteActive(path) {
    if (path === '/') return route.path === '/'
    return route.path.startsWith(path)
}
</script>

<style scoped>
.nav-collapse-enter-active,
.nav-collapse-leave-active {
    transition: all 0.2s ease;
    max-height: 500px;
    opacity: 1;
}
.nav-collapse-enter-from,
.nav-collapse-leave-to {
    max-height: 0;
    opacity: 0;
}

.nav-child-active {
    color: rgba(255, 255, 255, 0.95);
    background: rgba(255, 255, 255, 0.08);
}

.nav-child-normal {
    color: rgba(203, 213, 225, 0.65);
}

.nav-child-normal:hover {
    color: rgba(255, 255, 255, 0.9);
    background: rgba(255, 255, 255, 0.04);
}
</style>
