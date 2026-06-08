<template>
    <!-- Editor View -->
    <ManipulationEditor v-if="showEditor" :manipulation="editingManipulation" :api-definitions="apiDefs" @save="onEditorSave" @cancel="showEditor = false" />

    <!-- List View -->
    <div v-else class="space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold text-gray-800">Data Manipulations</h1>
                <p class="text-gray-500 text-sm mt-0.5">Transform API data with interactive filters and rules</p>
            </div>
            <button @click="openCreate" class="btn-primary">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                New Manipulation
            </button>
        </div>

        <div v-if="loading" class="text-center text-gray-400 py-12">Loading...</div>

        <div v-else class="bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-gray-500 text-xs uppercase tracking-wide border-b border-gray-200 bg-gray-50">
                        <th class="px-5 py-3 text-left font-semibold">Name</th>
                        <th class="px-5 py-3 text-left font-semibold">API Source</th>
                        <th class="px-5 py-3 text-left font-semibold">Rules</th>
                        <th class="px-5 py-3 text-left font-semibold">Status</th>
                        <th class="px-5 py-3 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-if="!items.length">
                        <td colspan="5" class="px-5 py-8 text-center text-gray-400">No data manipulations found</td>
                    </tr>
                    <tr v-for="item in items" :key="item.id" class="hover:bg-gray-50 transition-colors">
                        <td class="px-5 py-3.5">
                            <p class="text-gray-800 font-medium">{{ item.name }}</p>
                            <p v-if="item.description" class="text-gray-400 text-xs mt-0.5">{{ item.description }}</p>
                        </td>
                        <td class="px-5 py-3.5 text-gray-500 text-xs">{{ item.api_definition?.name ?? '—' }}</td>
                        <td class="px-5 py-3.5">
                            <span class="badge bg-gray-100 text-gray-600 text-xs">{{ (item.transformation_rules ?? []).length }} rules</span>
                        </td>
                        <td class="px-5 py-3.5">
                            <span :class="item.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'" class="badge text-xs">
                                {{ item.is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <button @click="previewItem(item)" :disabled="previewingId === item.id" class="btn-icon text-cyan-600 hover:bg-cyan-50 disabled:opacity-50" title="Preview">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                                </button>
                                <button @click="openEdit(item)" class="btn-icon" title="Edit">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" /></svg>
                                </button>
                                <button @click="confirmDelete(item)" class="btn-icon text-red-400 hover:bg-red-50" title="Delete">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Preview Modal -->
        <Modal v-if="previewData" title="Preview — Transformed Data" modalClass="max-w-6xl" @close="previewData = null">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3 text-sm">
                        <span :class="previewData.ok ? 'text-green-600' : 'text-red-600'" class="font-medium">
                            {{ previewData.ok ? '✓ OK' : '✗ Error' }}
                        </span>
                        <span class="text-gray-500">{{ previewData.total }} rows · {{ previewData.columns?.length }} columns</span>
                    </div>
                    <div class="flex gap-2">
                        <button @click="previewViewMode = 'table'" :class="previewViewMode === 'table' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600'" class="px-3 py-1 rounded text-xs font-medium transition">Table</button>
                        <button @click="previewViewMode = 'expanded'" :class="previewViewMode === 'expanded' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600'" class="px-3 py-1 rounded text-xs font-medium transition">Expanded</button>
                    </div>
                </div>

                <div v-if="previewData.error" class="bg-red-50 border border-red-200 rounded px-4 py-3 text-sm text-red-600">{{ previewData.error }}</div>

                <!-- Table View -->
                <div v-if="previewViewMode === 'table' && previewData.rows?.length" class="overflow-x-auto rounded border border-gray-200">
                    <table class="w-full text-xs">
                        <thead class="bg-gray-50 text-gray-500 uppercase tracking-wide">
                            <tr>
                                <th v-for="col in previewData.columns" :key="col" class="px-3 py-2 text-left font-semibold">{{ col }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="(row, i) in previewData.rows.slice(0, 20)" :key="i" class="hover:bg-gray-50">
                                <td v-for="col in previewData.columns" :key="col" class="px-3 py-2 text-gray-700 max-w-48 truncate">{{ row[col] }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Expanded View -->
                <div v-if="previewViewMode === 'expanded' && previewData.rows?.length" class="space-y-2 max-h-96 overflow-y-auto">
                    <div v-for="(row, i) in previewData.rows.slice(0, 10)" :key="i" class="border border-gray-200 rounded p-3 bg-gray-50 hover:bg-gray-100 transition">
                        <div class="text-xs font-semibold text-gray-500 mb-2 pb-2 border-b border-gray-200">Row {{ i + 1 }}</div>
                        <ExpandedJson :data="row" />
                    </div>
                </div>

                <p v-if="previewData.total > (previewViewMode === 'expanded' ? 10 : 20)" class="text-gray-400 text-xs text-right">Showing {{ previewViewMode === 'expanded' ? 10 : 20 }} of {{ previewData.total }} rows</p>
            </div>
        </Modal>

        <ConfirmDialog v-if="showDeleteConfirm" title="Delete Manipulation" :message="`Delete '${deletingItem?.name}'?`" @confirm="deleteItem" @cancel="showDeleteConfirm = false" />
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import Modal from '@/components/ui/Modal.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'
import ExpandedJson from '@/components/ui/ExpandedJson.vue'
import ManipulationEditor from './ManipulationEditor.vue'

const items = ref([])
const apiDefs = ref([])
const loading = ref(true)

// Editor state
const showEditor = ref(false)
const editingManipulation = ref(null)

// Preview state
const previewingId = ref(null)
const previewData = ref(null)
const previewViewMode = ref('table')

// Delete state
const showDeleteConfirm = ref(false)
const deletingItem = ref(null)

async function fetchItems() {
    loading.value = true
    const { data } = await api.get('/data-manipulations')
    items.value = data.data
    loading.value = false
}

async function fetchApiDefs() {
    const { data } = await api.get('/api-definitions?per_page=100')
    apiDefs.value = data.data
}

function openCreate() {
    editingManipulation.value = null
    showEditor.value = true
}

function openEdit(item) {
    editingManipulation.value = item
    showEditor.value = true
}

async function onEditorSave() {
    showEditor.value = false
    fetchItems()
}

async function previewItem(item) {
    previewingId.value = item.id
    try {
        const { data } = await api.post(`/data-manipulations/${item.id}/preview`, {})
        previewData.value = data
    } catch (err) {
        previewData.value = { ok: false, error: err.response?.data?.message ?? 'Request failed', rows: [], columns: [], total: 0 }
    } finally {
        previewingId.value = null
    }
}

function confirmDelete(item) {
    deletingItem.value = item
    showDeleteConfirm.value = true
}

async function deleteItem() {
    await api.delete(`/data-manipulations/${deletingItem.value.id}`)
    showDeleteConfirm.value = false
    fetchItems()
}

onMounted(() => {
    fetchItems()
    fetchApiDefs()
})
</script>
