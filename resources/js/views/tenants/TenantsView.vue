<template>
    <div class="space-y-5">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold text-gray-800">Tenants</h1>
                <p class="text-gray-500 text-sm mt-0.5">Manage organizations / tenants on this platform</p>
            </div>
            <button @click="openCreate" class="btn-primary">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Add Tenant
            </button>
        </div>

        <!-- Table Card -->
        <div class="bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden">
            <!-- Search -->
            <div class="px-5 py-4 border-b border-gray-200 flex items-center gap-3">
                <div class="relative flex-1 max-w-sm">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    <input v-model="search" type="text" placeholder="Search tenants…" class="input-field pl-9 py-2 text-sm w-full" @input="debouncedFetch" />
                </div>
                <span class="text-gray-400 text-sm">{{ total }} total</span>
            </div>

            <!-- Loading -->
            <div v-if="loading" class="p-8 text-center text-gray-400 text-sm">
                <svg class="animate-spin w-6 h-6 mx-auto mb-2" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                </svg>
                Loading…
            </div>

            <!-- Table -->
            <div v-else class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-gray-500 text-xs uppercase tracking-wide border-b border-gray-200 bg-gray-50">
                            <th class="px-5 py-3 text-left font-semibold">Name</th>
                            <th class="px-5 py-3 text-left font-semibold">Slug</th>
                            <th class="px-5 py-3 text-left font-semibold">Domain</th>
                            <th class="px-5 py-3 text-left font-semibold">Status</th>
                            <th class="px-5 py-3 text-left font-semibold">Created</th>
                            <th class="px-5 py-3 text-right font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="!tenants.length">
                            <td colspan="6" class="px-5 py-8 text-center text-gray-400">No tenants found</td>
                        </tr>
                        <tr v-for="t in tenants" :key="t.id" class="hover:bg-gray-50 transition-colors">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-indigo-600 flex items-center justify-center text-white text-xs font-bold flex-shrink-0">
                                        {{ t.name.charAt(0).toUpperCase() }}
                                    </div>
                                    <span class="text-gray-800 font-medium">{{ t.name }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-gray-500 font-mono text-xs">{{ t.slug }}</td>
                            <td class="px-5 py-3.5 text-gray-500 text-xs">{{ t.domain ?? '—' }}</td>
                            <td class="px-5 py-3.5">
                                <span :class="t.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'"
                                      class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded text-xs font-medium">
                                    <span :class="t.is_active ? 'bg-green-500' : 'bg-gray-400'" class="w-1.5 h-1.5 rounded-full"></span>
                                    {{ t.is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-gray-400 text-xs">{{ formatDate(t.created_at) }}</td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <button @click="openEdit(t)" class="btn-icon" title="Edit">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                        </svg>
                                    </button>
                                    <button @click="confirmDelete(t)" class="btn-icon text-red-400 hover:bg-red-500/10" title="Delete">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="lastPage > 1" class="px-5 py-3.5 border-t border-gray-200 flex items-center justify-between">
                <p class="text-gray-400 text-xs">Page {{ currentPage }} of {{ lastPage }}</p>
                <div class="flex gap-2">
                    <button @click="changePage(currentPage - 1)" :disabled="currentPage <= 1" class="btn-icon" :class="currentPage <= 1 ? 'opacity-30 cursor-not-allowed' : ''">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                        </svg>
                    </button>
                    <button @click="changePage(currentPage + 1)" :disabled="currentPage >= lastPage" class="btn-icon" :class="currentPage >= lastPage ? 'opacity-30 cursor-not-allowed' : ''">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal: Create / Edit -->
        <Modal v-if="showModal" :title="editing ? 'Edit Tenant' : 'Create Tenant'" @close="showModal = false">
            <form @submit.prevent="save" class="space-y-4">
                <FormField label="Name">
                    <input v-model="form.name" type="text" class="input-field" placeholder="Acme Corp" required />
                </FormField>
                <FormField label="Slug">
                    <input v-model="form.slug" type="text" class="input-field" placeholder="acme-corp" required />
                    <p class="text-gray-400 text-xs mt-1">Lowercase, hyphens only. Used in URLs.</p>
                </FormField>
                <FormField label="Domain (optional)">
                    <input v-model="form.domain" type="text" class="input-field" placeholder="acme.example.com" />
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
                    <button type="submit" :disabled="saving" class="btn-primary">
                        {{ saving ? 'Saving…' : editing ? 'Update' : 'Create' }}
                    </button>
                </div>
            </form>
        </Modal>

        <!-- Confirm Delete -->
        <ConfirmDialog
            v-if="showDeleteConfirm"
            title="Delete Tenant"
            :message="`Are you sure you want to delete '${deletingItem?.name}'? All associated data will be affected.`"
            @confirm="deleteTenant"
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
import { useDebounceFn } from '@vueuse/core'

const tenants     = ref([])
const loading     = ref(true)
const search      = ref('')
const currentPage = ref(1)
const lastPage    = ref(1)
const total       = ref(0)

const showModal   = ref(false)
const editing     = ref(null)
const saving      = ref(false)
const formError   = ref(null)

const showDeleteConfirm = ref(false)
const deletingItem      = ref(null)

const emptyForm = () => ({ name: '', slug: '', domain: '', is_active: true })
const form = ref(emptyForm())

async function fetchTenants(page = 1) {
    loading.value = true
    try {
        const { data } = await api.get('/tenants', { params: { search: search.value, page } })
        tenants.value  = data.data ?? data
        currentPage.value = data.current_page ?? 1
        lastPage.value    = data.last_page    ?? 1
        total.value       = data.total        ?? tenants.value.length
    } catch {
        tenants.value = []
    } finally {
        loading.value = false
    }
}

const debouncedFetch = useDebounceFn(() => fetchTenants(1), 300)

function changePage(p) {
    if (p < 1 || p > lastPage.value) return
    fetchTenants(p)
}

function openCreate() {
    editing.value  = null
    form.value     = emptyForm()
    formError.value = null
    showModal.value = true
}

function openEdit(t) {
    editing.value  = t
    form.value     = { name: t.name, slug: t.slug, domain: t.domain ?? '', is_active: t.is_active }
    formError.value = null
    showModal.value = true
}

async function save() {
    saving.value    = true
    formError.value = null
    try {
        if (editing.value) {
            await api.put(`/tenants/${editing.value.id}`, form.value)
        } else {
            await api.post('/tenants', form.value)
        }
        showModal.value = false
        await fetchTenants(currentPage.value)
    } catch (err) {
        formError.value = err.response?.data?.message ?? 'Failed to save tenant'
    } finally {
        saving.value = false
    }
}

function confirmDelete(t) {
    deletingItem.value      = t
    showDeleteConfirm.value = true
}

async function deleteTenant() {
    try {
        await api.delete(`/tenants/${deletingItem.value.id}`)
        showDeleteConfirm.value = false
        await fetchTenants(currentPage.value)
    } catch {
        showDeleteConfirm.value = false
    }
}

function formatDate(iso) {
    if (!iso) return '—'
    return new Date(iso).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })
}

onMounted(() => fetchTenants())
</script>
