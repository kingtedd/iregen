<template>
    <div class="space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-gray-800">Pipeline Builder</h1>
                <p class="mt-0.5 text-sm text-gray-500">Susun alur pengambilan data dari beberapa API secara berurutan — hasil setiap langkah otomatis jadi input langkah berikutnya.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button class="btn-secondary" @click="loadExampleFlow">Load Example</button>
                <button class="btn-secondary" @click="saveFlowTemplate">Save Flow</button>
                <button v-if="hasLegacyTemplates" class="btn-secondary" :disabled="templatesLoading" @click="migrateOneLegacyTemplateForTest">
                    Migrate 1 Legacy (Test)
                </button>
                <button class="btn-secondary" @click="loadDraft">Load Draft</button>
                <button class="btn-secondary" @click="resetDraft">Reset Draft</button>
                <button class="btn-secondary" @click="triggerImportFlow">Import JSON</button>
                <button class="btn-secondary" @click="exportFlowJson">Export JSON</button>
                <button class="btn-secondary" @click="addBlankStep">Tambah Langkah</button>
                <button class="btn-primary" :disabled="running || duplicateStepKeys.length > 0" @click="runFlow">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.347a1.125 1.125 0 0 1 0 1.972l-11.54 6.347a1.125 1.125 0 0 1-1.667-.986V5.653Z" />
                    </svg>
                    {{ running ? 'Menjalankan...' : '▶ Run Flow' }}
                </button>
            </div>

            <input
                ref="importFileInput"
                type="file"
                accept="application/json,.json"
                class="hidden"
                @change="onImportFileChange"
            />
        </div>

        <div v-if="errorMessage" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ errorMessage }}
        </div>

        <div v-if="duplicateStepKeys.length > 0" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Duplicate step keys detected: {{ duplicateStepKeys.join(', ') }}. Each step key must be unique.
        </div>

        <div class="rounded-xl border border-teal-100 bg-teal-50/70 px-4 py-2 text-xs text-teal-800">
            {{ draftSavedAt ? `Draft autosaved at ${draftSavedAt}.` : 'Draft autosave is active.' }}
        </div>

        <div v-if="migrationMessage" class="rounded-xl border border-emerald-100 bg-emerald-50/70 px-4 py-2 text-xs text-emerald-800">
            {{ migrationMessage }}
        </div>

        <div class="rounded-xl border border-slate-200 bg-white/80 px-4 py-3">
            <div class="grid gap-2 md:grid-cols-3">
                <div class="md:col-span-2">
                    <label class="form-label">Saved Flow Templates</label>
                    <select v-model="selectedSavedFlowId" class="input-field" :disabled="templatesLoading">
                        <option value="">Select saved flow</option>
                        <option v-for="saved in savedFlows" :key="saved.id" :value="saved.id">
                            {{ saved.name }}
                        </option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button class="btn-secondary w-full" :disabled="!selectedSavedFlowId || templatesLoading" @click="loadSavedFlowTemplate">Load</button>
                    <button class="btn-secondary w-full" :disabled="!selectedSavedFlowId || templatesLoading" @click="deleteSavedFlowTemplate">Delete</button>
                </div>
            </div>
            <p class="mt-2 text-xs text-slate-500">Templates are stored in database and shared for users in the same tenant.</p>
        </div>

        <div class="grid gap-4 xl:grid-cols-12">
            <section class="card p-4 xl:col-span-4">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold text-gray-700">Katalog API</h2>
                    <span class="badge bg-slate-100 text-slate-600">{{ filteredDefinitions.length }}</span>
                </div>
                <input
                    v-model="definitionSearch"
                    type="text"
                    class="input-field"
                    placeholder="Cari API endpoint..."
                />

                <p class="mt-3 text-xs text-gray-500">Daftar API yang tersedia. Drag ke kanvas atau klik dua kali untuk menambah langkah baru.</p>

                <div class="mt-3 space-y-2 overflow-y-auto pr-1 max-h-[540px]">
                    <div
                        v-for="definition in filteredDefinitions"
                        :key="definition.id"
                        class="definition-tile cursor-grab rounded-xl border border-slate-200 bg-white px-3 py-2.5"
                        draggable="true"
                        @dragstart="onDefinitionDragStart($event, definition.id)"
                        @dblclick="addStepFromDefinition(definition.id)"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <p class="line-clamp-2 text-sm font-semibold text-slate-700">{{ definition.name }}</p>
                            <span
                                class="badge text-[10px]"
                                :class="definition.is_active ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-500'"
                            >
                                {{ definition.is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>
                        <p class="mt-1 line-clamp-1 text-xs text-slate-500">{{ definition.method }} {{ definition.endpoint }}</p>
                    </div>
                    <div v-if="!loadingDefinitions && filteredDefinitions.length === 0" class="rounded-xl border border-dashed border-slate-300 px-3 py-5 text-center text-sm text-slate-400">
                        No API definitions found.
                    </div>
                    <div v-if="loadingDefinitions" class="rounded-xl border border-dashed border-slate-300 px-3 py-5 text-center text-sm text-slate-400">
                        Loading API definitions...
                    </div>
                </div>
            </section>

            <section class="card p-4 xl:col-span-8">
                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label class="form-label">Flow Name</label>
                        <input v-model="flowKey" type="text" class="input-field" placeholder="zabbix-inventory-collect" />
                        <p class="mt-1 text-xs text-slate-500">Label untuk mengidentifikasi flow ini.</p>
                    </div>
                    <div>
                        <label class="form-label">Data Expires In (minutes)</label>
                        <input v-model.number="ttlMinutes" type="number" min="5" max="240" class="input-field" />
                        <p class="mt-1 text-xs text-slate-500">Berapa lama hasil disimpan.</p>
                    </div>
                </div>

                <div
                    class="flow-canvas mt-4 rounded-2xl border border-dashed border-slate-300 p-4"
                    @dragover.prevent
                    @drop="onCanvasDrop"
                >
                    <div class="mb-2 flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-slate-700">Langkah-langkah Flow</h2>
                        <p class="text-xs text-slate-500">Drag kartu untuk ubah urutan. Drop API dari panel kiri untuk menambah langkah.</p>
                    </div>

                    <div class="mb-3 rounded-xl border border-slate-200 bg-white/80 p-3">
                        <div class="grid gap-2 md:grid-cols-3">
                            <div>
                                <label class="form-label">Pilih Langkah</label>
                                <select v-model="selectedStepUid" class="input-field">
                                    <option value="">Pilih langkah</option>
                                    <option v-for="step in steps" :key="step.uid" :value="step.uid">
                                        {{ step.key || 'Langkah tanpa nama' }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Template Cepat</label>
                                <select v-model="selectedSnippetId" class="input-field">
                                    <option v-for="snippet in stepSnippets" :key="snippet.id" :value="snippet.id">
                                        {{ snippet.label }}
                                    </option>
                                </select>
                            </div>
                            <div class="flex items-end">
                                <button class="btn-secondary w-full" :disabled="!selectedStepUid" @click="applySelectedSnippet">
                                    Terapkan Template
                                </button>
                            </div>
                        </div>
                        <p class="mt-2 text-xs text-slate-500">{{ selectedSnippetDescription }}</p>
                    </div>

                    <div v-if="steps.length === 0" class="rounded-xl border border-dashed border-slate-300 bg-white/70 px-4 py-8 text-center text-sm text-slate-400">
                        Belum ada langkah. Drag API dari panel kiri atau klik "Tambah Langkah" untuk mulai.
                    </div>

                    <div class="space-y-3">
                        <article
                            v-for="(step, index) in steps"
                            :key="step.uid"
                            class="step-card rounded-xl border p-3"
                            :class="getStepColor(index)"
                            draggable="true"
                            @dragstart="onStepDragStart($event, step.uid)"
                            @dragover.prevent
                            @drop="onStepDrop($event, step.uid)"
                        >
                            <div class="mb-3 flex flex-wrap items-center gap-2">
                                <span class="badge bg-slate-100 text-slate-600">Step {{ index + 1 }}</span>
                                <button class="btn-icon" title="Duplicate step" @click="duplicateStep(step.uid)">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75A2.25 2.25 0 0 1 11.25 10.5h8.25m0 0-2.25-2.25m2.25 2.25-2.25 2.25M9 12.75H5.25A2.25 2.25 0 0 0 3 15v3.75A2.25 2.25 0 0 0 5.25 21h8.25A2.25 2.25 0 0 0 15.75 18.75V15A2.25 2.25 0 0 0 13.5 12.75H9Z" />
                                    </svg>
                                </button>
                                <button class="btn-icon text-red-500 hover:bg-red-50" title="Remove step" @click="removeStep(step.uid)">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                    </svg>
                                </button>
                                <div class="ml-auto flex gap-2">
                                    <button 
                                        class="btn-secondary text-xs" 
                                        :disabled="testingStepUid === step.uid || !step.api_definition_id"
                                        @click="testStep(step.uid)"
                                    >
                                        <svg v-if="testingStepUid === step.uid" class="h-3 w-3 animate-spin" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        <svg v-else class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M19.8 15.3l-1.57.393A9.065 9.065 0 0112 15a9.065 9.065 0 00-6.23.693L5 14.5m14.8.8l1.402 1.402c1.232 1.232.65 3.318-1.067 3.611A48.309 48.309 0 0112 21c-2.773 0-5.491-.235-8.135-.687-1.718-.293-2.3-2.379-1.067-3.61L5 14.5" />
                                        </svg>
                                        {{ testingStepUid === step.uid ? 'Testing...' : 'Test Step' }}
                                    </button>
                                </div>
                            </div>

                            <div class="grid gap-3 md:grid-cols-2">
                                <div>
                                    <label class="form-label">Step Name</label>
                                    <input v-model="step.key" type="text" class="input-field" placeholder="get_hosts" />
                                    <p class="mt-1 text-xs text-slate-500">Nama unik untuk langkah ini (misal: get_hosts, get_items).</p>
                                </div>
                                <div>
                                    <label class="form-label">API Endpoint</label>
                                    <select v-model="step.api_definition_id" class="input-field">
                                        <option value="">Pilih API endpoint</option>
                                        <option v-for="definition in apiDefinitions" :key="definition.id" :value="definition.id">
                                            {{ definition.name }}
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label">Processing Mode</label>
                                    <select v-model="step.mode" class="input-field">
                                        <option value="single">Call Once — satu request</option>
                                        <option value="foreach">Loop — ulangi untuk setiap record</option>
                                    </select>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ step.mode === 'foreach' ? 'API dipanggil berulang, satu kali per record dari langkah sebelumnya.' : 'API dipanggil satu kali saja.' }}
                                    </p>
                                </div>
                                <label class="flex items-center gap-2 pt-8 text-sm text-slate-600">
                                    <input v-model="step.allow_inactive" type="checkbox" class="h-4 w-4 rounded accent-teal-700" />
                                    Izinkan API yang tidak aktif
                                </label>
                            </div>

                            <div v-if="step.mode === 'foreach'" class="mt-3 grid gap-3 md:grid-cols-3">
                                <div>
                                    <label class="form-label">Data Source</label>
                                    <input v-model="step.foreach" type="text" class="input-field" placeholder="steps.get_hosts.rows" />
                                    <p class="mt-1 text-xs text-slate-500">Dari mana data loop diambil (misal: steps.get_hosts.rows).</p>
                                </div>
                                <div>
                                    <label class="form-label">Current Item Name</label>
                                    <input v-model="step.item_var" type="text" class="input-field" placeholder="host" />
                                    <p class="mt-1 text-xs text-slate-500">Nama variabel untuk record saat ini (misal: host, item).</p>
                                </div>
                                <div>
                                    <label class="form-label">Item Identifier Field</label>
                                    <input v-model="step.item_ref_path" type="text" class="input-field" placeholder="hostid" />
                                    <p class="mt-1 text-xs text-slate-500">Field unik dari record (misal: hostid, itemid).</p>
                                </div>
                            </div>

                            <div class="mt-3">
                                <label class="form-label">Request Parameters</label>
                                <textarea
                                    v-model="step.parameters_json"
                                    rows="5"
                                    spellcheck="false"
                                    class="input-field font-mono text-xs"
                                    :placeholder="stepParamsPlaceholder"
                                ></textarea>
                                <p class="mt-1 text-xs text-slate-500">
                                    Gunakan <code class="rounded bg-slate-100 px-1 py-0.5 text-[10px]">{{ tplStepsHint }}</code> untuk ambil hasil langkah lain,
                                    atau <code class="rounded bg-slate-100 px-1 py-0.5 text-[10px]">{{ tplItemHint }}</code> untuk field dari record saat ini.
                                </p>
                            </div>

                            <!-- Test Result -->
                            <div v-if="stepTestResults[step.uid]" class="mt-3">
                                <div 
                                    class="rounded-lg border p-3"
                                    :class="stepTestResults[step.uid].ok ? 'border-green-200 bg-green-50' : 'border-red-200 bg-red-50'"
                                >
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-xs font-semibold" :class="stepTestResults[step.uid].ok ? 'text-green-700' : 'text-red-700'">
                                            {{ stepTestResults[step.uid].ok ? '✓ Test Berhasil' : '✗ Test Gagal' }}
                                        </span>
                                        <div class="flex items-center gap-2 text-xs text-slate-500">
                                            <span>{{ stepTestResults[step.uid].latency_ms }}ms</span>
                                            <span v-if="stepTestResults[step.uid].ok">
                                                {{ stepTestResults[step.uid].count }} rows
                                                <span v-if="stepTestResults[step.uid].iterations > 1">({{ stepTestResults[step.uid].iterations }} iterasi)</span>
                                            </span>
                                            <button class="text-slate-400 hover:text-slate-600" @click="delete stepTestResults[step.uid]">
                                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                    <p v-if="!stepTestResults[step.uid].ok" class="text-xs text-red-600 mb-2">{{ stepTestResults[step.uid].error }}</p>
                                    <details v-if="stepTestResults[step.uid].ok && stepTestResults[step.uid].rows?.length" class="text-xs">
                                        <summary class="cursor-pointer text-slate-600 hover:text-slate-800">Lihat Data ({{ stepTestResults[step.uid].rows.length }} rows)</summary>
                                        <pre class="mt-2 max-h-48 overflow-auto rounded bg-white/80 p-2 text-[10px] text-slate-700">{{ JSON.stringify(stepTestResults[step.uid].rows.slice(0, 5), null, 2) }}</pre>
                                        <p v-if="stepTestResults[step.uid].rows.length > 5" class="mt-1 text-[10px] text-slate-400">... dan {{ stepTestResults[step.uid].rows.length - 5 }} rows lainnya</p>
                                    </details>
                                </div>
                            </div>
                        </article>
                    </div>
                </div>
            </section>
        </div>

        <section class="card p-4">
            <div class="mb-2 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-700">Request Preview</h2>
                <button class="btn-secondary" @click="copyPayload">Copy JSON</button>
            </div>
            <pre class="max-h-[340px] overflow-auto rounded-xl bg-slate-950/95 p-4 text-xs text-slate-100">{{ payloadPreview }}</pre>
        </section>

        <section v-if="runResult" class="card p-4">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="text-sm font-semibold text-slate-700">Hasil Eksekusi Terakhir</h2>
                    <p class="mt-1 text-xs text-slate-500">Run ID: {{ runResult.id }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="badge" :class="statusBadgeClass(runResult.status)">{{ runResult.status }}</span>
                    <button class="btn-secondary" @click="refreshRun">Refresh</button>
                    <button class="btn-secondary" @click="loadRunSnapshots">Lihat Hasil Data</button>
                    <button class="btn-secondary" @click="deleteRun">Hapus</button>
                </div>
            </div>

            <p v-if="runResult.error_message" class="mt-3 rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                {{ runResult.error_message }}
            </p>

            <div class="mt-3 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="summary in runSummaries"
                    :key="summary.key"
                    class="rounded-xl border border-slate-200 bg-white p-3"
                >
                    <p class="text-xs text-slate-500">Step</p>
                    <p class="text-sm font-semibold text-slate-700">{{ summary.key }}</p>
                    <p class="mt-1 text-xs text-slate-500">Rows: {{ summary.count ?? '-' }} | Iterations: {{ summary.iterations ?? 1 }}</p>
                    <p class="mt-1 text-xs text-slate-500">Snapshots: {{ snapshotsByKey[summary.key]?.count ?? '-' }}</p>
                </article>
            </div>

            <div v-if="snapshotPreview" class="mt-4">
                <h3 class="mb-2 text-sm font-semibold text-slate-700">Snapshot Preview ({{ snapshotPreview.key }})</h3>
                <pre class="max-h-[280px] overflow-auto rounded-xl bg-slate-900 p-4 text-xs text-slate-100">{{ JSON.stringify(snapshotPreview.payload, null, 2) }}</pre>
            </div>
        </section>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import api from '@/services/api'

const FLOW_DRAFT_STORAGE_KEY = 'iregen.flow.orchestration.draft.v1'
const FLOW_TEMPLATE_BUILDER_HANDOFF_KEY = 'iregen.flow.template.builder.handoff.v1'
const FLOW_TEMPLATES_STORAGE_KEY_LEGACY = 'iregen.flow.orchestration.templates.v1'
const FLOW_TEMPLATES_MIGRATED_ONCE_KEY = 'iregen.flow.orchestration.templates.migrated-once.v1'
let autosaveTimer = null

const stepSnippets = [
    {
        id: 'single-call',
        label: 'Call Once',
        description: 'Panggil API satu kali dengan parameter statis atau dari langkah sebelumnya.',
        mode: 'single',
        parameters: {
            output: ['extend'],
            sortfield: 'name',
        },
    },
    {
        id: 'loop-from-previous',
        label: 'Loop dari Langkah Sebelumnya',
        description: 'Ulangi API call untuk setiap record dari hasil langkah sebelumnya. Contoh: untuk setiap host, ambil item-nya.',
        mode: 'foreach',
        foreach: 'steps.get_hosts.rows',
        item_var: 'host',
        item_ref_path: 'hostid',
        parameters: {
            hostids: '{{ host.hostid }}',
            output: ['extend'],
        },
    },
    {
        id: 'aggregate-results',
        label: 'Kumpulkan Hasil',
        description: 'Kirim semua hasil dari langkah sebelumnya ke satu API untuk diproses atau digabung.',
        mode: 'single',
        parameters: {
            records: '{{ steps.get_items.rows }}',
        },
    },
]

const stepParamsPlaceholder = '{"hostids":"{{ host.hostid }}","output":["itemid","name"]}'
const tplStepsHint = '{{ steps.nama_step.rows }}'
const tplItemHint = '{{ host.hostid }}'

// Warna kalem untuk setiap step card (soft pastel colors)
const stepColors = [
    'bg-blue-50 border-blue-200',
    'bg-green-50 border-green-200',
    'bg-purple-50 border-purple-200',
    'bg-orange-50 border-orange-200',
    'bg-pink-50 border-pink-200',
    'bg-teal-50 border-teal-200',
    'bg-indigo-50 border-indigo-200',
    'bg-yellow-50 border-yellow-200',
]

function getStepColor(index) {
    return stepColors[index % stepColors.length]
}

const loadingDefinitions = ref(false)
const running = ref(false)
const errorMessage = ref('')

const definitionSearch = ref('')
const apiDefinitions = ref([])

const flowKey = ref('generic-data-pipeline')
const ttlMinutes = ref(30)

const steps = ref([])
const runResult = ref(null)
const snapshotsByKey = ref({})
const importFileInput = ref(null)
const selectedStepUid = ref('')
const selectedSnippetId = ref(stepSnippets[0].id)
const draftSavedAt = ref('')
const savedFlows = ref([])
const selectedSavedFlowId = ref('')
const templatesLoading = ref(false)
const hasLegacyTemplates = ref(false)
const migrationMessage = ref('')

// Test step functionality
const testingStepUid = ref('')
const stepTestResults = ref({})

function uid() {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID()
    }

    return `${Date.now()}_${Math.random().toString(16).slice(2)}`
}

function createStep(definitionId = '') {
    const index = steps.value.length + 1

    return {
        uid: uid(),
        key: `step_${index}`,
        api_definition_id: definitionId,
        mode: 'single',
        foreach: '',
        item_var: 'item',
        item_ref_path: 'id',
        allow_inactive: false,
        parameters_json: '{\n  \n}',
    }
}

const filteredDefinitions = computed(() => {
    const term = definitionSearch.value.trim().toLowerCase()

    if (! term) {
        return apiDefinitions.value
    }

    return apiDefinitions.value.filter((definition) => {
        const haystack = [definition.name, definition.endpoint, definition.method]
            .filter(Boolean)
            .join(' ')
            .toLowerCase()
        return haystack.includes(term)
    })
})

const runSummaries = computed(() => {
    const summary = runResult.value?.summary_payload
    if (! summary || ! Array.isArray(summary.steps)) {
        return []
    }

    return summary.steps
})

const duplicateStepKeys = computed(() => {
    const countByKey = {}

    steps.value.forEach((step) => {
        const key = String(step.key ?? '').trim()
        if (! key) {
            return
        }

        countByKey[key] = (countByKey[key] ?? 0) + 1
    })

    return Object.entries(countByKey)
        .filter(([, count]) => count > 1)
        .map(([key]) => key)
})

const selectedSnippetDescription = computed(() => {
    const selected = stepSnippets.find((snippet) => snippet.id === selectedSnippetId.value)
    return selected?.description ?? ''
})

const snapshotPreview = computed(() => {
    const keys = Object.keys(snapshotsByKey.value)
    if (keys.length === 0) {
        return null
    }

    const firstKey = keys[0]
    const firstSnapshot = snapshotsByKey.value[firstKey]?.first ?? null

    if (! firstSnapshot) {
        return null
    }

    return {
        key: firstKey,
        payload: firstSnapshot,
    }
})

const payloadPreview = computed(() => {
    try {
        return JSON.stringify(buildPayload(), null, 2)
    } catch (error) {
        return `Payload error: ${error.message}`
    }
})

function parseJsonObject(raw, label) {
    const trimmed = (raw ?? '').trim()
    if (! trimmed) {
        return {}
    }

    let parsed
    try {
        parsed = JSON.parse(trimmed)
    } catch {
        throw new Error(`${label} must be valid JSON.`)
    }

    if (parsed === null || Array.isArray(parsed) || typeof parsed !== 'object') {
        throw new Error(`${label} must be a JSON object.`)
    }

    return parsed
}

function buildPayload() {
    const normalizedFlowKey = flowKey.value.trim() || 'generic-orchestration'
    const ttl = Number.isFinite(Number(ttlMinutes.value)) ? Number(ttlMinutes.value) : 30

    const payload = {
        flow_key: normalizedFlowKey,
        ttl_minutes: Math.max(5, Math.min(240, Math.round(ttl))),
        steps: [],
    }

    if (steps.value.length === 0) {
        throw new Error('Minimal satu langkah diperlukan.')
    }

    const usedKeys = new Set()

    steps.value.forEach((step, index) => {
        const stepPayload = buildStepPayload(step, index)
        const key = stepPayload.key
        
        if (usedKeys.has(key)) {
            throw new Error(`Step key "${key}" is duplicated. Step keys must be unique.`)
        }
        usedKeys.add(key)

        payload.steps.push(stepPayload)
    })

    return payload
}

function buildStepPayload(step, index) {
    const key = String(step.key ?? '').trim()
    const apiDefinitionId = String(step.api_definition_id ?? '').trim()

    if (!key) {
        throw new Error(`Step ${index + 1} must have a key.`)
    }

    if (!apiDefinitionId) {
        throw new Error(`Step ${index + 1} must select an API definition.`)
    }

    const stepPayload = {
        key,
        api_definition_id: apiDefinitionId,
        parameters: parseJsonObject(step.parameters_json, `Step ${index + 1} Parameters JSON`),
    }

    if (step.mode === 'foreach') {
        const foreachPath = String(step.foreach ?? '').trim()
        if (!foreachPath) {
            throw new Error(`Step ${index + 1} foreach path is required.`)
        }

        stepPayload.foreach = foreachPath

        const itemVar = String(step.item_var ?? '').trim()
        if (itemVar) {
            stepPayload.item_var = itemVar
        }

        const itemRefPath = String(step.item_ref_path ?? '').trim()
        if (itemRefPath) {
            stepPayload.item_ref_path = itemRefPath
        }
    }

    if (step.allow_inactive) {
        stepPayload.allow_inactive = true
    }

    return stepPayload
}

async function fetchDefinitions() {
    loadingDefinitions.value = true

    try {
        const { data } = await api.get('/api-definitions', { params: { per_page: 300 } })
        const raw = Array.isArray(data?.data) ? data.data : (Array.isArray(data) ? data : [])
        apiDefinitions.value = raw
    } catch (error) {
        errorMessage.value = error.response?.data?.message ?? 'Failed to load API definitions.'
    } finally {
        loadingDefinitions.value = false
    }
}

function addBlankStep() {
    steps.value.push(createStep())
    selectFirstStepIfMissing()
}

function addStepFromDefinition(definitionId) {
    steps.value.push(createStep(definitionId))
    selectFirstStepIfMissing()
}

function removeStep(uidToRemove) {
    steps.value = steps.value.filter((step) => step.uid !== uidToRemove)
    selectFirstStepIfMissing()
}

function duplicateStep(uidToDuplicate) {
    const step = steps.value.find((item) => item.uid === uidToDuplicate)
    if (! step) {
        return
    }

    const duplicated = {
        ...step,
        uid: uid(),
        key: `${step.key}_copy`,
    }

    steps.value.push(duplicated)
    selectFirstStepIfMissing()
}

async function copyPayload() {
    try {
        const payload = buildPayload()
        await navigator.clipboard.writeText(JSON.stringify(payload, null, 2))
    } catch {
        errorMessage.value = 'Unable to copy payload to clipboard.'
    }
}

function normalizeImportedStep(step, index) {
    const rawParameters = step?.parameters
    const parameters = rawParameters && typeof rawParameters === 'object' && ! Array.isArray(rawParameters)
        ? rawParameters
        : {}

    const foreachPath = String(step?.foreach ?? '').trim()

    return {
        uid: uid(),
        key: String(step?.key ?? `step_${index + 1}`).trim() || `step_${index + 1}`,
        api_definition_id: String(step?.api_definition_id ?? '').trim(),
        mode: foreachPath ? 'foreach' : 'single',
        foreach: foreachPath,
        item_var: String(step?.item_var ?? 'item').trim() || 'item',
        item_ref_path: String(step?.item_ref_path ?? 'id').trim() || 'id',
        allow_inactive: Boolean(step?.allow_inactive),
        parameters_json: JSON.stringify(parameters, null, 2),
    }
}

function loadFlowFromPayload(payload) {
    if (! payload || typeof payload !== 'object' || Array.isArray(payload)) {
        throw new Error('Imported file must be a JSON object.')
    }

    if (! Array.isArray(payload.steps) || payload.steps.length === 0) {
        throw new Error('Imported flow must include a non-empty steps array.')
    }

    flowKey.value = String(payload.flow_key ?? 'generic-orchestration').trim() || 'generic-orchestration'
    ttlMinutes.value = Math.max(5, Math.min(240, Number(payload.ttl_minutes) || 30))
    steps.value = payload.steps.map((step, index) => normalizeImportedStep(step, index))
    selectFirstStepIfMissing()
}

function triggerImportFlow() {
    importFileInput.value?.click()
}

async function onImportFileChange(event) {
    const input = event.target
    const file = input?.files?.[0]

    if (! file) {
        return
    }

    try {
        const text = await file.text()
        const parsed = JSON.parse(text)
        loadFlowFromPayload(parsed)
        errorMessage.value = ''
    } catch (error) {
        errorMessage.value = error instanceof Error ? error.message : 'Failed to import flow JSON.'
    } finally {
        if (input) {
            input.value = ''
        }
    }
}

async function exportFlowJson() {
    let payload

    try {
        payload = buildPayload()
    } catch (error) {
        errorMessage.value = error instanceof Error ? error.message : 'Flow payload is invalid.'
        return
    }

    const blob = new Blob([JSON.stringify(payload, null, 2)], { type: 'application/json' })
    const objectUrl = URL.createObjectURL(blob)
    const fileNameBase = (payload.flow_key || 'flow-orchestration').toString().replace(/[^a-zA-Z0-9_-]+/g, '-')

    const anchor = document.createElement('a')
    anchor.href = objectUrl
    anchor.download = `${fileNameBase}.json`
    document.body.appendChild(anchor)
    anchor.click()
    document.body.removeChild(anchor)
    URL.revokeObjectURL(objectUrl)
}

function applySelectedSnippet() {
    const step = steps.value.find((item) => item.uid === selectedStepUid.value)
    const snippet = stepSnippets.find((item) => item.id === selectedSnippetId.value)

    if (! step || ! snippet) {
        return
    }

    step.mode = snippet.mode
    step.parameters_json = JSON.stringify(snippet.parameters, null, 2)

    if (snippet.mode === 'foreach') {
        step.foreach = snippet.foreach ?? 'steps.source_a.rows'
        step.item_var = snippet.item_var ?? 'item'
        step.item_ref_path = snippet.item_ref_path ?? 'id'
    } else {
        step.foreach = ''
    }
}

function selectFirstStepIfMissing() {
    const selectedExists = steps.value.some((step) => step.uid === selectedStepUid.value)

    if (selectedExists) {
        return
    }

    selectedStepUid.value = steps.value[0]?.uid ?? ''
}

function toDraftPayload() {
    return {
        flow_key: flowKey.value,
        ttl_minutes: ttlMinutes.value,
        selected_step_uid: selectedStepUid.value,
        steps: steps.value.map((step) => ({
            key: step.key,
            api_definition_id: step.api_definition_id,
            mode: step.mode,
            foreach: step.foreach,
            item_var: step.item_var,
            item_ref_path: step.item_ref_path,
            allow_inactive: step.allow_inactive,
            parameters_json: step.parameters_json,
        })),
    }
}

async function refreshSavedFlowTemplates() {
    templatesLoading.value = true

    try {
        const { data } = await api.get('/flows/templates', { params: { per_page: 200 } })
        const entries = Array.isArray(data?.data) ? data.data : []
        savedFlows.value = entries

        const selectedExists = entries.some((entry) => entry.id === selectedSavedFlowId.value)
        if (! selectedExists) {
            selectedSavedFlowId.value = entries[0]?.id ?? ''
        }
    } catch (error) {
        errorMessage.value = error.response?.data?.message ?? 'Failed to load saved flow templates.'
    } finally {
        templatesLoading.value = false
    }
}

function readLegacyFlowTemplates() {
    try {
        const raw = localStorage.getItem(FLOW_TEMPLATES_STORAGE_KEY_LEGACY)
        if (! raw) {
            return []
        }

        const parsed = JSON.parse(raw)
        if (! Array.isArray(parsed)) {
            return []
        }

        return parsed.filter((entry) => {
            const payload = entry?.payload
            return Boolean(entry && typeof entry === 'object' && payload && typeof payload === 'object' && ! Array.isArray(payload))
        })
    } catch {
        return []
    }
}

function writeLegacyFlowTemplates(entries) {
    try {
        localStorage.setItem(FLOW_TEMPLATES_STORAGE_KEY_LEGACY, JSON.stringify(entries))
    } catch {
        // Ignore storage write errors to keep migration action non-blocking.
    }
}

function refreshLegacyTemplateFlag() {
    try {
        if (localStorage.getItem(FLOW_TEMPLATES_MIGRATED_ONCE_KEY) === '1') {
            hasLegacyTemplates.value = false
            return
        }
    } catch {
        hasLegacyTemplates.value = false
        return
    }

    hasLegacyTemplates.value = readLegacyFlowTemplates().length > 0
}

async function migrateOneLegacyTemplateForTest() {
    const legacyEntries = readLegacyFlowTemplates()
    if (legacyEntries.length === 0) {
        hasLegacyTemplates.value = false
        errorMessage.value = 'No legacy local templates found to migrate.'
        return
    }

    const candidate = legacyEntries[0]
    const payload = candidate?.payload

    if (! payload || typeof payload !== 'object' || Array.isArray(payload) || ! Array.isArray(payload.steps) || payload.steps.length === 0) {
        legacyEntries.splice(0, 1)
        writeLegacyFlowTemplates(legacyEntries)
        refreshLegacyTemplateFlag()
        errorMessage.value = 'First legacy template is invalid and was skipped.'
        return
    }

    const baseName = String(candidate?.name ?? payload.flow_key ?? 'legacy-template').trim() || 'legacy-template'
    const conflict = savedFlows.value.some((entry) => String(entry?.name ?? '').toLowerCase() === baseName.toLowerCase())
    const templateName = conflict ? `${baseName}-legacy-${Date.now()}` : baseName

    try {
        const { data } = await api.post('/flows/templates', {
            name: templateName,
            flow_key: String(payload.flow_key ?? 'generic-orchestration').trim() || 'generic-orchestration',
            template_payload: payload,
        })

        legacyEntries.splice(0, 1)
        writeLegacyFlowTemplates(legacyEntries)

        if (legacyEntries.length === 0) {
            localStorage.setItem(FLOW_TEMPLATES_MIGRATED_ONCE_KEY, '1')
        }

        await refreshSavedFlowTemplates()
        selectedSavedFlowId.value = data?.id ?? selectedSavedFlowId.value
        refreshLegacyTemplateFlag()

        migrationMessage.value = `Migrated 1 legacy template to DB: ${templateName}`
        errorMessage.value = ''
    } catch (error) {
        errorMessage.value = error.response?.data?.message ?? 'Failed to migrate legacy template to DB.'
    }
}

async function saveFlowTemplate() {
    let payload
    try {
        payload = buildPayload()
    } catch (error) {
        errorMessage.value = error instanceof Error ? error.message : 'Flow payload is invalid.'
        return
    }

    const defaultName = flowKey.value.trim() || 'flow-template'
    const name = window.prompt('Save flow template as:', defaultName)

    if (name === null) {
        return
    }

    const normalizedName = name.trim()
    if (! normalizedName) {
        errorMessage.value = 'Template name is required.'
        return
    }

    const existing = savedFlows.value.find((entry) => String(entry.name ?? '').toLowerCase() === normalizedName.toLowerCase())
    const body = {
        name: normalizedName,
        flow_key: payload.flow_key,
        template_payload: payload,
    }

    try {
        let response

        if (existing?.id) {
            response = await api.put(`/flows/templates/${existing.id}`, body)
        } else {
            response = await api.post('/flows/templates', body)
        }

        await refreshSavedFlowTemplates()
        selectedSavedFlowId.value = response?.data?.id ?? selectedSavedFlowId.value
        errorMessage.value = ''
    } catch (error) {
        errorMessage.value = error.response?.data?.message ?? 'Failed to save flow template.'
    }
}

async function loadSavedFlowTemplate() {
    if (! selectedSavedFlowId.value) {
        return
    }

    try {
        const { data } = await api.get(`/flows/templates/${selectedSavedFlowId.value}`)
        const payload = data?.template_payload

        if (! payload || typeof payload !== 'object') {
            errorMessage.value = 'Saved template payload is invalid.'
            return
        }

        loadFlowFromPayload(payload)
        errorMessage.value = ''
    } catch (error) {
        errorMessage.value = error.response?.data?.message ?? 'Failed to load saved template.'
    }
}

async function deleteSavedFlowTemplate() {
    if (! selectedSavedFlowId.value) {
        return
    }

    const entry = savedFlows.value.find((item) => item.id === selectedSavedFlowId.value)
    if (! entry) {
        return
    }

    const confirmed = window.confirm(`Delete saved flow template "${entry.name}"?`)
    if (! confirmed) {
        return
    }

    try {
        await api.delete(`/flows/templates/${selectedSavedFlowId.value}`)
        await refreshSavedFlowTemplates()
        errorMessage.value = ''
    } catch (error) {
        errorMessage.value = error.response?.data?.message ?? 'Failed to delete saved template.'
    }
}

function saveDraftToStorage() {
    try {
        localStorage.setItem(FLOW_DRAFT_STORAGE_KEY, JSON.stringify(toDraftPayload()))
        draftSavedAt.value = new Date().toLocaleTimeString()
    } catch {
        // Ignore storage errors to avoid interrupting workflow.
    }
}

function queueDraftSave() {
    if (autosaveTimer !== null) {
        clearTimeout(autosaveTimer)
    }

    autosaveTimer = setTimeout(() => {
        saveDraftToStorage()
    }, 350)
}

function loadDraftFromStorage() {
    try {
        const raw = localStorage.getItem(FLOW_DRAFT_STORAGE_KEY)
        if (! raw) {
            return false
        }

        const payload = JSON.parse(raw)
        if (! payload || typeof payload !== 'object') {
            return false
        }

        flowKey.value = String(payload.flow_key ?? 'generic-orchestration').trim() || 'generic-orchestration'
        ttlMinutes.value = Math.max(5, Math.min(240, Number(payload.ttl_minutes) || 30))

        const draftSteps = Array.isArray(payload.steps) ? payload.steps : []
        steps.value = draftSteps.map((step, index) => ({
            uid: uid(),
            key: String(step?.key ?? `step_${index + 1}`).trim() || `step_${index + 1}`,
            api_definition_id: String(step?.api_definition_id ?? '').trim(),
            mode: step?.mode === 'foreach' ? 'foreach' : 'single',
            foreach: String(step?.foreach ?? '').trim(),
            item_var: String(step?.item_var ?? 'item').trim() || 'item',
            item_ref_path: String(step?.item_ref_path ?? 'id').trim() || 'id',
            allow_inactive: Boolean(step?.allow_inactive),
            parameters_json: String(step?.parameters_json ?? '{\n  \n}'),
        }))

        selectedStepUid.value = String(payload.selected_step_uid ?? '').trim()
        selectFirstStepIfMissing()
        draftSavedAt.value = new Date().toLocaleTimeString()

        return steps.value.length > 0
    } catch {
        return false
    }
}

function loadDraft() {
    const loaded = loadDraftFromStorage()
    if (! loaded) {
        errorMessage.value = 'No saved draft found.'
    } else {
        errorMessage.value = ''
    }
}

function loadTemplateHandoffFromList() {
    try {
        const raw = sessionStorage.getItem(FLOW_TEMPLATE_BUILDER_HANDOFF_KEY)
        if (! raw) {
            return false
        }

        const payload = JSON.parse(raw)
        if (! payload || typeof payload !== 'object' || ! Array.isArray(payload.steps) || payload.steps.length === 0) {
            sessionStorage.removeItem(FLOW_TEMPLATE_BUILDER_HANDOFF_KEY)
            return false
        }

        loadFlowFromPayload(payload)
        sessionStorage.removeItem(FLOW_TEMPLATE_BUILDER_HANDOFF_KEY)
        return true
    } catch {
        sessionStorage.removeItem(FLOW_TEMPLATE_BUILDER_HANDOFF_KEY)
        return false
    }
}

function resetDraft() {
    try {
        localStorage.removeItem(FLOW_DRAFT_STORAGE_KEY)
    } catch {
        // Ignore storage errors to keep reset action non-blocking.
    }

    draftSavedAt.value = ''
    loadExampleFlow()
    errorMessage.value = ''
}

function loadExampleFlow() {
    const first = apiDefinitions.value[0]?.id ?? ''
    const second = apiDefinitions.value[1]?.id ?? first
    const third = apiDefinitions.value[2]?.id ?? second

    flowKey.value = 'zabbix-inventory-collect'
    ttlMinutes.value = 45

    steps.value = [
        {
            uid: uid(),
            key: 'get_hosts',
            api_definition_id: first,
            mode: 'single',
            foreach: '',
            item_var: 'item',
            item_ref_path: 'id',
            allow_inactive: false,
            parameters_json: `{
  "output": ["hostid", "host", "name"],
  "sortfield": "name"
}`,
        },
        {
            uid: uid(),
            key: 'get_items',
            api_definition_id: second,
            mode: 'foreach',
            foreach: 'steps.get_hosts.rows',
            item_var: 'host',
            item_ref_path: 'hostid',
            allow_inactive: false,
            parameters_json: `{
  "hostids": "{{ host.hostid }}",
  "output": ["itemid", "name", "lastvalue"]
}`,
        },
        {
            uid: uid(),
            key: 'get_graphs',
            api_definition_id: third,
            mode: 'foreach',
            foreach: 'steps.get_items.rows',
            item_var: 'item',
            item_ref_path: 'itemid',
            allow_inactive: false,
            parameters_json: `{
  "itemids": "{{ item.itemid }}",
  "output": ["graphid", "name"]
}`,
        },
    ]

    selectFirstStepIfMissing()
}

async function runFlow() {
    errorMessage.value = ''
    snapshotsByKey.value = {}

    let payload
    try {
        payload = buildPayload()
    } catch (error) {
        errorMessage.value = error.message
        return
    }

    running.value = true

    try {
        const { data } = await api.post('/flows/orchestrations/run', payload)
        runResult.value = data
        await loadRunSnapshots()
    } catch (error) {
        errorMessage.value = error.response?.data?.message ?? 'Failed to run flow.'
    } finally {
        running.value = false
    }
}

async function testStep(stepUid) {
    const step = steps.value.find((s) => s.uid === stepUid)
    if (!step) {
        return
    }

    const stepIndex = steps.value.findIndex((s) => s.uid === stepUid)
    
    // Build step payload
    let stepPayload
    try {
        stepPayload = buildStepPayload(step, stepIndex)
    } catch (error) {
        errorMessage.value = error.message
        return
    }

    // Collect context from previous steps
    const previousSteps = {}
    for (let i = 0; i < stepIndex; i++) {
        const prevStep = steps.value[i]
        if (stepTestResults.value[prevStep.uid]?.ok) {
            previousSteps[prevStep.key] = {
                rows: stepTestResults.value[prevStep.uid].rows,
                count: stepTestResults.value[prevStep.uid].count,
            }
        }
    }

    testingStepUid.value = stepUid

    try {
        const { data } = await api.post('/flows/orchestrations/test-step', {
            step: stepPayload,
            context_input: {},
            previous_steps: previousSteps,
        })
        
        stepTestResults.value[stepUid] = data
    } catch (error) {
        stepTestResults.value[stepUid] = {
            ok: false,
            error: error.response?.data?.message ?? 'Failed to test step.',
            latency_ms: 0,
        }
    } finally {
        testingStepUid.value = ''
    }
}

async function refreshRun() {
    if (! runResult.value?.id) {
        return
    }

    try {
        const { data } = await api.get(`/flows/runs/${runResult.value.id}`)
        runResult.value = data
    } catch (error) {
        errorMessage.value = error.response?.data?.message ?? 'Failed to refresh run.'
    }
}

async function loadRunSnapshots() {
    if (! runResult.value?.id) {
        return
    }

    const keys = runSummaries.value.map((step) => step.key).filter(Boolean)
    if (keys.length === 0) {
        return
    }

    const map = {}

    for (const key of keys) {
        try {
            const { data } = await api.get(`/flows/runs/${runResult.value.id}/temp`, { params: { key } })
            const snapshots = Array.isArray(data?.data) ? data.data : []
            map[key] = {
                count: Number(data?.count ?? snapshots.length),
                first: snapshots[0]?.payload ?? null,
            }
        } catch {
            map[key] = { count: 0, first: null }
        }
    }

    snapshotsByKey.value = map
}

async function deleteRun() {
    if (! runResult.value?.id) {
        return
    }

    try {
        await api.delete(`/flows/runs/${runResult.value.id}`)
        runResult.value = null
        snapshotsByKey.value = {}
    } catch (error) {
        errorMessage.value = error.response?.data?.message ?? 'Failed to delete run.'
    }
}

function statusBadgeClass(status) {
    if (status === 'completed') {
        return 'bg-green-100 text-green-700'
    }

    if (status === 'failed') {
        return 'bg-red-100 text-red-700'
    }

    return 'bg-slate-100 text-slate-600'
}

function readDragData(event) {
    const raw = event.dataTransfer?.getData('application/json')
    if (! raw) {
        return null
    }

    try {
        return JSON.parse(raw)
    } catch {
        return null
    }
}

function onDefinitionDragStart(event, definitionId) {
    event.dataTransfer.effectAllowed = 'copy'
    event.dataTransfer.setData('application/json', JSON.stringify({ type: 'definition', definitionId }))
}

function onStepDragStart(event, stepUid) {
    event.dataTransfer.effectAllowed = 'move'
    event.dataTransfer.setData('application/json', JSON.stringify({ type: 'step', stepUid }))
}

function onCanvasDrop(event) {
    const payload = readDragData(event)
    if (! payload) {
        return
    }

    if (payload.type === 'definition' && payload.definitionId) {
        addStepFromDefinition(payload.definitionId)
        return
    }

    if (payload.type === 'step' && payload.stepUid) {
        const index = steps.value.findIndex((step) => step.uid === payload.stepUid)
        if (index < 0) {
            return
        }

        const [moved] = steps.value.splice(index, 1)
        steps.value.push(moved)
    }
}

function onStepDrop(event, targetUid) {
    const payload = readDragData(event)
    if (! payload) {
        return
    }

    if (payload.type === 'definition' && payload.definitionId) {
        const target = steps.value.find((step) => step.uid === targetUid)
        if (target) {
            target.api_definition_id = payload.definitionId
        }
        return
    }

    if (payload.type !== 'step' || ! payload.stepUid || payload.stepUid === targetUid) {
        return
    }

    const from = steps.value.findIndex((step) => step.uid === payload.stepUid)
    const to = steps.value.findIndex((step) => step.uid === targetUid)

    if (from < 0 || to < 0) {
        return
    }

    const [moved] = steps.value.splice(from, 1)
    steps.value.splice(to, 0, moved)
}

onMounted(async () => {
    await fetchDefinitions()
    await refreshSavedFlowTemplates()
    refreshLegacyTemplateFlag()

    const hasHandoff = loadTemplateHandoffFromList()
    if (hasHandoff) {
        return
    }

    const hasDraft = loadDraftFromStorage()
    if (! hasDraft) {
        loadExampleFlow()
    }
})

watch(flowKey, queueDraftSave)
watch(ttlMinutes, queueDraftSave)
watch(steps, queueDraftSave, { deep: true })

onBeforeUnmount(() => {
    if (autosaveTimer !== null) {
        clearTimeout(autosaveTimer)
    }
})
</script>

<style scoped>
.flow-canvas {
    background: linear-gradient(150deg, rgba(255, 255, 255, 0.84), rgba(244, 251, 255, 0.72));
}

.definition-tile,
.step-card {
    transition: all 0.2s ease;
}

.definition-tile:hover,
.step-card:hover {
    border-color: rgba(15, 118, 110, 0.45);
    box-shadow: 0 8px 16px rgba(15, 118, 110, 0.1);
}
</style>
