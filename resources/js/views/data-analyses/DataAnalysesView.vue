<template>
    <div class="space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold text-gray-800">Data Analyses</h1>
                <p class="text-gray-500 text-sm mt-0.5">Filter, aggregate and group data from any source</p>
            </div>
            <button @click="openCreate" class="btn-primary">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                New Analysis
            </button>
        </div>

        <div v-if="loading" class="text-center text-gray-400 py-12">Loading...</div>

        <div v-else class="bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-gray-500 text-xs uppercase tracking-wide border-b border-gray-200 bg-gray-50">
                        <th class="px-5 py-3 text-left font-semibold">Name</th>
                        <th class="px-5 py-3 text-left font-semibold">Source Type</th>
                        <th class="px-5 py-3 text-left font-semibold">Aggregations</th>
                        <th class="px-5 py-3 text-left font-semibold">Status</th>
                        <th class="px-5 py-3 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-if="!items.length">
                        <td colspan="5" class="px-5 py-8 text-center text-gray-400">No data analyses found</td>
                    </tr>
                    <tr v-for="item in items" :key="item.id" class="hover:bg-gray-50 transition-colors">
                        <td class="px-5 py-3.5">
                            <p class="text-gray-800 font-medium">{{ item.name }}</p>
                            <p v-if="item.description" class="text-gray-400 text-xs mt-0.5">{{ item.description }}</p>
                        </td>
                        <td class="px-5 py-3.5">
                            <span :class="sourceTypeColor(item.source_type)" class="badge text-xs capitalize">{{ item.source_type }}</span>
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="badge bg-gray-100 text-gray-600 text-xs">{{ (item.aggregations ?? []).length }} agg</span>
                        </td>
                        <td class="px-5 py-3.5">
                            <span :class="item.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'" class="badge text-xs">
                                {{ item.is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <button @click="runItem(item)" :disabled="runningId === item.id" class="btn-icon text-green-600 hover:bg-green-50 disabled:opacity-50" title="Run">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.347a1.125 1.125 0 0 1 0 1.972l-11.54 6.347a1.125 1.125 0 0 1-1.667-.986V5.653Z" /></svg>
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

        <!-- Run Result Modal -->
        <Modal v-if="runResult" title="Analysis Results" @close="runResult = null">
            <div class="space-y-3">
                <div class="flex items-center gap-3 text-sm">
                    <span :class="runResult.ok ? 'text-green-600' : 'text-red-600'" class="font-medium">
                        {{ runResult.ok ? '✓ OK' : '✗ Error' }}
                    </span>
                    <span class="text-gray-500">{{ runResult.total }} rows · {{ runResult.columns?.length }} columns</span>
                </div>
                <div v-if="runResult.error" class="bg-red-50 border border-red-200 rounded px-4 py-3 text-sm text-red-600">{{ runResult.error }}</div>
                <div v-if="runResult.rows?.length" class="overflow-x-auto rounded border border-gray-200">
                    <table class="w-full text-xs">
                        <thead class="bg-gray-50 text-gray-500 uppercase tracking-wide">
                            <tr>
                                <th v-for="col in runResult.columns" :key="col" class="px-3 py-2 text-left font-semibold">{{ col }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="(row, i) in runResult.rows.slice(0, 50)" :key="i" class="hover:bg-gray-50">
                                <td v-for="col in runResult.columns" :key="col" class="px-3 py-2 text-gray-700 max-w-48 truncate">{{ row[col] }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-if="runResult.total > 50" class="text-gray-400 text-xs text-right">Showing 50 of {{ runResult.total }} rows</p>
            </div>
        </Modal>

        <!-- Create/Edit Modal -->
        <Modal v-if="showModal" :title="editing ? 'Edit Analysis' : 'New Analysis'" @close="showModal = false">
            <form @submit.prevent="save" class="space-y-4">
                <FormField label="Name">
                    <input v-model="form.name" type="text" class="input-field" placeholder="Count by user" required />
                </FormField>
                <FormField label="Description">
                    <input v-model="form.description" type="text" class="input-field" placeholder="Optional description" />
                </FormField>
                <div class="grid grid-cols-2 gap-3">
                    <FormField label="Source Type">
                        <select v-model="form.source_type" class="input-field" required>
                            <option value="api">API</option>
                            <option value="manipulation">Manipulation</option>
                            <option value="analysis">Analysis</option>
                            <option value="database">Database</option>
                        </select>
                    </FormField>
                    <FormField label="Source ID (UUID)">
                        <input v-model="form.source_id" type="text" class="input-field font-mono text-xs" placeholder="UUID of source" required />
                    </FormField>
                </div>
                <FormField label="Aggregations (JSON)">
                    <textarea v-model="aggregationsJson" rows="4" class="input-field font-mono text-xs" placeholder='[{"function":"count","field":"id","alias":"total"}]'></textarea>
                <p class="text-gray-400 text-xs mt-1">Functions: count, sum, avg, min, max, first, last, collect</p>
                </FormField>
                <FormField label="Group By (JSON)">
                    <input v-model="groupByJson" type="text" class="input-field font-mono text-xs" placeholder='["userId"]' />
                </FormField>
                <FormField label="Order By (JSON)">
                    <input v-model="orderByJson" type="text" class="input-field font-mono text-xs" placeholder='[{"field":"total","dir":"desc"}]' />
                </FormField>
                <FormField label="Status">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input v-model="form.is_active" type="checkbox" class="w-4 h-4 rounded accent-blue-600" />
                        <span class="text-gray-600 text-sm">Active</span>
                    </label>
                </FormField>
                <div v-if="formError" class="bg-red-50 border border-red-200 rounded px-4 py-3 text-sm text-red-600">{{ formError }}</div>
                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" @click="showModal = false" class="btn-secondary">Cancel</button>
                    <button type="submit" :disabled="saving" class="btn-primary">{{ saving ? 'Saving...' : editing ? 'Update' : 'Create' }}</button>
                </div>
            </form>
        </Modal>

        <ConfirmDialog v-if="showDeleteConfirm" title="Delete Analysis" :message="`Delete '${deletingItem?.name}'?`" @confirm="deleteItem" @cancel="showDeleteConfirm = false" />
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import Modal from '@/components/ui/Modal.vue'
import FormField from '@/components/ui/FormField.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'

const items = ref([])
const loading = ref(true)
const showModal = ref(false)
const editing = ref(null)
const saving = ref(false)
const formError = ref(null)
const runningId = ref(null)
const runResult = ref(null)
const showDeleteConfirm = ref(false)
const deletingItem = ref(null)
const aggregationsJson = ref('[]')
const groupByJson = ref('[]')
const orderByJson = ref('[]')

const emptyForm = () => ({ name: '', description: '', source_type: 'manipulation', source_id: '', is_active: true })
const form = ref(emptyForm())

async function fetchItems() {
    loading.value = true
    const { data } = await api.get('/data-analyses')
    items.value = data.data
    loading.value = false
}

function openCreate() {
    editing.value = null
    form.value = emptyForm()
    aggregationsJson.value = '[]'
    groupByJson.value = '[]'
    orderByJson.value = '[]'
    formError.value = null
    showModal.value = true
}

function openEdit(item) {
    editing.value = item
    form.value = { name: item.name, description: item.description ?? '', source_type: item.source_type, source_id: item.source_id, is_active: item.is_active }
    aggregationsJson.value = JSON.stringify(item.aggregations ?? [], null, 2)
    groupByJson.value = JSON.stringify(item.group_by ?? [], null, 2)
    orderByJson.value = JSON.stringify(item.order_by ?? [], null, 2)
    formError.value = null
    showModal.value = true
}

function parseJsonField(val, label) {
    try { return JSON.parse(val || '[]') } catch { throw new Error(`Invalid JSON in ${label}`) }
}

async function save() {
    saving.value = true; formError.value = null
    try {
        const payload = {
            ...form.value,
            aggregations: parseJsonField(aggregationsJson.value, 'Aggregations'),
            group_by: parseJsonField(groupByJson.value, 'Group By'),
            order_by: parseJsonField(orderByJson.value, 'Order By'),
        }
        if (editing.value) { await api.put(`/data-analyses/${editing.value.id}`, payload) }
        else { await api.post('/data-analyses', payload) }
        showModal.value = false; fetchItems()
    } catch (err) { formError.value = err.message ?? err.response?.data?.message ?? 'Error' }
    finally { saving.value = false }
}

async function runItem(item) {
    runningId.value = item.id
    try {
        const { data } = await api.post(`/data-analyses/${item.id}/run`, {})
        runResult.value = data
    } catch (err) {
        runResult.value = { ok: false, error: err.response?.data?.message ?? 'Request failed', rows: [], columns: [], total: 0 }
    } finally {
        runningId.value = null
    }
}

function confirmDelete(item) { deletingItem.value = item; showDeleteConfirm.value = true }
async function deleteItem() {
    await api.delete(`/data-analyses/${deletingItem.value.id}`)
    showDeleteConfirm.value = false; fetchItems()
}

function sourceTypeColor(t) {
    return { api: 'bg-blue-500/10 text-blue-400', manipulation: 'bg-purple-500/10 text-purple-400', analysis: 'bg-amber-500/10 text-amber-400', database: 'bg-green-500/10 text-green-400' }[t] ?? 'bg-slate-700 text-slate-400'
}

onMounted(fetchItems)
</script>
