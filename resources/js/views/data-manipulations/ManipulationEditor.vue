<template>
    <div class="h-screen flex flex-col bg-gray-50">
        <!-- Header -->
        <div class="bg-white border-b border-gray-200 px-6 py-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-gray-800">{{ editing ? 'Edit Manipulation' : 'New Manipulation' }}</h2>
                    <input v-model="form.name" type="text" placeholder="Manipulation name" class="text-sm text-gray-500 bg-transparent border-b border-gray-200 mt-1 pb-1 focus:outline-none focus:border-blue-400 w-full max-w-md" />
                </div>
                <div class="flex gap-2">
                    <button @click="$emit('cancel')" class="btn-secondary">Cancel</button>
                    <button @click="save" :disabled="saving" class="btn-primary">{{ saving ? 'Saving...' : 'Save Manipulation' }}</button>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="flex-1 flex overflow-hidden gap-4 p-4">
            <!-- Left Pane: Data Preview -->
            <div class="flex-1 flex flex-col bg-white border border-gray-200 rounded-lg overflow-hidden">
                <div class="bg-gray-50 border-b border-gray-200 px-4 py-3 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <h3 class="font-semibold text-gray-700">Data Preview</h3>
                        <div class="flex gap-1 ml-4">
                            <button @click="previewViewMode = 'table'" :class="previewViewMode === 'table' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600'" class="px-2 py-1 rounded text-xs font-medium transition">Table</button>
                            <button @click="previewViewMode = 'expanded'" :class="previewViewMode === 'expanded' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600'" class="px-2 py-1 rounded text-xs font-medium transition">Expanded</button>
                        </div>
                    </div>
                    <div v-if="previewLoading" class="text-xs text-gray-400">Loading preview...</div>
                </div>
                <div class="flex-1 overflow-y-auto">
                    <!-- Table View -->
                    <div v-if="previewViewMode === 'table' && previewData.rows?.length" class="overflow-x-auto">
                        <table class="w-full text-xs border-collapse">
                            <thead class="bg-gray-50 sticky top-0 z-10 border-b border-gray-200">
                                <tr>
                                    <th v-for="col in previewData.columns" :key="col" class="px-3 py-2 text-left font-semibold text-gray-700 border-r border-gray-200 last:border-r-0">
                                        <div class="flex items-center justify-between gap-1">
                                            <span>{{ col }}</span>
                                            <button @click="renameColumn(col)" class="text-gray-400 hover:text-blue-600 transition p-0.5" title="Rename">
                                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                            </button>
                                        </div>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="(row, i) in previewData.rows.slice(0, 20)" :key="i" class="hover:bg-blue-50 transition">
                                    <td v-for="col in previewData.columns" :key="col" class="px-3 py-2 text-gray-700 border-r border-gray-100 last:border-r-0 max-w-48 truncate">{{ row[col] }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Expanded View -->
                    <div v-if="previewViewMode === 'expanded' && previewData.rows?.length" class="p-3 space-y-2">
                        <div v-for="(row, i) in previewData.rows.slice(0, 5)" :key="i" class="border border-gray-200 rounded p-3 bg-white hover:bg-blue-50 transition">
                            <div class="text-xs font-semibold text-gray-500 mb-2 pb-2 border-b border-gray-200">Row {{ i + 1 }} / {{ previewData.total }}</div>
                            <ExpandedJson :data="row" />
                        </div>
                    </div>

                    <div v-if="previewData.error" class="p-4 bg-red-50 border border-red-200 m-3 rounded text-sm text-red-600">{{ previewData.error }}</div>
                    <div v-if="!previewData.rows?.length && !previewData.error" class="p-4 text-center text-gray-400">No data to preview</div>
                </div>
            </div>

            <!-- Right Pane: Filter & Transform Rules -->
            <div class="w-80 flex flex-col bg-white border border-gray-200 rounded-lg overflow-hidden">
                <div class="bg-gray-50 border-b border-gray-200 px-4 py-3">
                    <h3 class="font-semibold text-gray-700">Filters & Rules</h3>
                </div>

                <div class="flex-1 overflow-y-auto px-4 py-3 space-y-3">
                    <!-- Exclude Columns -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="text-sm font-medium text-gray-700">Exclude Columns</label>
                            <button @click="showExcludeBuilder = !showExcludeBuilder" class="text-blue-600 text-xs hover:text-blue-700">{{ showExcludeBuilder ? '−' : '+' }}</button>
                        </div>
                        <div v-if="showExcludeBuilder" class="space-y-2 bg-blue-50 border border-blue-200 rounded p-3">
                            <div v-for="col in previewData.columns" :key="col" class="flex items-center gap-2">
                                <input type="checkbox" :id="`exclude-${col}`" :checked="excludedColumns.includes(col)" @change="toggleExclude(col)" class="w-4 h-4 rounded accent-blue-600" />
                                <label :for="`exclude-${col}`" class="text-sm text-gray-700 cursor-pointer">{{ col }}</label>
                            </div>
                        </div>
                        <div v-if="excludedColumns.length > 0" class="flex flex-wrap gap-2">
                            <span v-for="col in excludedColumns" :key="col" class="badge bg-red-100 text-red-700 text-xs flex items-center gap-1">
                                {{ col }}
                                <button @click="toggleExclude(col)" class="hover:text-red-900">×</button>
                            </span>
                        </div>
                    </div>

                    <div class="border-t border-gray-200 pt-3"></div>

                    <!-- Filters (Advanced) -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="text-sm font-medium text-gray-700">Filters</label>
                            <button @click="showFilterBuilder = !showFilterBuilder" class="text-blue-600 text-xs hover:text-blue-700">{{ showFilterBuilder ? '−' : '+' }}</button>
                        </div>
                        <div v-if="showFilterBuilder" class="space-y-2 bg-green-50 border border-green-200 rounded p-3">
                            <div class="space-y-2">
                                <div>
                                    <label class="text-xs text-gray-600 font-medium">Field</label>
                                    <select v-model="filterBuilder.field" class="input-field text-xs">
                                        <option value="">— Select field —</option>
                                        <option v-for="col in previewData.columns" :key="col" :value="col">{{ col }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="text-xs text-gray-600 font-medium">Operator</label>
                                    <select v-model="filterBuilder.operator" class="input-field text-xs">
                                        <option value="=">=</option>
                                        <option value="!=">!=</option>
                                        <option value=">">&gt;</option>
                                        <option value=">=">&gt;=</option>
                                        <option value="<">&lt;</option>
                                        <option value="<=">&lt;=</option>
                                        <option value="contains">contains</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="text-xs text-gray-600 font-medium">Value</label>
                                    <input v-model="filterBuilder.value" type="text" class="input-field text-xs" placeholder="Filter value" />
                                </div>
                                <button @click="addFilter" class="btn-primary text-xs w-full">Add Filter</button>
                            </div>
                        </div>
                        <div v-if="filters.length > 0" class="flex flex-col gap-2">
                            <div v-for="(f, i) in filters" :key="i" class="badge bg-green-100 text-green-700 text-xs flex items-center justify-between p-2">
                                <span>{{ f.field }} {{ f.operator }} {{ f.value }}</span>
                                <button @click="removeFilter(i)" class="hover:text-green-900">×</button>
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-gray-200 pt-3"></div>

                    <!-- Rename Columns -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="text-sm font-medium text-gray-700">Rename Columns</label>
                            <button @click="showRenameBuilder = !showRenameBuilder" class="text-blue-600 text-xs hover:text-blue-700">{{ showRenameBuilder ? '−' : '+' }}</button>
                        </div>
                        <div v-if="showRenameBuilder" class="space-y-2 bg-purple-50 border border-purple-200 rounded p-3">
                            <div class="space-y-2">
                                <div>
                                    <label class="text-xs text-gray-600 font-medium">Old Name</label>
                                    <select v-model="renameBuilder.old" class="input-field text-xs">
                                        <option value="">— Select column —</option>
                                        <option v-for="col in previewData.columns" :key="col" :value="col">{{ col }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="text-xs text-gray-600 font-medium">New Name</label>
                                    <input v-model="renameBuilder.new" type="text" class="input-field text-xs" placeholder="New column name" />
                                </div>
                                <button @click="addRename" class="btn-primary text-xs w-full">Add Rename</button>
                            </div>
                        </div>
                        <div v-if="renames.length > 0" class="flex flex-col gap-2">
                            <div v-for="(r, i) in renames" :key="i" class="badge bg-purple-100 text-purple-700 text-xs flex items-center justify-between p-2">
                                <span>{{ r.old }} → {{ r.new }}</span>
                                <button @click="removeRename(i)" class="hover:text-purple-900">×</button>
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-gray-200 pt-3"></div>

                    <!-- Sort -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="text-sm font-medium text-gray-700">Sort</label>
                            <button @click="sortDir = sortDir === 'asc' ? 'desc' : 'asc'" class="text-blue-600 text-xs hover:text-blue-700 font-semibold">{{ sortDir }}</button>
                        </div>
                        <select v-model="sortField" class="input-field text-xs">
                            <option value="">— No sort —</option>
                            <option v-for="col in previewData.columns" :key="col" :value="col">{{ col }}</option>
                        </select>
                    </div>

                    <div class="border-t border-gray-200 pt-3"></div>

                    <!-- Limit -->
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-gray-700">Limit Rows</label>
                        <input v-model="limitRows" type="number" class="input-field text-xs" placeholder="Leave empty for no limit" />
                    </div>
                </div>

                <!-- Rules Preview JSON -->
                <div class="border-t border-gray-200 px-4 py-3 bg-gray-50">
                    <div class="text-xs font-semibold text-gray-600 mb-2">Rules (JSON)</div>
                    <pre class="text-xs font-mono text-gray-700 bg-white border border-gray-200 rounded p-2 overflow-x-auto max-h-32">{{ JSON.stringify(buildRules(), null, 2) }}</pre>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue'
import api from '@/services/api'
import ExpandedJson from '@/components/ui/ExpandedJson.vue'

const props = defineProps({
    manipulation: Object,
    apiDefinitions: Array,
})

const emit = defineEmits(['save', 'cancel'])

// Main form
const form = ref({ name: '', description: '', api_definition_id: '', is_active: true })
const editing = ref(null)
const saving = ref(false)

// Preview state
const previewData = ref({ rows: [], columns: [], total: 0, error: null })
const previewLoading = ref(false)
const previewViewMode = ref('table')

// Filter state
const excludedColumns = ref([])
const showExcludeBuilder = ref(false)

const filters = ref([])
const showFilterBuilder = ref(false)
const filterBuilder = ref({ field: '', operator: '=', value: '' })

const renames = ref([])
const showRenameBuilder = ref(false)
const renameBuilder = ref({ old: '', new: '' })

const sortField = ref('')
const sortDir = ref('asc')
const limitRows = ref('')
let previewTimer = null

onMounted(() => {
    if (props.manipulation) {
        editing.value = props.manipulation
        form.value = {
            name: props.manipulation.name,
            description: props.manipulation.description ?? '',
            api_definition_id: props.manipulation.api_definition_id ?? '',
            is_active: props.manipulation.is_active,
        }
        // Parse existing rules
        parseRules(props.manipulation.transformation_rules ?? [])
    }
})

function parseRules(rules) {
    rules.forEach(rule => {
        if (rule.type === 'exclude') {
            excludedColumns.value = rule.fields || []
        } else if (rule.type === 'filter') {
            filters.value.push(rule)
        } else if (rule.type === 'rename') {
            renames.value.push(rule)
        } else if (rule.type === 'sort') {
            sortField.value = rule.field
            sortDir.value = rule.direction
        } else if (rule.type === 'limit') {
            limitRows.value = rule.count
        }
    })
}

function buildRules() {
    const rules = []
    if (excludedColumns.value.length > 0) {
        rules.push({ type: 'exclude', fields: excludedColumns.value })
    }
    filters.value.forEach(f => {
        rules.push({ type: 'filter', field: f.field, operator: f.operator, value: f.value })
    })
    renames.value.forEach(r => {
        rules.push({ type: 'rename', old: r.old, new: r.new })
    })
    if (sortField.value) {
        rules.push({ type: 'sort', field: sortField.value, direction: sortDir.value })
    }
    if (limitRows.value) {
        rules.push({ type: 'limit', count: parseInt(limitRows.value) })
    }
    return rules
}

function toggleExclude(col) {
    const idx = excludedColumns.value.indexOf(col)
    if (idx >= 0) {
        excludedColumns.value.splice(idx, 1)
    } else {
        excludedColumns.value.push(col)
    }
}

function addFilter() {
    if (filterBuilder.value.field && filterBuilder.value.value) {
        filters.value.push({ ...filterBuilder.value })
        filterBuilder.value = { field: '', operator: '=', value: '' }
    }
}

function removeFilter(i) {
    filters.value.splice(i, 1)
}

function addRename() {
    if (renameBuilder.value.old && renameBuilder.value.new) {
        renames.value.push({ ...renameBuilder.value })
        renameBuilder.value = { old: '', new: '' }
    }
}

function removeRename(i) {
    renames.value.splice(i, 1)
}

function renameColumn(col) {
    renameBuilder.value.old = col
    showRenameBuilder.value = true
}

async function loadPreview() {
    if (!form.value.api_definition_id) {
        previewData.value = { rows: [], columns: [], total: 0, error: 'Select an API Definition first' }
        return
    }

    previewLoading.value = true
    try {
        const { data } = await api.post(`/api-definitions/${form.value.api_definition_id}/execute`, { parameters: {} })

        const sourceRows = normalizeToRows(data?.data)
        const transformedRows = applyTransformationRules(sourceRows, buildRules())
        const columns = transformedRows.length ? Object.keys(transformedRows[0]) : []

        previewData.value = {
            rows: transformedRows,
            columns,
            total: transformedRows.length,
            error: null,
        }
    } catch (err) {
        previewData.value = {
            rows: [],
            columns: [],
            total: 0,
            error: err.response?.data?.message ?? err.message ?? 'Preview request failed',
        }
    } finally {
        previewLoading.value = false
    }
}

function queuePreview() {
    if (previewTimer) {
        clearTimeout(previewTimer)
    }

    previewTimer = setTimeout(() => {
        loadPreview()
    }, 280)
}

function normalizeToRows(payload) {
    if (Array.isArray(payload)) {
        return payload.filter((item) => item && typeof item === 'object' && !Array.isArray(item))
    }

    if (!payload || typeof payload !== 'object') {
        return []
    }

    const candidates = ['data', 'results', 'items', 'records']
    for (const key of candidates) {
        const value = payload[key]
        if (Array.isArray(value)) {
            return value.filter((item) => item && typeof item === 'object' && !Array.isArray(item))
        }
    }

    return [payload]
}

function applyTransformationRules(rows, rules) {
    let currentRows = [...rows]

    for (const rule of rules) {
        const type = String(rule?.type ?? '').toLowerCase()

        if (type === 'exclude') {
            const fields = Array.isArray(rule.fields) ? rule.fields.filter((f) => typeof f === 'string' && f.trim() !== '') : []
            if (fields.length) {
                currentRows = currentRows.map((row) => {
                    const clone = { ...row }
                    fields.forEach((field) => {
                        delete clone[field]
                    })
                    return clone
                })
            }
            continue
        }

        if (type === 'filter') {
            const field = String(rule.field ?? '').trim()
            const operator = String(rule.operator ?? '=')
            if (field) {
                currentRows = currentRows.filter((row) => compareValue(row[field], operator, rule.value))
            }
            continue
        }

        if (type === 'rename') {
            const from = String(rule.old ?? rule.field ?? '').trim()
            const to = String(rule.new ?? rule.new_name ?? '').trim()
            if (from && to) {
                currentRows = currentRows.map((row) => {
                    const clone = { ...row }
                    if (Object.prototype.hasOwnProperty.call(clone, from)) {
                        clone[to] = clone[from]
                        delete clone[from]
                    }
                    return clone
                })
            }
            continue
        }

        if (type === 'sort') {
            const field = String(rule.field ?? '').trim()
            const direction = String(rule.direction ?? 'asc').toLowerCase()
            if (field) {
                currentRows = [...currentRows].sort((a, b) => {
                    const left = a[field]
                    const right = b[field]

                    let cmp = 0
                    if (!Number.isNaN(Number(left)) && !Number.isNaN(Number(right))) {
                        cmp = Number(left) < Number(right) ? -1 : Number(left) > Number(right) ? 1 : 0
                    } else {
                        cmp = String(left ?? '').localeCompare(String(right ?? ''))
                    }

                    return direction === 'desc' ? -cmp : cmp
                })
            }
            continue
        }

        if (type === 'limit') {
            const count = Number(rule.count)
            if (!Number.isNaN(count) && count > 0) {
                currentRows = currentRows.slice(0, count)
            }
        }
    }

    return currentRows
}

function compareValue(cell, operator, value) {
    const op = String(operator).toLowerCase()

    if (op === '=' || op === '==') return cell == value
    if (op === '!=' || op === '<>') return cell != value
    if (op === '>') return cell > value
    if (op === '>=') return cell >= value
    if (op === '<') return cell < value
    if (op === '<=') return cell <= value
    if (op === 'contains') return String(cell ?? '').toLowerCase().includes(String(value ?? '').toLowerCase())

    return true
}

async function save() {
    saving.value = true
    try {
        const payload = { ...form.value, transformation_rules: buildRules() }
        if (!payload.api_definition_id) delete payload.api_definition_id
        
        if (editing.value) {
            await api.put(`/data-manipulations/${editing.value.id}`, payload)
        } else {
            await api.post('/data-manipulations', payload)
        }
        emit('save')
    } catch (err) {
        alert(err.response?.data?.message ?? err.message)
    } finally {
        saving.value = false
    }
}

watch(
    [
        () => form.value.api_definition_id,
        excludedColumns,
        filters,
        renames,
        sortField,
        sortDir,
        limitRows,
    ],
    () => {
        queuePreview()
    },
    { deep: true }
)
</script>
