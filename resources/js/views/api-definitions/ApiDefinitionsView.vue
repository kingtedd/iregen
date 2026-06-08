<template>
    <div class="space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold text-gray-800">API Definitions</h1>
                <p class="text-gray-500 text-sm mt-0.5">Configure and test external API endpoints</p>
            </div>
            <button @click="openCreate" class="btn-primary">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Add API
            </button>
        </div>

        <div v-if="loading" class="text-center text-gray-400 py-12">Loading...</div>

        <div v-else class="bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-gray-500 text-xs uppercase tracking-wide border-b border-gray-200 bg-gray-50">
                        <th class="px-5 py-3 text-left font-semibold">Name</th>
                        <th class="px-5 py-3 text-left font-semibold">Method</th>
                        <th class="px-5 py-3 text-left font-semibold">Endpoint</th>
                        <th class="px-5 py-3 text-left font-semibold">Auth</th>
                        <th class="px-5 py-3 text-left font-semibold">Status</th>
                        <th class="px-5 py-3 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-if="!defs.length">
                        <td colspan="6" class="px-5 py-8 text-center text-gray-400">No API definitions</td>
                    </tr>
                    <tr v-for="def in defs" :key="def.id" class="hover:bg-gray-50 transition-colors">
                        <td class="px-5 py-3.5 text-gray-800 font-medium">{{ def.name }}</td>
                        <td class="px-5 py-3.5">
                            <span :class="methodColor(def.method)" class="badge font-mono text-xs">{{ def.method }}</span>
                        </td>
                        <td class="px-5 py-3.5 text-gray-500 font-mono text-xs max-w-xs truncate">{{ def.endpoint }}</td>
                        <td class="px-5 py-3.5 text-gray-500 capitalize">{{ def.auth_type }}</td>
                        <td class="px-5 py-3.5">
                            <span :class="def.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'" class="badge text-xs">
                                {{ def.is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <button @click="testDef(def)" :disabled="testingId === def.id" class="btn-icon text-green-600 hover:bg-green-50 disabled:opacity-50" title="Test">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.347a1.125 1.125 0 0 1 0 1.972l-11.54 6.347a1.125 1.125 0 0 1-1.667-.986V5.653Z" /></svg>
                                </button>
                                <button @click="openEdit(def)" class="btn-icon" title="Edit">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" /></svg>
                                </button>
                                <button @click="confirmDelete(def)" class="btn-icon text-red-400 hover:bg-red-50" title="Delete">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Test Result Modal -->
        <div v-if="testResult || testingId" class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
            <div :class="[
                'bg-white rounded-lg shadow-xl border-2 w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden',
                !testResult ? 'border-blue-200' : testResult.ok ? 'border-green-200' : 'border-red-200'
            ]">
                <!-- Header -->
                <div :class="[
                    'px-6 py-4 border-b',
                    !testResult ? 'bg-blue-50 border-blue-200' : testResult.ok ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200'
                ]">
                    <div class="flex items-center gap-3">
                        <!-- Loading spinner -->
                        <div v-if="!testResult" class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center">
                            <svg class="w-6 h-6 animate-spin text-blue-600" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                        <!-- Result icon -->
                        <div v-else :class="[
                            'w-10 h-10 rounded-full flex items-center justify-center text-xl font-bold',
                            testResult.ok ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'
                        ]">
                            {{ testResult.ok ? '✓' : '✗' }}
                        </div>
                        <div>
                            <h3 :class="[
                                'text-lg font-semibold',
                                !testResult ? 'text-blue-700' : testResult.ok ? 'text-green-700' : 'text-red-700'
                            ]">
                                {{ !testResult ? 'Testing API...' : testResult.ok ? 'Test Successful' : 'Test Failed' }}
                            </h3>
                            <p class="text-sm text-gray-600">{{ testResult?.name || testingDefName }}</p>
                        </div>
                    </div>
                </div>

                <!-- Body - Scrollable -->
                <div class="px-6 py-4 space-y-4 overflow-y-auto flex-1">
                    <!-- Loading State -->
                    <div v-if="!testResult" class="flex flex-col items-center justify-center py-12 space-y-4">
                        <div class="w-16 h-16 rounded-full bg-blue-50 flex items-center justify-center">
                            <svg class="w-10 h-10 animate-spin text-blue-500" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                        <div class="text-center">
                            <p class="text-gray-600 font-medium">Sending request...</p>
                            <p class="text-gray-400 text-sm mt-1">Please wait while we test the API endpoint</p>
                        </div>
                    </div>

                    <!-- Result State -->
                    <template v-else>
                        <!-- Status Info -->
                        <div class="flex items-center gap-4 text-sm">
                            <div>
                                <p class="text-gray-500 text-xs uppercase tracking-wide">HTTP Status</p>
                                <p class="text-gray-800 font-mono font-semibold">{{ testResult.status || 'N/A' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500 text-xs uppercase tracking-wide">Latency</p>
                                <p class="text-gray-800 font-mono font-semibold">{{ testResult.latency_ms }}ms</p>
                            </div>
                        </div>

                        <!-- Request Details -->
                        <div v-if="testResult.request" class="bg-blue-50 border border-blue-200 rounded p-4 space-y-3">
                            <p class="text-xs font-semibold text-blue-600 uppercase tracking-wide">Request Details</p>
                            
                            <!-- Method + Endpoint -->
                            <div class="space-y-2">
                                <div class="flex gap-2 items-start">
                                    <span :class="[
                                        'badge text-xs font-semibold px-2 py-1 rounded',
                                        {
                                            'bg-blue-100 text-blue-700': testResult.request.method === 'GET',
                                            'bg-green-100 text-green-700': testResult.request.method === 'POST',
                                            'bg-amber-100 text-amber-700': testResult.request.method === 'PUT',
                                            'bg-orange-100 text-orange-700': testResult.request.method === 'PATCH',
                                            'bg-red-100 text-red-700': testResult.request.method === 'DELETE',
                                        }
                                    ]">{{ testResult.request.method }}</span>
                                    <code class="text-xs text-blue-700 bg-white border border-blue-100 rounded px-2 py-1 flex-1 break-all">{{ testResult.request.endpoint }}</code>
                                </div>
                            </div>

                            <!-- Headers -->
                            <div v-if="testResult.request.headers && Object.keys(testResult.request.headers).length">
                                <p class="text-xs font-semibold text-gray-600 mb-1">Headers</p>
                                <div class="text-xs font-mono bg-white border border-blue-100 rounded p-2 max-h-24 overflow-auto">
                                    <div v-for="(value, key) in testResult.request.headers" :key="key" class="text-gray-700">
                                        <span class="text-blue-600">{{ key }}:</span> <span class="text-gray-600">{{ typeof value === 'object' ? JSON.stringify(value) : value }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Query Parameters -->
                            <div v-if="testResult.request.query_params && Object.keys(testResult.request.query_params).length">
                                <p class="text-xs font-semibold text-gray-600 mb-1">Query Parameters</p>
                                <div class="text-xs font-mono bg-white border border-blue-100 rounded p-2 max-h-24 overflow-auto">
                                    <div v-for="(value, key) in testResult.request.query_params" :key="key" class="text-gray-700">
                                        <span class="text-blue-600">{{ key }}:</span> <span class="text-gray-600">{{ typeof value === 'object' ? JSON.stringify(value) : value }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Request Body -->
                            <div v-if="testResult.request.body">
                                <p class="text-xs font-semibold text-gray-600 mb-1">Body</p>
                                <div class="text-xs font-mono bg-white border border-blue-100 rounded p-2 max-h-32 overflow-auto">
                                    <code>{{ typeof testResult.request.body === 'object' ? JSON.stringify(testResult.request.body, null, 2) : testResult.request.body }}</code>
                                </div>
                            </div>
                        </div>

                        <!-- Message/Error -->
                        <div v-if="testResult.message || testResult.error" class="bg-gray-50 border border-gray-200 rounded p-3">
                            <p class="text-xs font-semibold text-gray-600 uppercase tracking-wide mb-2">Message</p>
                            <p class="text-sm text-gray-700 font-mono">{{ testResult.message || testResult.error }}</p>
                        </div>

                        <!-- Response Body (if success) -->
                        <div v-if="testResult.ok && testResult.body" class="bg-green-50 border border-green-200 rounded p-3">
                            <p class="text-xs font-semibold text-green-600 uppercase tracking-wide mb-2">Response</p>
                            <p class="text-sm text-green-700 font-mono max-h-40 overflow-auto">{{ JSON.stringify(testResult.body, null, 2) }}</p>
                        </div>
                    </template>
                </div>

                <!-- Footer -->
                <div class="px-6 py-3 border-t border-gray-200 bg-gray-50 flex gap-2">
                    <button @click="testResult = null; testingId = null" :disabled="!testResult" class="ml-auto px-4 py-2 rounded text-sm font-medium text-gray-700 hover:bg-gray-200 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                        {{ !testResult ? 'Testing...' : 'Close' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal - Tabbed Interface -->
        <div v-if="showModal" class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-lg shadow-xl border border-gray-200 w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
                <!-- Modal Header with Tabs -->
                <div class="border-b border-gray-200 bg-gray-50">
                    <div class="flex items-center gap-2 px-6 py-4">
                        <button
                            v-for="(tabLabel, tabIdx) in ['Basic', 'Data Parameter', 'Credentials']"
                            :key="tabLabel"
                            @click="activeTab = tabIdx"
                            :class="[
                                'px-4 py-2 rounded-t text-sm font-medium border-b-2 transition-colors',
                                activeTab === tabIdx
                                    ? 'border-blue-600 text-blue-600 bg-white'
                                    : 'border-transparent text-gray-600 hover:text-gray-800 bg-gray-100'
                            ]"
                        >
                            {{ tabLabel }}
                        </button>
                        <button @click="showModal = false" class="ml-auto text-gray-400 hover:text-gray-600">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Modal Content -->
                <div class="flex-1 overflow-y-auto p-6">
                    <!-- TAB 0: Basic Setup -->
                    <div v-if="activeTab === 0" class="space-y-4">
                        <FormField label="Name">
                            <input v-model="form.name" type="text" class="input-field" placeholder="e.g., Wazuh Security Events" required />
                        </FormField>
                        <div class="grid grid-cols-3 gap-3">
                            <FormField label="Method">
                                <select v-model="form.method" class="input-field">
                                    <option>GET</option><option>POST</option><option>PUT</option><option>PATCH</option><option>DELETE</option>
                                </select>
                            </FormField>
                            <FormField label="Endpoint" class="col-span-2">
                                <input v-model="form.endpoint" type="text" class="input-field" placeholder="https://api.example.com/endpoint" required />
                            </FormField>
                        </div>
                        <FormField label="Description (Optional)">
                            <textarea v-model="form.description" class="input-field" placeholder="Notes about this API..." rows="3"></textarea>
                        </FormField>
                        <FormField label="Status">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input v-model="form.is_active" type="checkbox" class="w-4 h-4 rounded accent-blue-600" />
                                <span class="text-gray-600 text-sm">Active</span>
                            </label>
                        </FormField>
                    </div>

                    <!-- TAB 1: Data Parameter -->
                    <div v-if="activeTab === 1" class="space-y-4">
                        <p class="text-sm text-gray-600">Configure request parameters using global variables or custom values</p>
                        
                        <!-- Global Variables Section -->
                        <div class="bg-teal-50 border border-teal-200 rounded-lg p-4">
                            <div class="flex items-center justify-between mb-3">
                                <div>
                                    <h4 class="text-sm font-semibold text-teal-800">🌐 Global Variables</h4>
                                    <p class="text-xs text-teal-600 mt-0.5">Use global variables as parameter values</p>
                                </div>
                                <button @click="fetchGlobalVariables" class="text-xs bg-white text-teal-700 px-2 py-1 rounded border border-teal-200 hover:bg-teal-50 transition">
                                    🔄 Refresh
                                </button>
                            </div>
                            <div v-if="globalVariables.length === 0" class="text-xs text-teal-600 py-2">
                                No global variables defined. <a href="/global-variables" class="underline" target="_blank">Create one</a>
                            </div>
                            <div v-else class="grid grid-cols-2 gap-2 max-h-32 overflow-y-auto">
                                <div v-for="gv in globalVariables" :key="gv.id" class="text-xs bg-white border border-teal-200 rounded px-2 py-1.5">
                                    <span class="font-mono font-semibold text-teal-700">{{ gv.name }}</span>
                                    <span class="text-gray-500 ml-1">({{ gv.type }})</span>
                                    <span class="text-gray-400 ml-1 truncate">= {{ gv.value }}</span>
                                </div>
                            </div>
                        </div>
                        
                        <p class="text-sm text-gray-600">Or paste JSON template with variable placeholders (e.g., $dateStart, $dateEnd)</p>
                        <div>
                            <label class="block text-sm font-medium text-gray-600 mb-2">JSON Template</label>
                            <textarea
                                v-model="form.request_template_json"
                                class="w-full bg-white border border-gray-300 text-gray-700 rounded px-3 py-2 text-sm font-mono focus:outline-none focus:ring-1 focus:ring-blue-500 resize-none"
                                placeholder='{ "query": { "range": { "timestamp": { "gte": "$dateStart", "lte": "$dateEnd" } } } }'
                                rows="10"
                            ></textarea>
                            <div v-if="templateError" class="mt-2 text-red-600 text-sm">❌ {{ templateError }}</div>
                            <div v-else-if="form.request_template_json" class="mt-2 text-green-600 text-sm">✓ Valid JSON</div>
                        </div>
                        <div class="flex gap-2">
                            <button @click="formatTemplate" class="btn-secondary text-sm">Format JSON</button>
                            <button @click="detectVariablesAuto" :disabled="!form.request_template_json" class="btn-primary text-sm">
                                ⚡ Auto-detect Variables
                            </button>
                        </div>
                        <div v-if="detectedVariables.length > 0" class="bg-blue-50 border border-blue-200 rounded px-4 py-3">
                            <p class="text-sm font-medium text-blue-700 mb-2">Detected {{ detectedVariables.length }} variable(s):</p>
                            <div class="flex flex-wrap gap-2">
                                <span v-for="v in detectedVariables" :key="v" class="bg-blue-100 text-blue-700 px-2.5 py-1 rounded text-xs font-mono">
                                    {{ v }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: Credentials -->
                    <div v-if="activeTab === 2" class="space-y-4">
                        <FormField label="Auth Type">
                            <select v-model="form.auth_type" class="input-field">
                                <option value="none">None</option>
                                <option value="bearer">Bearer Token</option>
                                <option value="api_key">API Key</option>
                                <option value="basic">Basic Auth</option>
                            </select>
                        </FormField>

                        <!-- Bearer Token -->
                        <template v-if="form.auth_type === 'bearer'">
                            <FormField label="Token">
                                <textarea v-model="authForm.token" class="input-field" rows="2" placeholder="Paste your bearer token..." />
                            </FormField>
                        </template>

                        <!-- API Key -->
                        <template v-else-if="form.auth_type === 'api_key'">
                            <div class="grid grid-cols-2 gap-3">
                                <FormField label="Key Name">
                                    <input v-model="authForm.key_name" type="text" class="input-field" placeholder="e.g., X-API-Key" />
                                </FormField>
                                <FormField label="Key Value">
                                    <input v-model="authForm.key_value" type="password" class="input-field" placeholder="Your API key" />
                                </FormField>
                            </div>
                        </template>

                        <!-- Basic Auth -->
                        <template v-else-if="form.auth_type === 'basic'">
                            <div class="grid grid-cols-2 gap-3">
                                <FormField label="Username">
                                    <input v-model="authForm.username" type="text" class="input-field" />
                                </FormField>
                                <FormField label="Password">
                                    <input v-model="authForm.password" type="password" class="input-field" />
                                </FormField>
                            </div>
                        </template>
                    </div>

                    <!-- Error Message -->
                    <div v-if="formError" class="mt-4 bg-red-50 border border-red-200 rounded px-4 py-3 text-sm text-red-600">
                        {{ formError }}
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="border-t border-gray-200 bg-gray-50 px-6 py-4 flex justify-end gap-3">
                    <button @click="showModal = false" class="btn-secondary">Cancel</button>
                    <button @click="previousTab" v-if="activeTab > 0" class="btn-secondary">← Previous</button>
                    <button @click="nextTab" v-if="activeTab < 2" class="btn-primary">Next →</button>
                    <button @click="save" v-if="activeTab === 2" :disabled="saving" class="btn-primary">
                        {{ saving ? 'Saving...' : editing ? 'Update' : 'Create' }}
                    </button>
                </div>
            </div>
        </div>

        <ConfirmDialog v-if="showDeleteConfirm" title="Delete API Definition" :message="`Delete '${deletingItem?.name}'?`" @confirm="deleteDef" @cancel="showDeleteConfirm = false" />
    </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import api from '@/services/api'
import FormField from '@/components/ui/FormField.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'

const defs = ref([])
const dataSources = ref([])
const globalVariables = ref([])
const loading = ref(true)
const showModal = ref(false)
const activeTab = ref(0)
const editing = ref(null)
const saving = ref(false)
const formError = ref(null)
const templateError = ref(null)
const testingId = ref(null)
const testResult = ref(null)
const showDeleteConfirm = ref(false)
const deletingItem = ref(null)
const detectedVariables = ref([])

const emptyForm = () => ({
    name: '',
    endpoint: '',
    method: 'GET',
    auth_type: 'none',
    is_active: true,
    data_source_id: '',
    description: '',
    request_template_json: '',
    request_template: null,
    variables: [],
})

const authForm = ref({ token: '', key_name: '', key_value: '', username: '', password: '' })
const form = ref(emptyForm())

async function fetchDefs() {
    loading.value = true
    try {
        const { data } = await api.get('/api-definitions')
        defs.value = data.data
        const { data: dsData } = await api.get('/data-sources')
        dataSources.value = dsData.data || []
    } finally {
        loading.value = false
    }
}

async function fetchGlobalVariables() {
    try {
        const { data } = await api.get('/global-variables')
        globalVariables.value = (data.data || []).filter(gv => gv.is_active)
    } catch (err) {
        console.error('Failed to fetch global variables', err)
    }
}

function openCreate() {
    editing.value = null
    form.value = emptyForm()
    authForm.value = { token: '', key_name: '', key_value: '', username: '', password: '' }
    formError.value = null
    templateError.value = null
    detectedVariables.value = []
    activeTab.value = 0
    showModal.value = true
    fetchGlobalVariables()
}

function openEdit(def) {
    editing.value = def
    form.value = {
        name: def.name,
        endpoint: def.endpoint,
        method: def.method,
        auth_type: def.auth_type,
        is_active: def.is_active,
        data_source_id: def.data_source_id || '',
        description: def.description || '',
        request_template_json: def.request_template ? JSON.stringify(def.request_template, null, 2) : '',
        request_template: def.request_template,
        variables: def.variables || [],
    }
    authForm.value = {
        token: '',
        key_name: '',
        key_value: '',
        username: '',
        password: '',
    }
    formError.value = null
    templateError.value = null
    detectedVariables.value = []
    activeTab.value = 0
    showModal.value = true
    fetchGlobalVariables()
}

function formatTemplate() {
    try {
        const parsed = JSON.parse(form.value.request_template_json)
        form.value.request_template_json = JSON.stringify(parsed, null, 2)
        templateError.value = null
    } catch (e) {
        templateError.value = e.message
    }
}

function detectVariablesAuto() {
    try {
        const parsed = JSON.parse(form.value.request_template_json)
        form.value.request_template = parsed
        const json = JSON.stringify(parsed)
        const matches = json.match(/\$([a-zA-Z_]\w*)/g) || []
        const unique = [...new Set(matches)]
        detectedVariables.value = unique

        // Auto-create variable definitions
        form.value.variables = unique.map(v => ({
            name: v,
            type: 'string',
            required: false,
            default: '',
            placeholder: '',
            options_str: '',
        }))

        templateError.value = null
        activeTab.value = 2 // Auto-go to variables tab
    } catch (e) {
        templateError.value = e.message
    }
}

function nextTab() {
    if (activeTab.value < 2) activeTab.value++
}

function previousTab() {
    if (activeTab.value > 0) activeTab.value--
}

async function save() {
    saving.value = true
    formError.value = null

    try {
        // Validate JSON template
        const template = form.value.request_template_json ? JSON.parse(form.value.request_template_json) : null

        // Prepare auth_config
        let authConfig = null
        if (form.value.auth_type === 'bearer' && authForm.value.token) {
            authConfig = { token: authForm.value.token }
        } else if (form.value.auth_type === 'api_key' && authForm.value.key_name && authForm.value.key_value) {
            authConfig = { key_name: authForm.value.key_name, key_value: authForm.value.key_value }
        } else if (form.value.auth_type === 'basic' && authForm.value.username && authForm.value.password) {
            authConfig = { username: authForm.value.username, password: authForm.value.password }
        }

        // Prepare variables with proper format
        const variables = (form.value.variables || []).map(v => ({
            ...v,
            options: v.options_str ? v.options_str.split(',').map(o => o.trim()) : [],
        }))

        const payload = {
            name: form.value.name,
            endpoint: form.value.endpoint,
            method: form.value.method,
            auth_type: form.value.auth_type,
            auth_config: authConfig,
            is_active: form.value.is_active,
            data_source_id: form.value.data_source_id || null,
            description: form.value.description,
            request_template: template,
            variables: variables.length > 0 ? variables : null,
        }

        if (editing.value) {
            await api.put(`/api-definitions/${editing.value.id}`, payload)
        } else {
            await api.post('/api-definitions', payload)
        }

        showModal.value = false
        await fetchDefs()
    } catch (err) {
        formError.value = err.response?.data?.message ?? err.message ?? 'Error saving'
    } finally {
        saving.value = false
    }
}

const testingDefName = ref('')

async function testDef(def) {
    testingId.value = def.id
    testingDefName.value = def.name
    testResult.value = null
    try {
        const { data } = await api.post(`/api-definitions/${def.id}/test`, { parameters: {} })
        // Response structure: { ok, status, body, latency_ms, message/error }
        testResult.value = data
    } catch (err) {
        // Handle API errors
        testResult.value = {
            ok: false,
            status: err.response?.status || null,
            body: null,
            latency_ms: null,
            message: err.response?.data?.message || err.message || 'Request failed',
            error: err.response?.data?.error || null
        }
    } finally {
        testingId.value = null
    }
}

function confirmDelete(def) {
    deletingItem.value = def
    showDeleteConfirm.value = true
}

async function deleteDef() {
    await api.delete(`/api-definitions/${deletingItem.value.id}`)
    showDeleteConfirm.value = false
    await fetchDefs()
}

function methodColor(m) {
    return {
        GET: 'bg-blue-100 text-blue-700',
        POST: 'bg-green-100 text-green-700',
        PUT: 'bg-amber-100 text-amber-700',
        PATCH: 'bg-orange-100 text-orange-700',
        DELETE: 'bg-red-100 text-red-700',
    }[m] ?? 'bg-gray-100 text-gray-500'
}

onMounted(fetchDefs)
</script>
