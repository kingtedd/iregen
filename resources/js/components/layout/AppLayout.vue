<template>
    <div class="app-shell min-h-screen flex">
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="app-sidebar fixed inset-y-0 left-0 z-50 w-72 flex flex-col transition-transform duration-200 lg:translate-x-0 lg:static lg:inset-auto"
        >
            <div class="app-brand flex items-center gap-3 px-5 py-4">
                <div class="brand-emblem w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0 shadow-sm">
                    <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 0 0 6 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0 1 18 16.5h-2.25m-7.5 0h7.5m-7.5 0-1 3m8.5-3 1 3m0 0 .5 1.5m-.5-1.5h-9.5m0 0-.5 1.5" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-white text-base font-bold truncate tracking-tight">iRegen Studio</p>
                    <p class="text-xs truncate text-slate-300/90">{{ auth.user?.tenant?.name ?? 'Tenant' }}</p>
                </div>
            </div>

            <nav class="flex-1 overflow-y-auto px-2 py-4">
                <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-[0.25em] text-slate-300/50">Workspace</p>
                <div class="space-y-1 ux-stagger">
                    <!-- 1. Dashboard (single item) -->
                    <NavItem :item="{ to: '/dashboard', label: 'Dashboard', icon: 'dashboard' }" />

                    <!-- 2. Data Collector -->
                    <NavGroup :group="navGroups.dataCollector" />

                    <!-- 3. Data Manipulation -->
                    <NavGroup :group="navGroups.dataManipulation" />

                    <!-- 4. Report Generator -->
                    <NavGroup :group="navGroups.reportGenerator" />

                    <!-- 5. Settings -->
                    <NavGroup :group="navGroups.settings" />

                    <!-- 6. Administrator -->
                    <NavGroup :group="navGroups.administrator" />
                </div>
            </nav>

            <div class="px-3 py-3 border-t border-white/10 backdrop-blur-sm">
                <div class="user-chip flex items-center gap-3 rounded-xl px-3 py-2.5">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 text-white font-semibold text-xs shadow-sm bg-white/15 ring-1 ring-white/25">
                        {{ userInitial }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-white text-xs font-semibold truncate">{{ auth.user?.profile?.full_name ?? auth.user?.email ?? 'User' }}</p>
                        <p class="text-xs truncate text-slate-300/80">{{ auth.user?.email }}</p>
                    </div>
                    <button @click="handleLogout" title="Logout" class="logout-btn p-1.5 rounded-lg transition-all duration-200">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 9V5.25A2.25 2.25 0 0 1 10.5 3h6a2.25 2.25 0 0 1 2.25 2.25v13.5A2.25 2.25 0 0 1 16.5 21h-6a2.25 2.25 0 0 1-2.25-2.25V15M12 9l3 3m0 0-3 3m3-3H2.25" />
                        </svg>
                    </button>
                </div>
            </div>
        </aside>

        <div
            v-if="sidebarOpen"
            class="fixed inset-0 z-40 bg-black/60 lg:hidden"
            @click="sidebarOpen = false"
        />

        <div class="flex-1 flex flex-col min-w-0">
            <header class="topbar sticky top-0 z-30 mx-3 mt-3 rounded-2xl px-4 py-3 sm:mx-5 sm:px-5">
                <button
                    @click="sidebarOpen = !sidebarOpen"
                    class="lg:hidden text-slate-500 hover:text-slate-700 transition p-1.5 rounded-lg hover:bg-slate-100/80"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>

                <div class="flex min-w-0 items-center gap-2 text-sm">
                    <span class="hidden sm:inline text-slate-400">Command Center</span>
                    <span class="hidden sm:inline text-slate-300">/</span>
                    <span class="truncate text-slate-700 font-semibold">{{ currentTitle }}</span>
                </div>

                <div class="ml-auto flex items-center gap-3 text-sm text-slate-500">
                    <span class="page-chip hidden sm:inline-flex">{{ currentTitle }}</span>
                    <span class="hidden md:inline truncate max-w-[240px]">{{ auth.user?.email }}</span>
                </div>
            </header>

            <main class="flex-1 overflow-auto p-4 sm:p-6 lg:p-8">
                <div class="mx-auto w-full max-w-[1380px] ux-fade-up">
                    <router-view />
                </div>
            </main>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import NavItem from '@/components/layout/NavItem.vue'
import NavGroup from '@/components/layout/NavGroup.vue'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()
const sidebarOpen = ref(false)

const navGroups = {
    dataCollector: {
        label: 'Data Collector',
        icon: 'collector',
        children: [
            { to: '/data-sources',        label: 'Data Sources' },
            { to: '/global-variables',    label: 'Global Variables' },
            { to: '/api-definitions',     label: 'API Definitions' },
            { to: '/flows',               label: 'Flow Orchestration' },
            { to: '/flows/templates',     label: 'Flow Templates' },
        ],
    },
    dataManipulation: {
        label: 'Data Manipulation',
        icon: 'transform',
        children: [
            { to: '/data-manipulations',  label: 'Manipulations' },
            { to: '/data-analyses',       label: 'Analyses' },
            { to: '/table-views',         label: 'Table Views' },
        ],
    },
    reportGenerator: {
        label: 'Report Generator',
        icon: 'report',
        children: [
            { to: '/reports',             label: 'Report Templates' },
            { to: '/report-jobs',         label: 'Report Jobs' },
            { to: '/scheduled-jobs',      label: 'Scheduled Jobs' },
        ],
    },
    settings: {
        label: 'Settings',
        icon: 'settings',
        children: [
            { to: '/settings',            label: 'General' },
            { to: '/users',               label: 'Users' },
            { to: '/roles',               label: 'Roles' },
            { to: '/notification-templates', label: 'Notification Templates' },
            { to: '/notifications',       label: 'Notifications' },
            { to: '/modules',             label: 'Modules' },
        ],
    },
    administrator: {
        label: 'Administrator',
        icon: 'shield',
        children: [
            { to: '/tenants',             label: 'Tenants' },
            { to: '/menus',               label: 'Menu Manager' },
        ],
    },
}

const currentTitle = computed(() => route.meta?.title ?? 'iRegen')
const userInitial = computed(() => {
    const name = auth.user?.profile?.full_name ?? auth.user?.email ?? 'U'
    return name.charAt(0).toUpperCase()
})

onMounted(() => {
    if (!auth.user) {
        auth.fetchMe()
    }
})

async function handleLogout() {
    await auth.logout()
    router.push({ name: 'login' })
}
</script>

<style scoped>
.app-sidebar {
    background: linear-gradient(188deg, #0c1d2f 0%, #0f3046 53%, #0d4a56 100%);
    box-shadow: 20px 0 40px rgba(8, 26, 41, 0.25);
}

.app-brand {
    border-bottom: 1px solid rgba(255, 255, 255, 0.12);
    background: linear-gradient(130deg, rgba(255, 255, 255, 0.13), rgba(255, 255, 255, 0.03));
}

.brand-emblem {
    background: linear-gradient(138deg, var(--accent-500), #f59e0b);
}

.user-chip {
    border: 1px solid rgba(255, 255, 255, 0.15);
    background: linear-gradient(155deg, rgba(255, 255, 255, 0.13), rgba(255, 255, 255, 0.03));
}

.logout-btn {
    color: rgba(207, 222, 235, 0.85);
}

.logout-btn:hover {
    color: #fecaca;
    background: rgba(220, 38, 38, 0.14);
}

.topbar {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    border: 1px solid rgba(189, 208, 222, 0.8);
    background: rgba(255, 255, 255, 0.74);
    backdrop-filter: blur(10px);
    box-shadow: 0 10px 24px rgba(18, 33, 50, 0.12);
}

.page-chip {
    border-radius: 999px;
    padding: 0.25rem 0.65rem;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    color: var(--brand-600);
    background: rgba(15, 118, 110, 0.13);
}
</style>
