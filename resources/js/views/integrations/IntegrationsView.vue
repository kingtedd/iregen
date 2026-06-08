<template>
    <div class="space-y-6">
        <!-- Header -->
        <section class="section-card p-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Legacy Integrations</h1>
                <p class="mt-1 text-sm text-slate-500">Manage Wazuh, Fortigate, Elasticsearch, and Zabbix connections</p>
            </div>
        </section>

        <!-- Integration Cards -->
        <section class="grid grid-cols-1 gap-6 md:grid-cols-2">
            <div
                v-for="integration in integrations"
                :key="integration.type"
                class="section-card p-6 hover:shadow-lg transition"
            >
                <div class="flex items-start justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-lg flex items-center justify-center text-2xl" :class="integration.bgColor">
                            {{ integration.icon }}
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-slate-800">{{ integration.name }}</h3>
                            <p class="text-xs text-slate-500">{{ integration.description }}</p>
                        </div>
                    </div>
                    <span
                        class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold"
                        :class="integration.is_active ? 'bg-green-50 text-green-700' : 'bg-slate-100 text-slate-600'"
                    >
                        {{ integration.is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>

                <div class="space-y-3">
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-600">Data Source ID:</span>
                        <span class="font-mono text-slate-800">{{ integration.id ?? '—' }}</span>
                    </div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-600">Last Tested:</span>
                        <span class="text-slate-800">{{ formatDate(integration.last_tested_at) }}</span>
                    </div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-600">Config Status:</span>
                        <span :class="integration.has_config ? 'text-green-600' : 'text-red-600'" class="font-semibold">
                            {{ integration.has_config ? '✓ Configured' : '✗ Not Configured' }}
                        </span>
                    </div>
                </div>

                <div class="flex gap-2 mt-5">
                    <button
                        @click="testConnection(integration)"
                        :disabled="testing === integration.type"
                        class="flex-1 rounded-lg border border-teal-600 px-3 py-2 text-sm font-semibold text-teal-600 hover:bg-teal-50 transition disabled:opacity-50"
                    >
                        {{ testing === integration.type ? 'Testing...' : 'Test Connection' }}
                    </button>
                    <button
                        @click="fetchData(integration)"
                        :disabled="fetching === integration.type"
                        class="flex-1 rounded-lg bg-teal-600 px-3 py-2 text-sm font-semibold text-white hover:bg-teal-700 transition disabled:opacity-50"
                    >
                        {{ fetching === integration.type ? 'Fetching...' : 'Fetch Data' }}
                    </button>
                </div>
            </div>
        </section>

        <!-- Test Result Modal -->
        <div v-if="showTestResult" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50" @click.self="showTestResult = false">
            <div class="bg-white rounded-xl shadow-2xl max-w-lg w-full mx-4 p-6">
                <h3 class="text-lg font-semibold text-slate-800 mb-4">Connection Test Result</h3>
                <div class="space-y-3">
                    <div class="flex items-center gap-3">
                        <span
                            class="w-10 h-10 rounded-full flex items-center justify-center text-xl"
                            :class="testResult.success ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600'"
                        >
                            {{ testResult.success ? '✓' : '✗' }}
                        </span>
                        <div>
                            <p class="font-semibold text-slate-800">{{ testResult.success ? 'Success' : 'Failed' }}</p>
                            <p class="text-sm text-slate-600">{{ testResult.message }}</p>
                        </div>
                    </div>
                    <div class="rounded-lg bg-slate-50 p-4 text-sm">
                        <p class="text-slate-600">HTTP Status: <span class="font-mono font-semibold">{{ testResult.http_code ?? '—' }}</span></p>
                    </div>
                </div>
                <button
                    @click="showTestResult = false"
                    class="w-full mt-6 rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-900 transition"
                >
                    Close
                </button>
            </div>
        </div>

        <!-- Fetch Result Modal -->
        <div v-if="showFetchResult" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50" @click.self="showFetchResult = false">
            <div class="bg-white rounded-xl shadow-2xl max-w-3xl w-full mx-4 p-6 max-h-[80vh] overflow-y-auto">
                <h3 class="text-lg font-semibold text-slate-800 mb-4">Fetch Result</h3>
                <div class="space-y-3">
                    <div class="flex items-center gap-3">
                        <span
                            class="w-10 h-10 rounded-full flex items-center justify-center text-xl"
                            :class="fetchResult.success ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600'"
                        >
                            {{ fetchResult.success ? '✓' : '✗' }}
                        </span>
                        <div>
                            <p class="font-semibold text-slate-800">{{ fetchResult.success ? 'Success' : 'Failed' }}</p>
                            <p class="text-sm text-slate-600">HTTP {{ fetchResult.http_code }}</p>
                        </div>
                    </div>
                    <div class="rounded-lg bg-slate-50 p-4">
                        <pre class="text-xs text-slate-700 overflow-x-auto">{{ JSON.stringify(fetchResult.data, null, 2) }}</pre>
                    </div>
                </div>
                <button
                    @click="showFetchResult = false"
                    class="w-full mt-6 rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-900 transition"
                >
                    Close
                </button>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '@/services/api'

const loading = ref(true)
const integrations = ref([])
const testing = ref(null)
const fetching = ref(null)
const showTestResult = ref(false)
const showFetchResult = ref(false)
const testResult = ref({})
const fetchResult = ref({})

const integrationTypes = [
    {
        type: 'wazuh',
        name: 'Wazuh',
        icon: '🛡️',
        bgColor: 'bg-blue-50',
        description: 'Security monitoring and threat detection',
    },
    {
        type: 'fortigate',
        name: 'Fortigate',
        icon: '🔥',
        bgColor: 'bg-orange-50',
        description: 'Firewall and network security',
    },
    {
        type: 'elasticsearch',
        name: 'Elasticsearch',
        icon: '🔍',
        bgColor: 'bg-green-50',
        description: 'Log aggregation and search',
    },
    {
        type: 'zabbix',
        name: 'Zabbix',
        icon: '📊',
        bgColor: 'bg-purple-50',
        description: 'Infrastructure monitoring',
    },
]

function formatDate(dateStr) {
    if (!dateStr) return 'Never'
    const d = new Date(dateStr)
    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' })
}

async function loadIntegrations() {
    try {
        const { data } = await api.get('/integrations/status')
        const sources = data.data ?? []

        // Merge with integration types
        integrations.value = integrationTypes.map(type => {
            const source = sources.find(s => s.type === type.type)
            return {
                ...type,
                id: source?.id ?? null,
                is_active: source?.is_active ?? false,
                last_tested_at: source?.last_tested_at ?? null,
                has_config: source?.has_config ?? false,
            }
        })
    } catch (err) {
        console.error('Failed to load integrations:', err)
        integrations.value = integrationTypes.map(type => ({
            ...type,
            id: null,
            is_active: false,
            last_tested_at: null,
            has_config: false,
        }))
    }
}

async function testConnection(integration) {
    if (!integration.id) {
        alert('No data source configured for ' + integration.name)
        return
    }

    testing.value = integration.type
    try {
        const { data } = await api.post(`/integrations/${integration.type}/test`, {
            data_source_id: integration.id,
        })
        testResult.value = data.data ?? {}
        showTestResult.value = true
        await loadIntegrations() // Refresh to update last_tested_at
    } catch (err) {
        console.error('Test failed:', err)
        testResult.value = {
            success: false,
            message: err.response?.data?.message ?? err.message,
            http_code: err.response?.status ?? 0,
        }
        showTestResult.value = true
    } finally {
        testing.value = null
    }
}

async function fetchData(integration) {
    if (!integration.id) {
        alert('No data source configured for ' + integration.name)
        return
    }

    fetching.value = integration.type
    try {
        let endpoint = ''
        if (integration.type === 'wazuh') {
            endpoint = '/integrations/wazuh/fetch'
        } else if (integration.type === 'fortigate') {
            endpoint = '/integrations/fortigate/fetch'
        } else if (integration.type === 'elasticsearch') {
            endpoint = '/integrations/elasticsearch/query'
        } else {
            alert('Fetch not implemented for ' + integration.name)
            return
        }

        const { data } = await api.post(endpoint, {
            data_source_id: integration.id,
        })
        fetchResult.value = data.data ?? {}
        showFetchResult.value = true
    } catch (err) {
        console.error('Fetch failed:', err)
        fetchResult.value = {
            success: false,
            message: err.response?.data?.message ?? err.message,
            http_code: err.response?.status ?? 0,
            data: null,
        }
        showFetchResult.value = true
    } finally {
        fetching.value = null
    }
}

onMounted(async () => {
    try {
        await loadIntegrations()
    } finally {
        loading.value = false
    }
})
</script>
