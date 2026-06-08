<template>
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-gray-800">Template Flow Tersimpan</h1>
                <p class="mt-0.5 text-sm text-gray-500">Daftar template alur pengambilan data yang sudah disimpan dan bisa digunakan ulang.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button class="btn-secondary" :disabled="loading" @click="fetchTemplates">Refresh</button>
                <router-link to="/flows" class="btn-primary">Buka Builder</router-link>
            </div>
        </div>

        <div v-if="errorMessage" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ errorMessage }}
        </div>

        <section class="card overflow-hidden">
            <div class="overflow-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                            <th class="px-4 py-3 text-left font-semibold">Name</th>
                            <th class="px-4 py-3 text-left font-semibold">Flow Key</th>
                            <th class="px-4 py-3 text-left font-semibold">Updated</th>
                            <th class="px-4 py-3 text-right font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="loading">
                            <td colspan="4" class="px-4 py-8 text-center text-gray-400">Memuat template...</td>
                        </tr>
                        <tr v-else-if="templates.length === 0">
                            <td colspan="4" class="px-4 py-8 text-center text-gray-400">Belum ada template tersimpan. Buat flow di Builder lalu simpan sebagai template.</td>
                        </tr>
                        <tr
                            v-for="item in templates"
                            :key="item.id"
                            class="hover:bg-gray-50"
                            :class="selectedTemplateId === item.id ? 'bg-teal-50/50' : ''"
                        >
                            <td class="px-4 py-3 font-medium text-gray-800">{{ item.name }}</td>
                            <td class="px-4 py-3 text-xs font-mono text-gray-600">{{ item.flow_key }}</td>
                            <td class="px-4 py-3 text-gray-500">{{ formatDate(item.updated_at ?? item.created_at) }}</td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-2">
                                    <button class="btn-secondary" :disabled="detailLoading" @click="selectTemplate(item.id)">Lihat Detail</button>
                                    <button class="btn-secondary" :disabled="detailLoading" @click="useTemplateInBuilder(item.id)">Gunakan di Builder</button>
                                    <button
                                        class="btn-secondary text-red-600 hover:bg-red-50"
                                        :disabled="deletingId === item.id"
                                        @click="deleteTemplate(item.id)"
                                    >
                                        {{ deletingId === item.id ? 'Menghapus...' : 'Hapus' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card p-4">
            <div class="mb-2 flex items-center justify-between gap-2">
                <h2 class="text-sm font-semibold text-slate-700">Detail Template</h2>
                <span v-if="selectedTemplate" class="badge bg-slate-100 text-slate-600">{{ selectedTemplate.name }}</span>
            </div>

            <div v-if="detailLoading" class="rounded-lg border border-dashed border-slate-300 px-4 py-6 text-center text-sm text-slate-400">
                Memuat detail template...
            </div>
            <div v-else-if="!selectedTemplatePayload" class="rounded-lg border border-dashed border-slate-300 px-4 py-6 text-center text-sm text-slate-400">
                Pilih template untuk melihat konfigurasi flow.
            </div>
            <pre v-else class="max-h-[320px] overflow-auto rounded-xl bg-slate-950/95 p-4 text-xs text-slate-100">{{ JSON.stringify(selectedTemplatePayload, null, 2) }}</pre>
        </section>

        <section class="card p-4 space-y-4">
            <div>
                <h2 class="text-sm font-semibold text-slate-700">Cara Kerja</h2>
                <p class="mt-1 text-xs text-slate-500">Urutan kerja dari simpan template sampai eksekusi flow.</p>
            </div>

            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                <article v-for="step in workflowSteps" :key="step.title" class="rounded-xl border border-slate-200 bg-white p-3">
                    <p class="text-xs font-semibold uppercase tracking-wide text-teal-700">Langkah {{ step.no }}</p>
                    <p class="mt-1 text-sm font-semibold text-slate-700">{{ step.title }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ step.desc }}</p>
                </article>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-600">API Endpoints</p>
                <div class="grid gap-2 md:grid-cols-2">
                    <div v-for="endpoint in endpointList" :key="endpoint.path" class="rounded-lg border border-slate-200 bg-white px-3 py-2">
                        <p class="text-xs font-mono text-slate-600">{{ endpoint.method }} {{ endpoint.path }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ endpoint.purpose }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-3">
                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-600">Contoh Payload Eksekusi</p>
                <pre class="max-h-[220px] overflow-auto rounded-lg bg-slate-950 p-3 text-xs text-slate-100">{{ JSON.stringify(runPayloadExample, null, 2) }}</pre>
            </div>
        </section>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api'

const FLOW_TEMPLATE_BUILDER_HANDOFF_KEY = 'iregen.flow.template.builder.handoff.v1'

const router = useRouter()

const loading = ref(false)
const detailLoading = ref(false)
const deletingId = ref('')
const errorMessage = ref('')

const templates = ref([])
const selectedTemplateId = ref('')
const selectedTemplatePayload = ref(null)

const workflowSteps = [
    { no: 1, title: 'Susun Flow', desc: 'Di Builder, pilih API endpoint dan atur langkah-langkah pengambilan data.' },
    { no: 2, title: 'Simpan Template', desc: 'Simpan konfigurasi flow sebagai template agar bisa digunakan ulang kapan saja.' },
    { no: 3, title: 'Muat Template', desc: 'Klik "Gunakan di Builder" untuk memuat template ke canvas dan sesuaikan jika perlu.' },
    { no: 4, title: 'Jalankan Flow', desc: 'Klik "Run Flow" — data mengalir otomatis dari langkah pertama ke berikutnya.' },
]

const endpointList = [
    { method: 'GET', path: '/flows/templates', purpose: 'Ambil daftar template yang tersimpan.' },
    { method: 'GET', path: '/flows/templates/{id}', purpose: 'Lihat detail konfigurasi template.' },
    { method: 'POST', path: '/flows/templates', purpose: 'Simpan template baru.' },
    { method: 'PUT/PATCH', path: '/flows/templates/{id}', purpose: 'Update template yang ada.' },
    { method: 'DELETE', path: '/flows/templates/{id}', purpose: 'Hapus template.' },
    { method: 'POST', path: '/flows/orchestrations/run', purpose: 'Jalankan flow dari konfigurasi.' },
]

const selectedTemplate = computed(() => {
    return templates.value.find((item) => item.id === selectedTemplateId.value) ?? null
})

const runPayloadExample = computed(() => {
    const payload = selectedTemplatePayload.value
    if (! payload || typeof payload !== 'object') {
        return {
            flow_key: 'zabbix-inventory-collect',
            ttl_minutes: 30,
            steps: [
                {
                    key: 'get_hosts',
                    api_definition_id: 'your-api-definition-id',
                    parameters: {
                        output: ['hostid', 'host', 'name'],
                        sortfield: 'name',
                    },
                },
                {
                    key: 'get_items',
                    api_definition_id: 'another-api-definition-id',
                    foreach: 'steps.get_hosts.rows',
                    item_var: 'host',
                    item_ref_path: 'hostid',
                    parameters: {
                        hostids: '{{ host.hostid }}',
                        output: ['itemid', 'name'],
                    },
                },
            ],
        }
    }

    return payload
})

function formatDate(raw) {
    if (! raw) {
        return '-'
    }

    const parsed = new Date(raw)
    if (Number.isNaN(parsed.getTime())) {
        return String(raw)
    }

    return parsed.toLocaleString()
}

async function fetchTemplates() {
    loading.value = true

    try {
        const { data } = await api.get('/flows/templates', { params: { per_page: 200 } })
        templates.value = Array.isArray(data?.data) ? data.data : []

        if (templates.value.length === 0) {
            selectedTemplateId.value = ''
            selectedTemplatePayload.value = null
            return
        }

        const stillExists = templates.value.some((item) => item.id === selectedTemplateId.value)
        if (! stillExists) {
            await selectTemplate(templates.value[0].id)
        }
    } catch (error) {
        errorMessage.value = error.response?.data?.message ?? 'Failed to load flow templates.'
    } finally {
        loading.value = false
    }
}

async function selectTemplate(id) {
    if (! id) {
        return
    }

    detailLoading.value = true

    try {
        const { data } = await api.get(`/flows/templates/${id}`)
        selectedTemplateId.value = data?.id ?? id
        selectedTemplatePayload.value = data?.template_payload ?? null
        errorMessage.value = ''
    } catch (error) {
        errorMessage.value = error.response?.data?.message ?? 'Failed to load template detail.'
    } finally {
        detailLoading.value = false
    }
}

async function useTemplateInBuilder(id) {
    if (! id) {
        return
    }

    if (selectedTemplateId.value !== id || ! selectedTemplatePayload.value) {
        await selectTemplate(id)
    }

    if (! selectedTemplatePayload.value || typeof selectedTemplatePayload.value !== 'object') {
        errorMessage.value = 'Template payload is invalid.'
        return
    }

    sessionStorage.setItem(FLOW_TEMPLATE_BUILDER_HANDOFF_KEY, JSON.stringify(selectedTemplatePayload.value))
    await router.push('/flows')
}

async function deleteTemplate(id) {
    if (! id) {
        return
    }

    const target = templates.value.find((item) => item.id === id)
    if (! target) {
        return
    }

    const confirmed = window.confirm(`Delete flow template "${target.name}"?`)
    if (! confirmed) {
        return
    }

    deletingId.value = id

    try {
        await api.delete(`/flows/templates/${id}`)
        if (selectedTemplateId.value === id) {
            selectedTemplateId.value = ''
            selectedTemplatePayload.value = null
        }
        await fetchTemplates()
        errorMessage.value = ''
    } catch (error) {
        errorMessage.value = error.response?.data?.message ?? 'Failed to delete flow template.'
    } finally {
        deletingId.value = ''
    }
}

onMounted(async () => {
    await fetchTemplates()
})
</script>
