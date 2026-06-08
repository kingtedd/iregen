<template>
    <div class="space-y-6">
        <!-- Header -->
        <section class="section-card p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">OpenSheet Sync</h1>
                    <p class="mt-1 text-sm text-slate-500">Manage Google Sheets synchronization and data mapping</p>
                </div>
                <button
                    @click="showSyncModal = true"
                    class="btn-primary flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700 transition"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                    Run Sync
                </button>
            </div>
        </section>

        <!-- Registry Table -->
        <section class="section-card p-6">
            <h3 class="text-lg font-semibold text-slate-800 mb-4">Sheet Registry</h3>
            <div v-if="loading" class="flex items-center justify-center h-48">
                <div class="animate-pulse text-slate-400">Loading...</div>
            </div>
            <div v-else-if="registry.length === 0" class="flex flex-col items-center justify-center h-48 text-slate-400">
                <svg class="w-12 h-12 mb-2" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                </svg>
                <p class="text-sm">No sheets registered yet</p>
            </div>
            <div v-else class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Sheet Name</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Table Name</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Last Synced</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Row Count</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Status</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <tr v-for="sheet in registry" :key="sheet.sheet_name" class="hover:bg-slate-50 transition">
                            <td class="px-4 py-3 font-medium text-slate-800">{{ sheet.sheet_name }}</td>
                            <td class="px-4 py-3 text-slate-600 font-mono text-xs">{{ sheet.table_name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ formatDate(sheet.last_synced_at) }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ sheet.last_row_count }}</td>
                            <td class="px-4 py-3">
                                <span
                                    class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold"
                                    :class="sheet.last_error ? 'bg-red-50 text-red-700' : 'bg-green-50 text-green-700'"
                                >
                                    {{ sheet.last_error ? 'Error' : 'OK' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <button
                                    @click="viewSheetDetails(sheet.sheet_name)"
                                    class="text-teal-600 hover:text-teal-700 text-xs font-semibold"
                                >
                                    View Details
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Sync Runs History -->
        <section class="section-card p-6">
            <h3 class="text-lg font-semibold text-slate-800 mb-4">Sync History</h3>
            <div v-if="syncRuns.length === 0" class="flex flex-col items-center justify-center h-48 text-slate-400">
                <p class="text-sm">No sync runs yet</p>
            </div>
            <div v-else class="space-y-3">
                <div
                    v-for="run in syncRuns"
                    :key="run.id"
                    class="flex items-center gap-4 rounded-lg border border-slate-200 p-4 hover:bg-slate-50 transition cursor-pointer"
                    @click="viewSyncRun(run.id)"
                >
                    <div class="w-10 h-10 rounded-lg flex items-center justify-center" :class="run.failure_count > 0 ? 'bg-amber-50 text-amber-600' : 'bg-green-50 text-green-600'">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-slate-800">Sync Run #{{ run.id }}</p>
                        <p class="text-xs text-slate-500">{{ formatDate(run.started_at) }}</p>
                    </div>
                    <div class="flex items-center gap-4 text-sm">
                        <span class="text-green-600 font-semibold">{{ run.success_count }} ✓</span>
                        <span class="text-red-600 font-semibold">{{ run.failure_count }} ✗</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Sync Modal -->
        <div v-if="showSyncModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50" @click.self="showSyncModal = false">
            <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4 p-6">
                <h3 class="text-lg font-semibold text-slate-800 mb-4">Run OpenSheet Sync</h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Base URL</label>
                        <input
                            v-model="syncForm.base_url"
                            type="url"
                            placeholder="https://opensheet.example.com"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-500 focus:ring-1 focus:ring-teal-500"
                        />
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Sheet Names (comma-separated)</label>
                        <input
                            v-model="syncForm.sheets_input"
                            type="text"
                            placeholder="Sheet1, Sheet2, Sheet3"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-500 focus:ring-1 focus:ring-teal-500"
                        />
                    </div>
                </div>
                <div class="flex gap-3 mt-6">
                    <button
                        @click="showSyncModal = false"
                        class="flex-1 rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition"
                    >
                        Cancel
                    </button>
                    <button
                        @click="runSync"
                        :disabled="syncing"
                        class="flex-1 rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700 transition disabled:opacity-50"
                    >
                        {{ syncing ? 'Syncing...' : 'Start Sync' }}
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
const registry = ref([])
const syncRuns = ref([])
const showSyncModal = ref(false)
const syncing = ref(false)
const syncForm = ref({
    base_url: '',
    sheets_input: '',
})

function formatDate(dateStr) {
    if (!dateStr) return '—'
    const d = new Date(dateStr)
    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' })
}

async function loadRegistry() {
    try {
        const { data } = await api.get('/opensheet/registry')
        registry.value = data.data ?? []
    } catch (err) {
        console.error('Failed to load registry:', err)
    }
}

async function loadSyncRuns() {
    try {
        const { data } = await api.get('/opensheet/sync-runs?per_page=10')
        syncRuns.value = data.data ?? []
    } catch (err) {
        console.error('Failed to load sync runs:', err)
    }
}

async function runSync() {
    if (!syncForm.value.base_url || !syncForm.value.sheets_input) {
        alert('Please provide base URL and sheet names')
        return
    }

    syncing.value = true
    try {
        const sheets = syncForm.value.sheets_input.split(',').map(s => s.trim()).filter(s => s)
        await api.post('/opensheet/sync', {
            base_url: syncForm.value.base_url,
            sheets: sheets,
        })
        showSyncModal.value = false
        syncForm.value = { base_url: '', sheets_input: '' }
        await Promise.all([loadRegistry(), loadSyncRuns()])
        alert('Sync completed successfully!')
    } catch (err) {
        console.error('Sync failed:', err)
        alert('Sync failed: ' + (err.response?.data?.message ?? err.message))
    } finally {
        syncing.value = false
    }
}

function viewSheetDetails(sheetName) {
    // TODO: Implement details modal or navigation
    alert(`View details for: ${sheetName}`)
}

function viewSyncRun(runId) {
    // TODO: Implement sync run details
    alert(`View sync run: #${runId}`)
}

onMounted(async () => {
    try {
        await Promise.all([loadRegistry(), loadSyncRuns()])
    } finally {
        loading.value = false
    }
})
</script>
