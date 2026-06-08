<template>
    <div class="space-y-6">
        <!-- Hero Section -->
        <section class="section-card hero-card p-6 sm:p-7 ux-fade-up">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">Operations Overview</p>
                    <h1 class="mt-2 text-3xl font-bold text-slate-800">Welcome back, {{ firstName }}</h1>
                    <p class="mt-2 text-sm text-slate-500">Track your data pipelines, access control, and reporting activity from one place.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 lg:min-w-[360px]">
                    <div class="hero-pill rounded-xl px-4 py-3">
                        <p class="text-[11px] uppercase tracking-[0.14em] text-slate-500 font-semibold">Tenant</p>
                        <p class="mt-1 text-sm font-semibold text-slate-700">{{ auth.user?.tenant?.name ?? 'N/A' }}</p>
                    </div>
                    <div class="hero-pill rounded-xl px-4 py-3">
                        <p class="text-[11px] uppercase tracking-[0.14em] text-slate-500 font-semibold">Unread Alerts</p>
                        <p class="mt-1 text-sm font-semibold" :class="summary.counts?.unread_notifications > 0 ? 'text-orange-600' : 'text-slate-700'">
                            {{ summary.counts?.unread_notifications ?? 0 }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Primary Stats (8 cards) -->
        <section class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 ux-stagger">
            <StatCard v-for="stat in primaryStats" :key="stat.label" :stat="stat" :loading="loading" />
        </section>

        <!-- Secondary Stats (4 cards) -->
        <section class="grid grid-cols-2 gap-4 sm:grid-cols-4 ux-stagger">
            <StatCard v-for="stat in secondaryStats" :key="stat.label" :stat="stat" :loading="loading" />
        </section>

        <!-- Charts Row -->
        <section class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            <!-- Data Sources by Type -->
            <div class="section-card p-5 sm:p-6">
                <h3 class="text-slate-800 font-semibold text-sm mb-4">Data Sources by Type</h3>
                <div v-if="loading" class="flex items-center justify-center h-48">
                    <div class="animate-pulse text-slate-400 text-sm">Loading...</div>
                </div>
                <div v-else-if="summary.data_sources_by_type?.length" class="space-y-3">
                    <div v-for="ds in summary.data_sources_by_type" :key="ds.type" class="flex items-center gap-3">
                        <span class="w-20 text-xs font-semibold text-slate-600 uppercase">{{ ds.type }}</span>
                        <div class="flex-1 h-7 rounded-lg bg-slate-100 overflow-hidden">
                            <div
                                class="h-full rounded-lg transition-all duration-700"
                                :style="{ width: dsBarWidth(ds.count) + '%', background: ds.type === 'api' ? 'linear-gradient(90deg, #f59e0b, #f97316)' : 'linear-gradient(90deg, #0f766e, #14b8a6)' }"
                            />
                        </div>
                        <span class="w-10 text-right text-sm font-bold text-slate-700">{{ ds.count }}</span>
                    </div>
                </div>
                <div v-else class="flex items-center justify-center h-48 text-slate-400 text-sm">No data sources configured</div>
            </div>

            <!-- Report Jobs by Status -->
            <div class="section-card p-5 sm:p-6">
                <h3 class="text-slate-800 font-semibold text-sm mb-4">Report Jobs (Last 30 Days)</h3>
                <div v-if="loading" class="flex items-center justify-center h-48">
                    <div class="animate-pulse text-slate-400 text-sm">Loading...</div>
                </div>
                <div v-else-if="summary.report_jobs_by_status?.length" class="space-y-3">
                    <div v-for="rj in summary.report_jobs_by_status" :key="rj.status" class="flex items-center gap-3">
                        <span class="w-20 text-xs font-semibold uppercase" :class="statusColor(rj.status)">{{ rj.status }}</span>
                        <div class="flex-1 h-7 rounded-lg bg-slate-100 overflow-hidden">
                            <div
                                class="h-full rounded-lg transition-all duration-700"
                                :style="{ width: rjBarWidth(rj.count) + '%', background: statusGradient(rj.status) }"
                            />
                        </div>
                        <span class="w-10 text-right text-sm font-bold text-slate-700">{{ rj.count }}</span>
                    </div>
                </div>
                <div v-else class="flex items-center justify-center h-48 text-slate-400 text-sm">No report jobs yet</div>
            </div>
        </section>

        <!-- Activity + Quick Actions -->
        <section class="grid grid-cols-1 gap-6 xl:grid-cols-[1.35fr_1fr]">
            <!-- Recent Activity -->
            <div class="section-card p-5 sm:p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-slate-800 font-semibold text-sm">Recent Activity</h3>
                    <router-link to="/report-jobs" class="text-xs font-semibold text-teal-600 hover:text-teal-700">View all →</router-link>
                </div>
                <div v-if="loading" class="space-y-3">
                    <div v-for="i in 4" :key="i" class="animate-pulse h-12 rounded-lg bg-slate-100" />
                </div>
                <div v-else-if="summary.recent_jobs?.length" class="space-y-2">
                    <div v-for="job in summary.recent_jobs" :key="job.id" class="flex items-center gap-3 rounded-lg border border-slate-200/70 p-3 hover:bg-slate-50/60 transition">
                        <span class="w-8 h-8 rounded-lg flex items-center justify-center text-sm" :class="jobStatusBadge(job.status)">
                            {{ jobStatusIcon(job.status) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-700 truncate">{{ job.report_template_id ? 'Report Job #' + job.id : 'Job #' + job.id }}</p>
                            <p class="text-xs text-slate-500">{{ formatDate(job.created_at) }}</p>
                        </div>
                        <span class="text-xs font-semibold px-2 py-1 rounded-full" :class="jobStatusBadge(job.status)">{{ job.status ?? 'pending' }}</span>
                    </div>
                </div>
                <div v-else class="flex items-center justify-center h-40 text-slate-400 text-sm">No recent activity</div>
            </div>

            <!-- Quick Actions + System Info -->
            <div class="space-y-6">
                <div class="section-card p-5 sm:p-6">
                    <h3 class="text-slate-800 font-semibold text-sm mb-4">Quick Actions</h3>
                    <div class="grid grid-cols-1 gap-3">
                        <router-link
                            v-for="action in quickActions"
                            :key="action.to"
                            :to="action.to"
                            class="action-tile group flex items-center gap-3 rounded-xl border p-3 text-sm"
                        >
                            <span class="action-icon w-10 h-10 rounded-lg flex items-center justify-center text-base">{{ action.emoji }}</span>
                            <span class="min-w-0">
                                <span class="block font-semibold text-slate-700 truncate">{{ action.label }}</span>
                                <span class="block text-xs text-slate-500 truncate">{{ action.description }}</span>
                            </span>
                            <svg class="w-4 h-4 ml-auto text-slate-400 transition-transform duration-200 group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                            </svg>
                        </router-link>
                    </div>
                </div>

                <div class="section-card p-5 sm:p-6">
                    <h3 class="text-slate-800 font-semibold text-sm mb-4">System Info</h3>
                    <dl class="space-y-3">
                        <div v-for="info in systemInfo" :key="info.label" class="flex items-center justify-between border-b border-slate-200/70 pb-2.5 last:border-b-0 last:pb-0">
                            <dt class="text-slate-500 text-sm">{{ info.label }}</dt>
                            <dd class="text-slate-700 text-sm font-semibold">{{ info.value }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </section>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'
import StatCard from '@/components/ui/StatCard.vue'

const auth = useAuthStore()
const loading = ref(true)
const summary = ref({
    counts: {},
    recent_jobs: [],
    recent_notifications: [],
    data_sources_by_type: [],
    report_jobs_by_status: [],
})

const firstName = computed(() => {
    const name = auth.user?.profile?.full_name ?? auth.user?.email ?? 'there'
    return name.split(' ')[0]
})

const c = computed(() => summary.value.counts ?? {})

const primaryStats = computed(() => [
    { label: 'Users', value: c.value.users ?? 0, icon: '👥', color: 'blue' },
    { label: 'Roles', value: c.value.roles ?? 0, icon: '🛡️', color: 'teal' },
    { label: 'Data Sources', value: c.value.data_sources ?? 0, icon: '🗄️', color: 'green' },
    { label: 'API Definitions', value: c.value.api_definitions ?? 0, icon: '⚡', color: 'amber' },
])

const secondaryStats = computed(() => [
    { label: 'Manipulations', value: c.value.data_manipulations ?? 0, icon: '🔧', color: 'teal' },
    { label: 'Analyses', value: c.value.data_analyses ?? 0, icon: '📊', color: 'blue' },
    { label: 'Table Views', value: c.value.table_views ?? 0, icon: '📋', color: 'green' },
    { label: 'Report Templates', value: c.value.report_templates ?? 0, icon: '📄', color: 'amber' },
])

const quickActions = [
    { to: '/users', label: 'Manage Users', emoji: '👥', description: 'Invite and assign workspace access' },
    { to: '/roles', label: 'Configure Roles', emoji: '🛡️', description: 'Tune permissions and scopes' },
    { to: '/data-sources', label: 'Connect Data Source', emoji: '🗄️', description: 'Bring database or API online' },
    { to: '/api-definitions', label: 'Define API Endpoint', emoji: '⚡', description: 'Map requests, params, and schemas' },
    { to: '/flows', label: 'Build Flow', emoji: '🔀', description: 'Orchestrate multi-step data pipelines' },
    { to: '/reports', label: 'Create Report', emoji: '📄', description: 'Design PDF report templates' },
]

const systemInfo = computed(() => [
    { label: 'Tenant', value: auth.user?.tenant?.name ?? '—' },
    { label: 'Role', value: auth.user?.role?.name ?? '—' },
    { label: 'Flow Runs (30d)', value: c.value.flow_runs_30d ?? 0 },
    { label: 'Flow Templates', value: c.value.flow_templates ?? 0 },
    { label: 'API Version', value: 'v1' },
    { label: 'Backend', value: 'CodeIgniter 4 / JWT' },
])

function dsBarWidth(count) {
    const max = Math.max(...(summary.value.data_sources_by_type ?? []).map(d => d.count), 1)
    return Math.round((count / max) * 100)
}

function rjBarWidth(count) {
    const max = Math.max(...(summary.value.report_jobs_by_status ?? []).map(d => d.count), 1)
    return Math.round((count / max) * 100)
}

function statusColor(status) {
    const map = { completed: 'text-green-600', pending: 'text-amber-600', failed: 'text-red-600', running: 'text-blue-600' }
    return map[status] ?? 'text-slate-600'
}

function statusGradient(status) {
    const map = {
        completed: 'linear-gradient(90deg, #15803d, #22c55e)',
        pending: 'linear-gradient(90deg, #c2410c, #f59e0b)',
        failed: 'linear-gradient(90deg, #b91c1c, #ef4444)',
        running: 'linear-gradient(90deg, #0369a1, #38bdf8)',
    }
    return map[status] ?? 'linear-gradient(90deg, #64748b, #94a3b8)'
}

function jobStatusBadge(status) {
    const map = {
        completed: 'bg-green-50 text-green-700',
        pending: 'bg-amber-50 text-amber-700',
        failed: 'bg-red-50 text-red-700',
        running: 'bg-blue-50 text-blue-700',
    }
    return map[status] ?? 'bg-slate-50 text-slate-700'
}

function jobStatusIcon(status) {
    const map = { completed: '✅', pending: '⏳', failed: '❌', running: '🔄' }
    return map[status] ?? '📋'
}

function formatDate(dateStr) {
    if (!dateStr) return '—'
    const d = new Date(dateStr)
    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' })
}

onMounted(async () => {
    try {
        const { data } = await api.get('/dashboard/summary')
        summary.value = data
    } catch (err) {
        console.error('Dashboard summary failed:', err)
    } finally {
        loading.value = false
    }
})
</script>

<style scoped>
.hero-card {
    background:
        radial-gradient(320px 190px at 80% 10%, rgba(249, 115, 22, 0.17), transparent 62%),
        radial-gradient(340px 200px at 5% 95%, rgba(15, 118, 110, 0.14), transparent 66%),
        linear-gradient(165deg, rgba(255, 255, 255, 0.94), rgba(245, 251, 255, 0.84));
}

.hero-pill {
    border: 1px solid rgba(189, 208, 222, 0.92);
    background: rgba(255, 255, 255, 0.82);
}

.action-tile {
    border-color: var(--line-soft);
    background: rgba(255, 255, 255, 0.78);
    transition: border-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
}

.action-tile:hover {
    transform: translateY(-2px);
    border-color: rgba(15, 118, 110, 0.4);
    box-shadow: var(--card-shadow-soft);
}

.action-icon {
    background: linear-gradient(140deg, rgba(15, 118, 110, 0.17), rgba(249, 115, 22, 0.17));
}
</style>

