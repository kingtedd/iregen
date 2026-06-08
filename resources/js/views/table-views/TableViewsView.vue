<template>
    <div class="space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold text-gray-800">Table Views</h1>
                <p class="text-gray-500 text-sm mt-0.5">Configure tabular presentations of your data sources</p>
            </div>
            <button @click="openCreate" class="btn-primary">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                New Table View
            </button>
        </div>

        <div v-if="loading" class="text-center text-gray-400 py-12">Loading...</div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            <div v-if="!items.length" class="col-span-full text-center text-gray-400 py-12">No table views found</div>
            <div v-for="item in items" :key="item.id" class="bg-white border border-gray-200 rounded-lg shadow-sm p-5 space-y-3 hover:border-gray-300 transition-colors">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="text-gray-800 font-semibold truncate">{{ item.name }}</h3>
                        <p v-if="item.description" class="text-gray-400 text-xs mt-0.5 line-clamp-2">{{ item.description }}</p>
                    </div>
                    <span :class="item.source_type ? sourceTypeColor(item.source_type) : 'bg-gray-100 text-gray-500'" class="badge text-xs capitalize shrink-0">{{ item.source_type }}</span>
                </div>
                <div class="flex items-center gap-2 text-xs text-gray-500">
                    <span class="badge bg-gray-100 text-gray-600">{{ (item.columns ?? []).length }} cols</span>
                    <span class="font-mono text-gray-400 truncate">{{ item.source_id }}</span>
                </div>
                <div class="flex items-center justify-between pt-1">
                    <button @click="viewData(item)" :disabled="viewingId === item.id" class="text-xs text-blue-600 hover:text-blue-700 flex items-center gap-1 disabled:opacity-50 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                        {{ viewingId === item.id ? 'Loading...' : 'View Data' }}
                    </button>
                    <div class="flex items-center gap-1">
                        <button @click="openEdit(item)" class="btn-icon" title="Edit">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" /></svg>
                        </button>
                        <button @click="confirmDelete(item)" class="btn-icon text-red-400 hover:bg-red-50" title="Delete">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- View Data Modal -->
        <Modal v-if="viewDataResult" :title="`Data — ${viewDataResult.name}`" @close="viewDataResult = null">
            <div class="space-y-3">
                <div class="flex items-center gap-3 text-sm">
                    <span :class="viewDataResult.ok ? 'text-green-600' : 'text-red-600'" class="font-medium">
                        {{ viewDataResult.ok ? '✓ OK' : '✗ Error' }}
                    </span>
                    <span class="text-gray-500">{{ viewDataResult.total }} rows</span>
                </div>
                <div v-if="viewDataResult.error" class="bg-red-50 border border-red-200 rounded px-4 py-3 text-sm text-red-600">{{ viewDataResult.error }}</div>
                <div v-if="viewDataResult.rows?.length" class="overflow-x-auto rounded border border-gray-200">
                    <table class="w-full text-xs">
                        <thead class="bg-gray-50 text-gray-500 uppercase tracking-wide">
                            <tr>
                                <th v-for="col in viewDataResult.columns" :key="col.key ?? col" class="px-3 py-2 text-left font-semibold whitespace-nowrap">{{ col.label ?? col }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="(row, i) in viewDataResult.rows.slice(0, 30)" :key="i" class="hover:bg-gray-50">
                                <td v-for="col in viewDataResult.columns" :key="col.key ?? col" class="px-3 py-2 text-gray-700 max-w-48 truncate">{{ row[col.key ?? col] }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-if="viewDataResult.total > 30" class="text-gray-400 text-xs text-right">Showing 30 of {{ viewDataResult.total }} rows</p>
            </div>
        </Modal>

        <!-- Create/Edit Modal -->
        <Modal v-if="showModal" :title="editing ? 'Edit Table View' : 'New Table View'" @close="showModal = false">
            <form @submit.prevent="save" class="space-y-4">
                <FormField label="Name">
                    <input v-model="form.name" type="text" class="input-field" placeholder="Posts Overview" required />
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
                <FormField label="Columns (JSON)">
                    <textarea v-model="columnsJson" rows="5" class="input-field font-mono text-xs" placeholder='[{"key":"id","label":"ID","width":60},{"key":"name","label":"Name"}]'></textarea>
                <p class="text-gray-400 text-xs mt-1">Leave empty to auto-detect from data</p>
                </FormField>
                <div v-if="formError" class="bg-red-50 border border-red-200 rounded px-4 py-3 text-sm text-red-600">{{ formError }}</div>
                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" @click="showModal = false" class="btn-secondary">Cancel</button>
                    <button type="submit" :disabled="saving" class="btn-primary">{{ saving ? 'Saving...' : editing ? 'Update' : 'Create' }}</button>
                </div>
            </form>
        </Modal>

        <ConfirmDialog v-if="showDeleteConfirm" title="Delete Table View" :message="`Delete '${deletingItem?.name}'?`" @confirm="deleteItem" @cancel="showDeleteConfirm = false" />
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
const viewingId = ref(null)
const viewDataResult = ref(null)
const showDeleteConfirm = ref(false)
const deletingItem = ref(null)
const columnsJson = ref('[]')

const emptyForm = () => ({ name: '', description: '', source_type: 'manipulation', source_id: '' })
const form = ref(emptyForm())

async function fetchItems() {
    loading.value = true
    const { data } = await api.get('/table-views')
    items.value = data.data
    loading.value = false
}

function openCreate() {
    editing.value = null
    form.value = emptyForm()
    columnsJson.value = '[]'
    formError.value = null
    showModal.value = true
}

function openEdit(item) {
    editing.value = item
    form.value = { name: item.name, description: item.description ?? '', source_type: item.source_type, source_id: item.source_id }
    columnsJson.value = JSON.stringify(item.columns ?? [], null, 2)
    formError.value = null
    showModal.value = true
}

async function save() {
    saving.value = true; formError.value = null
    try {
        let columns = []
        try { columns = JSON.parse(columnsJson.value || '[]') } catch { throw new Error('Invalid JSON in Columns') }
        const payload = { ...form.value, columns }
        if (editing.value) { await api.put(`/table-views/${editing.value.id}`, payload) }
        else { await api.post('/table-views', payload) }
        showModal.value = false; fetchItems()
    } catch (err) { formError.value = err.message ?? err.response?.data?.message ?? 'Error' }
    finally { saving.value = false }
}

async function viewData(item) {
    viewingId.value = item.id
    try {
        const { data } = await api.post(`/table-views/${item.id}/data`, {})
        viewDataResult.value = { ...data, name: item.name }
    } catch (err) {
        viewDataResult.value = { ok: false, name: item.name, error: err.response?.data?.message ?? 'Request failed', rows: [], columns: [], total: 0 }
    } finally {
        viewingId.value = null
    }
}

function confirmDelete(item) { deletingItem.value = item; showDeleteConfirm.value = true }
async function deleteItem() {
    await api.delete(`/table-views/${deletingItem.value.id}`)
    showDeleteConfirm.value = false; fetchItems()
}

function sourceTypeColor(t) {
    return { api: 'bg-blue-500/10 text-blue-400', manipulation: 'bg-purple-500/10 text-purple-400', analysis: 'bg-amber-500/10 text-amber-400', database: 'bg-green-500/10 text-green-400' }[t] ?? 'bg-slate-700 text-slate-400'
}

onMounted(fetchItems)
</script>
