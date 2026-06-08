<template>
    <div class="space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold text-gray-800">Notifications</h1>
                <p class="text-gray-500 text-sm mt-0.5">Manage and view your system notifications</p>
            </div>
            <div v-if="unreadCount > 0" class="flex gap-2">
                <button @click="markAllAsRead" class="btn-secondary text-sm">
                    Mark all as read
                </button>
                <span class="px-3 py-1.5 rounded bg-amber-100 text-amber-700 text-sm font-semibold">
                    {{ unreadCount }} unread
                </span>
            </div>
        </div>

        <div v-if="loading" class="text-center text-gray-400 py-12">Loading…</div>

        <div v-else class="space-y-3">
            <div v-if="!items.length" class="text-center text-gray-400 py-12 bg-white border border-gray-200 rounded-lg shadow-sm">
                No notifications yet
            </div>

            <div v-for="item in items" :key="item.id"
                 :class="[
                     'bg-white border rounded-lg shadow-sm p-4 transition-all cursor-pointer',
                     !item.read_at ? 'border-blue-300 bg-blue-50' : 'border-gray-200 hover:border-gray-300'
                 ]"
                 @click="markAsRead(item)">
                <div class="flex items-start gap-3">
                    <!-- Badge / Status -->
                    <div :class="{
                        'bg-blue-500': !item.read_at,
                        'bg-gray-300': item.read_at,
                    }" class="w-2 h-2 rounded-full mt-1.5 flex-shrink-0"/>

                    <!-- Content -->
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="font-semibold text-gray-800">{{ item.title }}</h3>
                            <span v-if="item.type !== 'in_app'" class="badge bg-gray-100 text-gray-500 text-xs">{{ item.type }}</span>
                        </div>
                        <p class="text-gray-500 text-sm mt-1">{{ item.message }}</p>
                        <div v-if="item.data && item.data.report_id" class="flex gap-2 mt-2">
                            <a :href="`/reports?job=${item.data.report_id}`" class="text-blue-600 hover:text-blue-700 text-xs font-medium">
                                View Report →
                            </a>
                        </div>
                        <p class="text-gray-400 text-xs mt-2">{{ formatDate(item.created_at) }}</p>
                    </div>

                    <!-- Delete button -->
                    <button @click.stop="deleteItem(item)" class="btn-icon text-red-400 hover:bg-red-50 flex-shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                        </svg>
                    </button>
                </div>
            </div>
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
import { ref, reactive, onMounted, onUnmounted } from 'vue'
import api from '@/services/api'

const items      = ref([])
const loading    = ref(false)
const unreadCount = ref(0)
const pagination = reactive({ current_page: 1, last_page: 1 })
let refreshInterval = null

async function loadPage(page = 1) {
    loading.value = true
    try {
        const [listRes, countRes] = await Promise.all([
            api.get('/notifications', { params: { page } }),
            api.get('/notifications/unread-count'),
        ])
        items.value = listRes.data.data
        pagination.current_page = listRes.data.current_page
        pagination.last_page    = listRes.data.last_page
        unreadCount.value       = countRes.data.unread_count
    } finally {
        loading.value = false
    }
}

async function markAsRead(item) {
    if (item.read_at) return
    try {
        await api.post(`/notifications/${item.id}/mark-as-read`)
        await loadPage(pagination.current_page)
    } catch (err) {
        console.error('Mark as read failed:', err)
    }
}

async function markAllAsRead() {
    try {
        await api.post('/notifications/mark-all-as-read')
        await loadPage(pagination.current_page)
    } catch (err) {
        console.error('Mark all as read failed:', err)
    }
}

async function deleteItem(item) {
    if (!confirm(`Delete notification?`)) return
    try {
        await api.delete(`/notifications/${item.id}`)
        await loadPage(pagination.current_page)
    } catch (err) {
        console.error('Delete failed:', err)
    }
}

function formatDate(dt) {
    if (!dt) return '—'
    const date = new Date(dt)
    const now = new Date()
    const diff = now - date
    const minutes = Math.floor(diff / 60000)
    const hours = Math.floor(diff / 3600000)
    const days = Math.floor(diff / 86400000)

    if (minutes < 60) return `${minutes}m ago`
    if (hours < 24) return `${hours}h ago`
    if (days < 7) return `${days}d ago`
    return date.toLocaleString()
}

onMounted(() => {
    loadPage()
    // Refresh every 30 seconds to catch new notifications
    refreshInterval = setInterval(() => loadPage(pagination.current_page), 30000)
})

onUnmounted(() => {
    if (refreshInterval) clearInterval(refreshInterval)
})
</script>
