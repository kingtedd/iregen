<template>
    <div class="space-y-6">
        <!-- Header -->
        <section class="section-card p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Scheduled Jobs</h1>
                    <p class="mt-1 text-sm text-slate-500">Manage automated tasks and cron schedules</p>
                </div>
                <button
                    @click="showCreateModal = true"
                    class="btn-primary flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700 transition"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Create Job
                </button>
            </div>
        </section>

        <!-- Jobs List -->
        <section class="section-card p-6">
            <div v-if="loading" class="flex items-center justify-center h-48">
                <div class="animate-pulse text-slate-400">Loading...</div>
            </div>
            <div v-else-if="jobs.length === 0" class="flex flex-col items-center justify-center h-48 text-slate-400">
                <svg class="w-12 h-12 mb-2" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <p class="text-sm">No scheduled jobs yet</p>
            </div>
            <div v-else class="space-y-3">
                <div
                    v-for="job in jobs"
                    :key="job.id"
                    class="flex items-center gap-4 rounded-lg border border-slate-200 p-4 hover:bg-slate-50 transition"
                >
                    <div class="w-10 h-10 rounded-lg flex items-center justify-center" :class="jobTypeColor(job.type)">
                        <span class="text-xl">{{ jobTypeIcon(job.type) }}</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2">
                            <p class="text-sm font-semibold text-slate-800">{{ job.name }}</p>
                            <span
                                class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold"
                                :class="job.is_active ? 'bg-green-50 text-green-700' : 'bg-slate-100 text-slate-600'"
                            >
                                {{ job.is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">
                            {{ job.type }} • {{ job.cron_expression }}
                        </p>
                        <p class="text-xs text-slate-500 mt-1">
                            Last run: {{ formatDate(job.last_run_at) }}
                            <span v-if="job.last_status" :class="statusColor(job.last_status)" class="font-semibold ml-1">
                                ({{ job.last_status }})
                            </span>
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            @click="toggleJob(job)"
                            class="p-2 rounded-lg hover:bg-slate-100 transition"
                            :title="job.is_active ? 'Disable' : 'Enable'"
                        >
                            <svg class="w-4 h-4" :class="job.is_active ? 'text-green-600' : 'text-slate-400'" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5.636 5.636a9 9 0 1 0 12.728 0M12 3v9" />
                            </svg>
                        </button>
                        <button
                            @click="runJob(job)"
                            :disabled="running === job.id"
                            class="p-2 rounded-lg hover:bg-slate-100 transition disabled:opacity-50"
                            title="Run Now"
                        >
                            <svg class="w-4 h-4 text-teal-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.347a1.125 1.125 0 0 1 0 1.972l-11.54 6.347a1.125 1.125 0 0 1-1.667-.986V5.653Z" />
                            </svg>
                        </button>
                        <button
                            @click="deleteJob(job)"
                            class="p-2 rounded-lg hover:bg-red-50 transition"
                            title="Delete"
                        >
                            <svg class="w-4 h-4 text-red-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- Create Modal -->
        <div v-if="showCreateModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50" @click.self="showCreateModal = false">
            <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4 p-6">
                <h3 class="text-lg font-semibold text-slate-800 mb-4">Create Scheduled Job</h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Name</label>
                        <input
                            v-model="createForm.name"
                            type="text"
                            placeholder="Daily Report Generation"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-500 focus:ring-1 focus:ring-teal-500"
                        />
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Type</label>
                        <select
                            v-model="createForm.type"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-500 focus:ring-1 focus:ring-teal-500"
                        >
                            <option value="report_generation">Report Generation</option>
                            <option value="notification">Notification</option>
                            <option value="data_sync">Data Sync</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Cron Expression</label>
                        <input
                            v-model="createForm.cron_expression"
                            type="text"
                            placeholder="0 0 * * *"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono focus:border-teal-500 focus:ring-1 focus:ring-teal-500"
                        />
                        <p class="text-xs text-slate-500 mt-1">Example: 0 0 * * * (daily at midnight)</p>
                    </div>
                </div>
                <div class="flex gap-3 mt-6">
                    <button
                        @click="showCreateModal = false"
                        class="flex-1 rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition"
                    >
                        Cancel
                    </button>
                    <button
                        @click="createJob"
                        :disabled="creating"
                        class="flex-1 rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700 transition disabled:opacity-50"
                    >
                        {{ creating ? 'Creating...' : 'Create' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '@/services/api'

const loading = ref(true)
const jobs = ref([])
const showCreateModal = ref(false)
const creating = ref(false)
const running = ref(null)
const createForm = ref({
    name: '',
    type: 'report_generation',
    cron_expression: '',
})

function jobTypeIcon(type) {
    const map = { report_generation: '📄', notification: '🔔', data_sync: '🔄' }
    return map[type] ?? '⚙️'
}

function jobTypeColor(type) {
    const map = {
        report_generation: 'bg-blue-50 text-blue-600',
        notification: 'bg-amber-50 text-amber-600',
        data_sync: 'bg-green-50 text-green-600',
    }
    return map[type] ?? 'bg-slate-50 text-slate-600'
}

function statusColor(status) {
    const map = { success: 'text-green-600', failed: 'text-red-600', running: 'text-blue-600' }
    return map[status] ?? 'text-slate-600'
}

function formatDate(dateStr) {
    if (!dateStr) return 'Never'
    const d = new Date(dateStr)
    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' })
}

async function loadJobs() {
    try {
        const { data } = await api.get('/scheduled-jobs?per_page=50')
        jobs.value = data.data ?? []
    } catch (err) {
        console.error('Failed to load jobs:', err)
    }
}

async function createJob() {
    if (!createForm.value.name || !createForm.value.cron_expression) {
        alert('Please fill in all required fields')
        return
    }

    creating.value = true
    try {
        await api.post('/scheduled-jobs', createForm.value)
        showCreateModal.value = false
        createForm.value = { name: '', type: 'report_generation', cron_expression: '' }
        await loadJobs()
    } catch (err) {
        console.error('Failed to create job:', err)
        alert('Failed to create job: ' + (err.response?.data?.message ?? err.message))
    } finally {
        creating.value = false
    }
}

async function toggleJob(job) {
    try {
        await api.patch(`/scheduled-jobs/${job.id}/toggle`)
        await loadJobs()
    } catch (err) {
        console.error('Failed to toggle job:', err)
    }
}

async function runJob(job) {
    if (!confirm(`Run "${job.name}" now?`)) return

    running.value = job.id
    try {
        await api.post(`/scheduled-jobs/${job.id}/run`)
        await loadJobs()
        alert('Job executed successfully!')
    } catch (err) {
        console.error('Failed to run job:', err)
        alert('Failed to run job: ' + (err.response?.data?.message ?? err.message))
    } finally {
        running.value = null
    }
}

async function deleteJob(job) {
    if (!confirm(`Delete "${job.name}"?`)) return

    try {
        await api.delete(`/scheduled-jobs/${job.id}`)
        await loadJobs()
    } catch (err) {
        console.error('Failed to delete job:', err)
    }
}

onMounted(async () => {
    try {
        await loadJobs()
    } finally {
        loading.value = false
    }
})
</script>
