<template>
    <div class="space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold text-gray-800">Report Templates</h1>
                <p class="text-gray-500 text-sm mt-0.5">Perfex-style workflow: pilih template di kiri, review detail dan action di kanan</p>
            </div>
            <button @click="openCreate" class="btn-primary">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                New Template
            </button>
        </div>

        <div v-if="loading" class="text-center text-gray-400 py-12">Loading...</div>

        <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-4 min-h-[65vh]">
            <div class="lg:col-span-5 bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden">
                <div class="p-3 border-b border-gray-200 bg-gray-50">
                    <input v-model="searchQuery" type="text" class="form-input" placeholder="Search template name or description..." />
                </div>

                <div class="overflow-auto max-h-[60vh]">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b border-gray-200 text-xs uppercase text-gray-500">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold">Template</th>
                                <th class="px-3 py-2 text-left font-semibold">Status</th>
                                <th class="px-3 py-2 text-left font-semibold">Blocks</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-if="!filteredItems.length">
                                <td colspan="3" class="px-3 py-8 text-center text-gray-400">No matching templates</td>
                            </tr>
                            <tr
                                v-for="item in filteredItems"
                                :key="item.id"
                                @click="selectTemplate(item)"
                                class="cursor-pointer transition-colors"
                                :class="selectedTemplate?.id === item.id ? 'bg-blue-50' : 'hover:bg-gray-50'"
                            >
                                <td class="px-3 py-2.5">
                                    <p class="font-medium text-gray-800 truncate">{{ item.name }}</p>
                                    <p class="text-xs text-gray-400 truncate">{{ item.description || 'No description' }}</p>
                                </td>
                                <td class="px-3 py-2.5">
                                    <span :class="item.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'" class="badge text-xs">
                                        {{ item.is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 text-xs text-gray-500">{{ (item.content_blocks ?? []).length }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="pagination.last_page > 1" class="p-3 border-t border-gray-200 flex justify-center gap-2">
                    <button v-for="p in pagination.last_page" :key="p" @click="loadPage(p)"
                            :class="p === pagination.current_page ? 'bg-blue-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200'"
                            class="px-3 py-1.5 rounded text-xs font-medium">{{ p }}</button>
                </div>
            </div>

            <div class="lg:col-span-7 bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden">
                <div v-if="!selectedTemplate" class="h-full flex items-center justify-center text-gray-400 text-sm p-10">
                    Select a template from the left panel.
                </div>

                <template v-else>
                    <div class="px-4 py-3 border-b border-gray-200 bg-gray-50">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <h2 class="text-base font-semibold text-gray-800">{{ selectedTemplate.name }}</h2>
                                <p class="text-xs text-gray-500 mt-0.5">{{ selectedTemplate.description || 'No description' }}</p>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <button @click="previewTemplate(selectedTemplate)" :disabled="previewingId === selectedTemplate.id"
                                        class="btn-icon text-blue-500 hover:bg-blue-50 disabled:opacity-50" title="Preview PDF">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                    </svg>
                                </button>
                                <button @click="generateReport(selectedTemplate)" :disabled="generatingId === selectedTemplate.id"
                                        class="btn-icon text-emerald-600 hover:bg-emerald-50 disabled:opacity-50" title="Generate Report">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.347a1.125 1.125 0 0 1 0 1.972l-11.54 6.347a1.125 1.125 0 0 1-1.667-.986V5.653Z" />
                                    </svg>
                                </button>
                                <button @click="openEdit(selectedTemplate)" class="btn-icon" title="Edit Template">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125" />
                                    </svg>
                                </button>
                                <button @click="deleteItem(selectedTemplate)" class="btn-icon text-red-400 hover:bg-red-50" title="Delete Template">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="p-4 space-y-4 overflow-auto max-h-[60vh]">
                        <div class="flex flex-wrap gap-2 text-xs">
                            <span :class="selectedTemplate.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'" class="badge">{{ selectedTemplate.is_active ? 'Active' : 'Inactive' }}</span>
                            <span class="badge bg-gray-100 text-gray-600">{{ selectedTemplate.page_size }}</span>
                            <span class="badge bg-gray-100 text-gray-600 capitalize">{{ selectedTemplate.orientation }}</span>
                            <span class="badge bg-indigo-100 text-indigo-700">{{ (selectedTemplate.content_blocks ?? []).length }} blocks</span>
                            <span v-if="selectedTemplate.include_toc" class="badge bg-blue-100 text-blue-700">TOC</span>
                        </div>

                        <div class="border border-gray-200 rounded-lg">
                            <div class="px-3 py-2 border-b border-gray-200 bg-gray-50 text-xs font-semibold text-gray-600 uppercase">Content Blocks</div>
                            <div class="divide-y divide-gray-100">
                                <div v-if="!(selectedTemplate.content_blocks ?? []).length" class="px-3 py-4 text-sm text-gray-400">No blocks configured.</div>
                                <div v-for="(block, i) in (selectedTemplate.content_blocks ?? [])" :key="i" class="px-3 py-2.5 flex items-start justify-between gap-2">
                                    <div>
                                        <p class="text-sm font-medium text-gray-700">{{ block.title || ('Block ' + (i + 1)) }}</p>
                                        <p class="text-xs text-gray-400">type: {{ block.type }} · source: {{ block.source_type || 'static' }}</p>
                                    </div>
                                    <span v-if="block.merge_key" class="badge bg-blue-50 text-blue-700 text-xs">{{ block.merge_key }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="border border-gray-200 rounded-lg">
                            <div class="px-3 py-2 border-b border-gray-200 bg-gray-50 text-xs font-semibold text-gray-600 uppercase">Available Key Fields</div>
                            <div class="p-3 flex flex-wrap gap-1.5">
                                <span v-for="token in selectedTemplateTokens" :key="token" class="px-2 py-1 rounded border border-gray-200 bg-white text-xs text-gray-600">{{ token }}</span>
                                <span v-if="!selectedTemplateTokens.length" class="text-sm text-gray-400">No key field detected yet.</span>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <Teleport to="body">
        <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="bg-white border border-gray-200 rounded-lg w-full max-w-6xl max-h-[92vh] flex flex-col shadow-xl">
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 shrink-0">
                    <div class="flex items-center gap-4 min-w-0">
                        <h2 class="text-base font-semibold text-gray-800 shrink-0">{{ editingItem ? 'Edit Template' : 'New Report Template' }}</h2>
                        <div class="flex bg-gray-100 rounded-lg p-0.5 text-sm">
                            <button @click="activeTab = 'settings'"
                                    :class="activeTab === 'settings' ? 'bg-white text-gray-800 shadow-sm' : 'text-gray-500 hover:text-gray-700'"
                                    class="px-3 py-1.5 rounded-md font-medium transition-all">Settings</button>
                            <button @click="activeTab = 'builder'"
                                    :class="activeTab === 'builder' ? 'bg-white text-gray-800 shadow-sm' : 'text-gray-500 hover:text-gray-700'"
                                    class="px-3 py-1.5 rounded-md font-medium transition-all">Builder</button>
                        </div>
                    </div>
                    <button @click="closeModal" class="btn-icon shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div v-show="activeTab === 'settings'" class="flex-1 overflow-y-auto px-6 py-5 space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="md:col-span-2">
                            <label class="form-label">Name *</label>
                            <input v-model="form.name" class="form-input" placeholder="Monthly Sales Report" />
                        </div>
                        <div class="md:col-span-2">
                            <label class="form-label">Description</label>
                            <textarea v-model="form.description" rows="2" class="form-input resize-none" placeholder="What this report shows..." />
                        </div>
                        <div>
                            <label class="form-label">Page Size</label>
                            <select v-model="form.page_size" class="form-input">
                                <option value="A4">A4</option>
                                <option value="A3">A3</option>
                                <option value="Letter">Letter</option>
                                <option value="Legal">Legal</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Orientation</label>
                            <select v-model="form.orientation" class="form-input">
                                <option value="portrait">Portrait</option>
                                <option value="landscape">Landscape</option>
                            </select>
                        </div>
                        <div class="flex items-center gap-3">
                            <input type="checkbox" id="toc" v-model="form.include_toc" class="w-4 h-4 rounded accent-indigo-600" />
                            <label for="toc" class="text-sm text-gray-600 cursor-pointer">Include Table of Contents</label>
                        </div>
                        <div class="flex items-center gap-3">
                            <input type="checkbox" id="active" v-model="form.is_active" class="w-4 h-4 rounded accent-indigo-600" />
                            <label for="active" class="text-sm text-gray-600 cursor-pointer">Active</label>
                        </div>
                    </div>

                    <div class="bg-gray-50 rounded-lg border border-gray-200 p-4">
                        <p class="text-xs text-gray-500 mb-2 font-semibold uppercase">Cover</p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <input v-model="form.cover_page.title" class="form-input" placeholder="Cover title (supports {token})" />
                            <input v-model="form.cover_page.subtitle" class="form-input" placeholder="Cover subtitle (supports {token})" />
                        </div>
                    </div>
                </div>

                <div v-show="activeTab === 'builder'" class="flex-1 overflow-hidden flex min-h-0">
                    <div class="w-72 border-r border-gray-200 p-4 space-y-3 overflow-y-auto">
                        <div class="flex gap-2">
                            <button @click="addGridBlock('table')" class="px-3 py-1.5 rounded text-xs bg-blue-50 text-blue-700 border border-blue-200">+ Table</button>
                            <button @click="addGridBlock('stats')" class="px-3 py-1.5 rounded text-xs bg-purple-50 text-purple-700 border border-purple-200">+ Stats</button>
                            <button @click="addGridBlock('text')" class="px-3 py-1.5 rounded text-xs bg-green-50 text-green-700 border border-green-200">+ Text</button>
                        </div>

                        <div class="space-y-2">
                            <button
                                v-for="(block, i) in form.content_blocks"
                                :key="block._id"
                                @click="selectedBlock = block"
                                class="w-full text-left p-2 rounded border text-xs"
                                :class="selectedBlock?._id === block._id ? 'border-indigo-300 bg-indigo-50' : 'border-gray-200 bg-white'"
                            >
                                <div class="font-medium text-gray-700">{{ block.title || ('Block ' + (i + 1)) }}</div>
                                <div class="text-gray-400">{{ block.type }} · {{ block.source_type || 'static' }}</div>
                            </button>
                            <p v-if="!form.content_blocks.length" class="text-sm text-gray-400">No blocks yet.</p>
                        </div>
                    </div>

                    <div class="flex-1 p-4 overflow-y-auto">
                        <div v-if="!selectedBlock" class="h-full flex items-center justify-center text-sm text-gray-400">
                            Select block from left list.
                        </div>

                        <div v-else class="space-y-3">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <input v-model="selectedBlock.title" @input="refreshBlock(selectedBlock)" class="form-input" placeholder="Block title" />
                                <input v-model="selectedBlock.subtitle" class="form-input" placeholder="Block subtitle" />
                                <input v-model="selectedBlock.merge_key" @blur="applyMergeKey(selectedBlock)" class="form-input" placeholder="merge key (example: sales_summary)" />
                                <select v-model="selectedBlock.source_type" class="form-input">
                                    <option value="static">Static</option>
                                    <option value="manipulation">Data Manipulation</option>
                                    <option value="analysis">Data Analysis</option>
                                    <option value="api">API Definition</option>
                                </select>
                            </div>

                            <div v-if="selectedBlock.source_type !== 'static'" class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <select v-if="selectedBlock.source_type === 'manipulation'" v-model="selectedBlock.source_id" class="form-input">
                                    <option value="">Select manipulation</option>
                                    <option v-for="s in sources.manipulations" :key="s.id" :value="s.id">{{ s.name }}</option>
                                </select>
                                <select v-if="selectedBlock.source_type === 'analysis'" v-model="selectedBlock.source_id" class="form-input">
                                    <option value="">Select analysis</option>
                                    <option v-for="s in sources.analyses" :key="s.id" :value="s.id">{{ s.name }}</option>
                                </select>
                                <select v-if="selectedBlock.source_type === 'api'" v-model="selectedBlock.source_id" class="form-input">
                                    <option value="">Select API definition</option>
                                    <option v-for="s in sources.apis" :key="s.id" :value="s.id">{{ s.name }}</option>
                                </select>

                                <button
                                    type="button"
                                    @click="detectFieldsFromSource(selectedBlock)"
                                    :disabled="!selectedBlock.source_id || !!detectingFields[selectedBlock._id]"
                                    class="px-3 py-2 rounded text-xs border border-indigo-200 text-indigo-700 bg-indigo-50 disabled:opacity-50"
                                >
                                    {{ detectingFields[selectedBlock._id] ? 'Detecting...' : 'Detect Fields' }}
                                </button>
                            </div>

                            <div v-if="(detectedSourceFields[selectedBlock._id] ?? []).length" class="p-2 border border-gray-200 rounded bg-gray-50">
                                <p class="text-xs font-medium text-gray-600 mb-1">Detected Fields</p>
                                <div class="flex flex-wrap gap-1.5">
                                    <span v-for="col in detectedSourceFields[selectedBlock._id]" :key="col" class="px-2 py-1 rounded bg-white border border-gray-200 text-xs text-gray-600">{{ col }}</span>
                                </div>
                            </div>

                            <div v-if="selectedBlock.type === 'table'" class="space-y-2">
                                <div class="flex items-center justify-between">
                                    <p class="text-xs font-medium text-gray-600">Columns</p>
                                    <button @click="addColumn(selectedBlock)" class="text-xs text-indigo-600">+ Add</button>
                                </div>
                                <div class="space-y-2">
                                    <div v-for="(col, ci) in (selectedBlock.columns ?? [])" :key="ci" class="grid grid-cols-[1fr_1fr_auto] gap-2">
                                        <input v-model="col.key" class="form-input" placeholder="key" />
                                        <input v-model="col.label" class="form-input" placeholder="label" />
                                        <button @click="removeColumn(selectedBlock, ci)" class="px-2 rounded border border-red-200 text-red-600">x</button>
                                    </div>
                                </div>
                            </div>

                            <div v-if="selectedBlock.type === 'text'" class="space-y-2">
                                <textarea v-model="selectedBlock.content" rows="7" class="form-input" placeholder="Text block content. Supports {token} and {{token}}" />
                                <div class="p-2 border border-gray-200 rounded bg-gray-50">
                                    <p class="text-xs font-medium text-gray-600 mb-2">Merge Tokens</p>
                                    <div class="flex flex-wrap gap-1.5">
                                        <button
                                            v-for="token in availableMergeTokens"
                                            :key="token"
                                            type="button"
                                            @click="insertMergeToken(token)"
                                            class="px-2 py-1 rounded border border-indigo-200 bg-white text-xs text-indigo-700 hover:bg-indigo-50"
                                        >
                                            {{ token }}
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <button @click="removeSelectedBlock" class="px-3 py-2 rounded border border-red-200 bg-red-50 text-red-600 text-sm">Remove Block</button>
                        </div>
                    </div>
                </div>

                <div class="px-6 py-4 border-t border-gray-200 flex justify-end gap-3 shrink-0">
                    <p v-if="formError" class="text-red-600 text-sm mr-auto self-center">{{ formError }}</p>
                    <button @click="closeModal" class="btn-secondary">Cancel</button>
                    <button @click="saveItem" :disabled="saving" class="btn-primary disabled:opacity-50">
                        {{ saving ? 'Saving...' : (editingItem ? 'Update Template' : 'Create Template') }}
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<script setup>
import { ref, reactive, onMounted, computed } from 'vue'
import api from '@/services/api'

const items = ref([])
const loading = ref(false)
const pagination = reactive({ current_page: 1, last_page: 1 })
const previewingId = ref(null)
const generatingId = ref(null)
const selectedTemplateId = ref('')
const searchQuery = ref('')

const showModal = ref(false)
const saving = ref(false)
const formError = ref('')
const editingItem = ref(null)
const activeTab = ref('settings')
const lastRuntimeParameters = ref({})

const selectedBlock = ref(null)
const sources = reactive({ manipulations: [], analyses: [], apis: [] })
const detectingFields = reactive({})
const detectedSourceFields = reactive({})

let _blockIdSeq = 0
function nextBId() { return ++_blockIdSeq }

function normalizeMergeKey(value) {
    return String(value ?? '')
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9_]+/g, '_')
        .replace(/^_+|_+$/g, '')
}

function refreshBlock() {}

function extractColumnsFromRows(rows) {
    if (!Array.isArray(rows) || !rows.length || typeof rows[0] !== 'object' || rows[0] === null) return []
    return Object.keys(rows[0])
}

function extractColumnsFromApiExecutePayload(payload) {
    const data = payload?.data ?? payload
    if (Array.isArray(data)) return extractColumnsFromRows(data)
    if (data && typeof data === 'object') return Object.keys(data)
    return []
}

async function detectFieldsFromSource(block) {
    if (!block || block.type === 'text' || !block.source_id || block.source_type === 'static') return

    detectingFields[block._id] = true
    try {
        let cols = []
        if (block.source_type === 'manipulation') {
            const res = await api.post(`/data-manipulations/${block.source_id}/preview`, { parameters: lastRuntimeParameters.value })
            cols = Array.isArray(res.data?.columns) && res.data.columns.length
                ? res.data.columns
                : extractColumnsFromRows(res.data?.rows)
        } else if (block.source_type === 'analysis') {
            const res = await api.post(`/data-analyses/${block.source_id}/run`, { parameters: lastRuntimeParameters.value })
            cols = Array.isArray(res.data?.columns) && res.data.columns.length
                ? res.data.columns
                : extractColumnsFromRows(res.data?.rows)
        } else if (block.source_type === 'api') {
            const res = await api.post(`/api-definitions/${block.source_id}/execute`, { parameters: lastRuntimeParameters.value })
            cols = extractColumnsFromApiExecutePayload(res.data)
        }

        const normalized = Array.from(new Set((cols ?? []).map(c => normalizeMergeKey(c)).filter(Boolean)))
        detectedSourceFields[block._id] = normalized
    } catch (err) {
        alert('Field detection failed: ' + (err.response?.data?.message ?? err.message))
    } finally {
        detectingFields[block._id] = false
    }
}

function askRuntimeParameters() {
    const initial = JSON.stringify(lastRuntimeParameters.value ?? {}, null, 2)
    const input = window.prompt('Runtime Parameters (JSON object)', initial)
    if (input === null) return null

    const trimmed = input.trim()
    if (trimmed === '') {
        lastRuntimeParameters.value = {}
        return {}
    }

    try {
        const parsed = JSON.parse(trimmed)
        if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
            throw new Error('Parameters must be a JSON object')
        }

        lastRuntimeParameters.value = parsed
        return parsed
    } catch (error) {
        alert('Invalid JSON parameters: ' + error.message)
        return null
    }
}

async function fetchSources() {
    try {
        const [mRes, aRes, apiRes] = await Promise.all([
            api.get('/data-manipulations', { params: { per_page: 200 } }),
            api.get('/data-analyses',      { params: { per_page: 200 } }),
            api.get('/api-definitions',    { params: { per_page: 200 } }),
        ])
        sources.manipulations = mRes.data.data  ?? mRes.data  ?? []
        sources.analyses      = aRes.data.data  ?? aRes.data  ?? []
        sources.apis          = apiRes.data.data ?? apiRes.data ?? []
    } catch {
        // non-blocking
    }
}

const defaultForm = () => ({
    name: '',
    description: '',
    page_size: 'A4',
    orientation: 'portrait',
    include_toc: false,
    is_active: true,
    cover_page:    { title: '', subtitle: '', author: '', background_color: '#1e3a5f' },
    header_config: { content: '', show_page_number: false },
    footer_config: { content: '', show_page_number: false },
    content_blocks: [],
})

const form = reactive(defaultForm())

const filteredItems = computed(() => {
    const q = searchQuery.value.trim().toLowerCase()
    if (!q) return items.value
    return items.value.filter((item) => {
        const name = String(item.name ?? '').toLowerCase()
        const desc = String(item.description ?? '').toLowerCase()
        return name.includes(q) || desc.includes(q)
    })
})

const selectedTemplate = computed(() => {
    if (!items.value.length) return null
    const found = items.value.find((item) => item.id === selectedTemplateId.value)
    return found ?? items.value[0]
})

const selectedTemplateTokens = computed(() => {
    const tpl = selectedTemplate.value
    if (!tpl) return []

    const tokens = new Set()
    const blocks = Array.isArray(tpl.content_blocks) ? tpl.content_blocks : []

    blocks.forEach((block, index) => {
        const key = normalizeMergeKey(block.merge_key || `block${index + 1}`)
        if (!key) return

        tokens.add(`{${key}_rows_count}`)

        const cols = Array.isArray(block.columns) ? block.columns : []
        cols.forEach((col) => {
            const colKey = normalizeMergeKey(typeof col === 'string' ? col : col?.key)
            if (!colKey) return
            tokens.add(`{${key}_${colKey}}`)
            tokens.add(`{${key}.first.${colKey}}`)
            tokens.add(`{first.${colKey}}`)
        })
    })

    Object.keys(lastRuntimeParameters.value ?? {}).forEach((k) => {
        const p = normalizeMergeKey(k)
        if (!p) return
        tokens.add(`{params.${p}}`)
    })

    return Array.from(tokens).sort((a, b) => a.localeCompare(b)).slice(0, 40)
})

const availableMergeTokens = computed(() => {
    const tokens = new Set(['{rows_count}'])

    Object.entries(lastRuntimeParameters.value ?? {}).forEach(([key, value]) => {
        const paramKey = normalizeMergeKey(key)
        if (!paramKey) return
        if (value !== null && typeof value === 'object') return
        tokens.add(`{${paramKey}}`)
        tokens.add(`{param_${paramKey}}`)
        tokens.add(`{params.${paramKey}}`)
    })

    form.content_blocks.forEach((block, index) => {
        const key = normalizeMergeKey(block.merge_key || `block${index + 1}`)
        if (!key) return

        tokens.add(`{${key}_rows_count}`)

        const columns = Array.isArray(block.columns) ? block.columns : []
        columns.forEach((col) => {
            const colKey = normalizeMergeKey(typeof col === 'string' ? col : col?.key)
            if (!colKey) return
            tokens.add(`{${key}_${colKey}}`)
            tokens.add(`{first_${colKey}}`)
            tokens.add(`{first.${colKey}}`)
            tokens.add(`{${colKey}}`)
        })

        const detectedColumns = Array.isArray(detectedSourceFields[block._id]) ? detectedSourceFields[block._id] : []
        detectedColumns.forEach((colKey) => {
            if (!colKey) return
            tokens.add(`{${key}_${colKey}}`)
            tokens.add(`{${key}.first.${colKey}}`)
            tokens.add(`{first_${colKey}}`)
            tokens.add(`{first.${colKey}}`)
            tokens.add(`{${colKey}}`)
        })
    })

    return Array.from(tokens).sort((a, b) => a.localeCompare(b))
})

function selectTemplate(item) {
    selectedTemplateId.value = item.id
}

function addGridBlock(type) {
    const block = {
        _id: nextBId(),
        type,
        title: '',
        subtitle: '',
        merge_key: '',
        source_type: 'static',
        source_id: '',
        content: '',
        columns: [],
        grid_x: 0,
        grid_y: 999,
        grid_w: 12,
        grid_h: 2,
    }
    form.content_blocks.push(block)
    selectedBlock.value = block
}

function removeSelectedBlock() {
    if (!selectedBlock.value) return
    const idx = form.content_blocks.findIndex(b => b._id === selectedBlock.value._id)
    if (idx !== -1) form.content_blocks.splice(idx, 1)
    selectedBlock.value = null
}

function addColumn(block) {
    if (!block.columns) block.columns = []
    block.columns.push({ key: '', label: '' })
}

function removeColumn(block, idx) {
    block.columns.splice(idx, 1)
}

function applyMergeKey(block) {
    block.merge_key = normalizeMergeKey(block.merge_key)
    refreshBlock(block)
}

function insertMergeToken(token) {
    if (!selectedBlock.value || selectedBlock.value.type !== 'text') return
    const current = String(selectedBlock.value.content ?? '')
    selectedBlock.value.content = current === '' ? token : `${current} ${token}`
}

async function loadPage(page = 1) {
    loading.value = true
    try {
        const res = await api.get('/report-templates', { params: { page } })
        items.value = res.data.data
        pagination.current_page = res.data.current_page
        pagination.last_page    = res.data.last_page

        if (!items.value.length) {
            selectedTemplateId.value = ''
        } else if (!items.value.some((item) => item.id === selectedTemplateId.value)) {
            selectedTemplateId.value = items.value[0].id
        }
    } finally {
        loading.value = false
    }
}

function openCreate() {
    editingItem.value = null
    Object.assign(form, defaultForm())
    selectedBlock.value = null
    activeTab.value = 'settings'
    formError.value = ''
    showModal.value = true
    fetchSources()
}

function openEdit(item) {
    selectedTemplateId.value = item.id
    editingItem.value = item
    Object.assign(form, {
        name:          item.name,
        description:   item.description ?? '',
        page_size:     item.page_size    ?? 'A4',
        orientation:   item.orientation  ?? 'portrait',
        include_toc:   item.include_toc  ?? false,
        is_active:     item.is_active    ?? true,
        cover_page:    item.cover_page    ? { ...item.cover_page }    : defaultForm().cover_page,
        header_config: item.header_config ? { ...item.header_config } : defaultForm().header_config,
        footer_config: item.footer_config ? { ...item.footer_config } : defaultForm().footer_config,
        content_blocks: (item.content_blocks ?? []).map((b, i) => ({
            ...b,
            _id: nextBId(),
            merge_key: normalizeMergeKey(b.merge_key ?? ''),
            grid_x: b.grid_x ?? 0,
            grid_y: b.grid_y ?? i,
            grid_w: b.grid_w ?? 12,
            grid_h: b.grid_h ?? 2,
            columns: b.columns ?? [],
        })),
    })

    selectedBlock.value = form.content_blocks[0] ?? null
    activeTab.value = 'settings'
    formError.value = ''
    showModal.value = true
    fetchSources()
}

function closeModal() {
    showModal.value = false
    selectedBlock.value = null
    activeTab.value = 'settings'
}

async function saveItem() {
    if (!form.name.trim()) {
        formError.value = 'Name is required'
        return
    }

    formError.value = ''
    saving.value = true

    const sorted = [...form.content_blocks].sort((a, b) => {
        const dy = (a.grid_y ?? 0) - (b.grid_y ?? 0)
        return dy !== 0 ? dy : (a.grid_x ?? 0) - (b.grid_x ?? 0)
    })

    const blocks = sorted.map(({ _id, grid_x, grid_y, grid_w, grid_h, ...rest }) => ({
        ...rest,
        merge_key: normalizeMergeKey(rest.merge_key ?? ''),
    }))

    const payload = {
        name: form.name,
        description: form.description,
        page_size: form.page_size,
        orientation: form.orientation,
        include_toc: form.include_toc,
        is_active: form.is_active,
        cover_page: form.cover_page,
        header_config: form.header_config,
        footer_config: form.footer_config,
        content_blocks: blocks,
    }

    try {
        if (editingItem.value) {
            await api.put(`/report-templates/${editingItem.value.id}`, payload)
        } else {
            await api.post('/report-templates', payload)
        }

        closeModal()
        await loadPage(pagination.current_page)
    } catch (err) {
        formError.value = err.response?.data?.message ?? 'Save failed'
    } finally {
        saving.value = false
    }
}

async function deleteItem(item) {
    if (!confirm(`Delete "${item.name}"?`)) return
    await api.delete(`/report-templates/${item.id}`)
    await loadPage(pagination.current_page)
}

async function previewTemplate(item) {
    const parameters = askRuntimeParameters()
    if (parameters === null) return

    previewingId.value = item.id
    try {
        const res = await api.post(`/report-templates/${item.id}/preview`, { parameters }, { responseType: 'blob' })
        const url = URL.createObjectURL(new Blob([res.data], { type: 'application/pdf' }))
        window.open(url, '_blank')
    } catch (err) {
        alert('Preview failed: ' + (err.response?.data?.message ?? err.message))
    } finally {
        previewingId.value = null
    }
}

async function generateReport(item) {
    const parameters = askRuntimeParameters()
    if (parameters === null) return

    generatingId.value = item.id
    try {
        await api.post('/report-jobs', { report_template_id: item.id, parameters })
        alert('Report generated! Check Report Jobs for download.')
    } catch (err) {
        alert('Generation failed: ' + (err.response?.data?.message ?? err.message))
    } finally {
        generatingId.value = null
    }
}

onMounted(() => loadPage())
</script>

<style scoped>
.form-input {
    width: 100%;
    border: 1px solid #d1d5db;
    border-radius: 0.5rem;
    padding: 0.5rem 0.75rem;
    font-size: 0.875rem;
    color: #374151;
    background: #fff;
}

.form-input:focus {
    outline: none;
    border-color: #6366f1;
    box-shadow: 0 0 0 1px #6366f1;
}

.form-label {
    display: block;
    font-size: 0.75rem;
    font-weight: 600;
    color: #4b5563;
    margin-bottom: 0.25rem;
}
</style>
