<template>
    <div class="space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold text-gray-800">Report Jobs</h1>
                <p class="text-gray-500 text-sm mt-0.5">Track generated PDF reports and download completed files</p>
            </div>
            <button @click="loadPage(1)" class="btn-secondary">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                </svg>
                Refresh
            </button>
        </div>

        <div v-if="loading" class="text-center text-gray-400 py-12">Loading…</div>

        <div v-else class="bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-gray-500 text-xs uppercase tracking-wide border-b border-gray-200 bg-gray-50">
                        <th class="px-5 py-3 text-left font-semibold">Name</th>
                        <th class="px-5 py-3 text-left font-semibold">Template</th>
                        <th class="px-5 py-3 text-left font-semibold">Status</th>
                        <th class="px-5 py-3 text-left font-semibold">Created</th>
                        <th class="px-5 py-3 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-if="!items.length">
                        <td colspan="5" class="px-5 py-8 text-center text-gray-400">No report jobs found</td>
                    </tr>
                    <tr v-for="item in items" :key="item.id" class="hover:bg-gray-50 transition-colors">
                        <td class="px-5 py-3.5">
                            <p class="text-gray-800 font-medium">{{ item.name }}</p>
                            <p v-if="item.error_message" class="text-red-500 text-xs mt-0.5 truncate max-w-xs">{{ item.error_message }}</p>
                        </td>
                        <td class="px-5 py-3.5 text-gray-500 text-xs">{{ item.report_template?.name ?? '—' }}</td>
                        <td class="px-5 py-3.5">
                            <span :class="{
                                'bg-yellow-100 text-yellow-700': item.status === 'pending',
                                'bg-blue-100 text-blue-700': item.status === 'processing',
                                'bg-green-100 text-green-700': item.status === 'completed',
                                'bg-red-100 text-red-700': item.status === 'failed',
                            }" class="badge text-xs capitalize">{{ item.status }}</span>
                        </td>
                        <td class="px-5 py-3.5 text-gray-400 text-xs">{{ formatDate(item.created_at) }}</td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <a v-if="item.status === 'completed'" :href="downloadUrl(item)" target="_blank"
                                   class="btn-icon text-emerald-600 hover:bg-emerald-50" title="Download PDF">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
                                </a>
                                <button @click="deleteItem(item)" class="btn-icon text-red-400 hover:bg-red-50" title="Delete">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div v-if="pagination.last_page > 1" class="flex justify-center gap-2">
            <button v-for="p in pagination.last_page" :key="p" @click="loadPage(p)"
                    :class="p === pagination.current_page ? 'bg-blue-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200'"
                    class="px-3 py-1.5 rounded text-xs font-medium">{{ p }}</button>
        </div>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import api from '@/services/api'

const items      = ref([])
const loading    = ref(false)
const pagination = reactive({ current_page: 1, last_page: 1 })

async function loadPage(page = 1) {
    loading.value = true
    try {
        const res = await api.get('/report-jobs', { params: { page } })
        items.value = res.data.data
        pagination.current_page = res.data.current_page
        pagination.last_page    = res.data.last_page
    } finally {
        loading.value = false
    }
}

function downloadUrl(item) {
    const base = import.meta.env.VITE_API_URL ?? '/api/v1'
    return `${base}/report-jobs/${item.id}/download`
}

async function deleteItem(item) {
    if (!confirm(`Delete job "${item.name}"?`)) return
    await api.delete(`/report-jobs/${item.id}`)
    await loadPage(pagination.current_page)
}

function formatDate(dt) {
    if (!dt) return '—'
    return new Date(dt).toLocaleString()
}

onMounted(() => loadPage())
</script>
