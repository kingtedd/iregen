<template>
    <router-link
        :to="item.to"
        class="nal-item group mx-1 flex items-center gap-3 rounded-xl px-4 py-2.5 text-sm font-medium transition-all duration-200"
        :class="isActive ? 'nal-active' : 'nal-normal'"
    >
        <component
            :is="iconComponent"
            class="w-4 h-4 flex-shrink-0 transition-all duration-200"
            :class="isActive ? 'opacity-100 scale-110' : 'opacity-75 group-hover:opacity-100'"
        />
        <span class="truncate">{{ item.label }}</span>
        <span v-if="isActive" class="ml-auto h-4 w-1.5 shrink-0 rounded-full bg-orange-300"></span>
    </router-link>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

// Icon map using inline SVG components
import IconDashboard from '@/components/icons/IconDashboard.vue'
import IconUsers from '@/components/icons/IconUsers.vue'
import IconShield from '@/components/icons/IconShield.vue'
import IconDatabase from '@/components/icons/IconDatabase.vue'
import IconApi from '@/components/icons/IconApi.vue'
import IconSettings from '@/components/icons/IconSettings.vue'
import IconTransform from '@/components/icons/IconTransform.vue'
import IconAnalysis from '@/components/icons/IconAnalysis.vue'
import IconTable from '@/components/icons/IconTable.vue'
import IconReport from '@/components/icons/IconReport.vue'
import IconJobs from '@/components/icons/IconJobs.vue'
import IconNotifications from '@/components/icons/IconNotifications.vue'
import IconTenants from '@/components/icons/IconTenants.vue'
import IconMenu from '@/components/icons/IconMenu.vue'
import IconModules from '@/components/icons/IconModules.vue'
import IconFlow from '@/components/icons/IconFlow.vue'
import IconCollector from '@/components/icons/IconCollector.vue'
import IconSync from '@/components/icons/IconSync.vue'
import IconLink from '@/components/icons/IconLink.vue'
import IconClock from '@/components/icons/IconClock.vue'
import IconEmail from '@/components/icons/IconEmail.vue'
import IconLock from '@/components/icons/IconLock.vue'

const props = defineProps({
    item: { type: Object, required: true },
})

const route = useRoute()
const isActive = computed(() => route.path.startsWith(props.item.to))

const iconMap = {
    dashboard: IconDashboard,
    users: IconUsers,
    shield: IconShield,
    database: IconDatabase,
    api: IconApi,
    settings: IconSettings,
    transform: IconTransform,
    analysis: IconAnalysis,
    table: IconTable,
    report: IconReport,
    jobs: IconJobs,
    notifications: IconNotifications,
    tenants: IconTenants,
    menu: IconMenu,
    modules: IconModules,
    flow: IconFlow,
    collector: IconCollector,
    sync: IconSync,
    link: IconLink,
    clock: IconClock,
    email: IconEmail,
    lock: IconLock,
}

const iconComponent = computed(() => iconMap[props.item.icon] ?? IconDashboard)
</script>
