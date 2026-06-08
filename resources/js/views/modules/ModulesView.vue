<template>
    <div class="space-y-5">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold text-gray-800">Modules</h1>
                <p class="text-gray-500 text-sm mt-0.5">Enable or disable feature modules for this tenant</p>
            </div>
            <button @click="openCreate" class="btn-primary">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Register Module
            </button>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="text-center text-gray-400 py-12">
            <svg class="animate-spin w-6 h-6 mx-auto mb-2" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            Loading…
        </div>

        <!-- Cards -->
        <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            <div v-if="!modules.length" class="col-span-full text-center text-gray-400 py-12 bg-white border border-gray-200 rounded-lg shadow-sm">
                No modules registered yet
            </div>

            <div v-for="mod in modules" :key="mod.id"
                 class="bg-white border border-gray-200 rounded-lg shadow-sm p-5 flex flex-col gap-3 transition-all"
                 :class="mod.is_enabled ? '' : 'opacity-60'">

                <!-- Top row -->
                <div class="flex items-start justify-between">
                    <div class="flex items-center gap-3">
                        <!-- Icon bubble -->
                        <div class="w-10 h-10 rounded-lg flex items-center justify-center text-xl flex-shrink-0"
                             :class="mod.is_enabled ? 'bg-blue-100' : 'bg-gray-100'">
                            📦
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-gray-800 font-semibold text-sm truncate">{{ mod.name }}</h3>
                            <p class="text-gray-400 text-xs font-mono truncate">{{ mod.slug }}</p>
                        </div>
                    </div>

                    <!-- Action buttons -->
                    <div class="flex gap-1 flex-shrink-0">
                        <button @click="openEdit(mod)" class="btn-icon" title="Edit">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                            </svg>
                        </button>
                        <button @click="confirmDelete(mod)" class="btn-icon text-red-400 hover:bg-red-500/10" title="Delete">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Description -->
                <p v-if="mod.description" class="text-gray-500 text-xs leading-relaxed">{{ mod.description }}</p>

                <!-- Footer row -->
                <div class="flex items-center justify-between pt-1 mt-auto">
                    <!-- Version badge -->
                    <span v-if="mod.version" class="badge bg-gray-100 text-gray-500 text-xs">v{{ mod.version }}</span>
                    <span v-else class="text-xs text-gray-300">—</span>

                    <!-- Toggle switch -->
                    <button @click="toggleModule(mod)" :disabled="togglingId === mod.id"
                            class="flex items-center gap-2 transition disabled:opacity-50">
                        <span class="text-xs font-medium" :class="mod.is_enabled ? 'text-green-600' : 'text-gray-400'">
                            {{ togglingId === mod.id ? 'Updating…' : (mod.is_enabled ? 'Enabled' : 'Disabled') }}
                        </span>
                        <div class="relative w-10 h-5 rounded-full transition-colors duration-200 cursor-pointer"
                             :class="mod.is_enabled ? 'bg-green-500' : 'bg-gray-300'">
                            <div class="absolute top-0.5 w-4 h-4 bg-white rounded-full shadow transition-all duration-200"
                                 :class="mod.is_enabled ? 'left-5' : 'left-0.5'"></div>
                        </div>
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal: Create / Edit -->
        <Modal v-if="showModal" :title="editing ? 'Edit Module' : 'Register Module'" @close="showModal = false">
            <form @submit.prevent="save" class="space-y-4">
                <FormField label="Name">
                    <input v-model="form.name" type="text" class="input-field" placeholder="Report Generator" required />
                </FormField>
                <FormField label="Slug">
                    <input v-model="form.slug" type="text" class="input-field" placeholder="report-generator" required />
                    <p class="text-gray-400 text-xs mt-1">Unique identifier, lowercase with hyphens</p>
                </FormField>
                <FormField label="Description">
                    <textarea v-model="form.description" class="input-field" rows="2" placeholder="Optional description"></textarea>
                </FormField>
                <FormField label="Version">
                    <input v-model="form.version" type="text" class="input-field" placeholder="1.0.0" />
                </FormField>
                <FormField label="Config (JSON)">
                    <textarea v-model="form.config" class="input-field font-mono text-xs" rows="3" placeholder='{"key": "value"}'></textarea>
                </FormField>
                <FormField label="Status">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input v-model="form.is_enabled" type="checkbox" class="w-4 h-4 rounded accent-blue-600" />
                        <span class="text-gray-600 text-sm">Enabled</span>
                    </label>
                </FormField>

                <div v-if="formError" class="bg-red-50 border border-red-200 rounded px-4 py-3 text-sm text-red-600">{{ formError }}</div>

                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" @click="showModal = false" class="btn-secondary">Cancel</button>
                    <button type="submit" :disabled="saving" class="btn-primary">
                        {{ saving ? 'Saving…' : editing ? 'Update' : 'Register' }}
                    </button>
                </div>
            </form>
        </Modal>

        <!-- Confirm Delete -->
        <ConfirmDialog
            v-if="showDeleteConfirm"
            title="Delete Module"
            :message="`Remove module '${deletingItem?.name}'? This action cannot be undone.`"
            @confirm="deleteModule"
            @cancel="showDeleteConfirm = false"
        />
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import Modal from '@/components/ui/Modal.vue'
import FormField from '@/components/ui/FormField.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'

const modules    = ref([])
const loading    = ref(true)
const togglingId = ref(null)

const showModal = ref(false)
const editing   = ref(null)
const saving    = ref(false)
const formError = ref(null)

const showDeleteConfirm = ref(false)
const deletingItem      = ref(null)

const emptyForm = () => ({ name: '', slug: '', description: '', version: '1.0.0', config: '', is_enabled: true })
const form = ref(emptyForm())

async function fetchModules() {
    loading.value = true
    try {
        const { data } = await api.get('/modules')
        modules.value = data.data ?? data ?? []
    } catch {
        modules.value = []
    } finally {
        loading.value = false
    }
}

function openCreate() {
    editing.value   = null
    form.value      = emptyForm()
    formError.value = null
    showModal.value = true
}

function openEdit(mod) {
    editing.value   = mod
    formError.value = null
    form.value = {
        name: mod.name,
        slug: mod.slug,
        description: mod.description ?? '',
        version: mod.version ?? '',
        config: mod.config ? JSON.stringify(mod.config, null, 2) : '',
        is_enabled: mod.is_enabled,
    }
    showModal.value = true
}

async function save() {
    saving.value    = true
    formError.value = null

    let configParsed = null
    if (form.value.config.trim()) {
        try {
            configParsed = JSON.parse(form.value.config)
        } catch {
            formError.value = 'Config is not valid JSON'
            saving.value = false
            return
        }
    }

    const payload = { ...form.value, config: configParsed }
    try {
        if (editing.value) {
            await api.put(`/modules/${editing.value.id}`, payload)
        } else {
            await api.post('/modules', payload)
        }
        showModal.value = false
        await fetchModules()
    } catch (err) {
        formError.value = err.response?.data?.message ?? 'Failed to save module'
    } finally {
        saving.value = false
    }
}

async function toggleModule(mod) {
    togglingId.value = mod.id
    try {
        const { data } = await api.patch(`/modules/${mod.id}/toggle`)
        mod.is_enabled = data.is_enabled ?? !mod.is_enabled
    } catch {
        // ignore
    } finally {
        togglingId.value = null
    }
}

function confirmDelete(mod) {
    deletingItem.value      = mod
    showDeleteConfirm.value = true
}

async function deleteModule() {
    try {
        await api.delete(`/modules/${deletingItem.value.id}`)
    } catch {
        // ignore
    } finally {
        showDeleteConfirm.value = false
        await fetchModules()
    }
}

onMounted(fetchModules)
</script>
