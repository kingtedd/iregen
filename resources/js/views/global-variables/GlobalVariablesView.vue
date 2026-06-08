<template>
    <div class="space-y-5">
        <!-- Header -->
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <div>
                <h1 class="text-xl font-semibold text-gray-800">Global Variables</h1>
                <p class="text-gray-500 text-sm mt-0.5">
                    Reusable parameters shared across data sources, queries and reports
                </p>
            </div>
            <button @click="openCreate" class="btn-primary">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Add Variable
            </button>
        </div>

        <!-- Stats Cards -->
        <div v-if="variables.length > 0" class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="section-card px-4 py-4 hover:shadow-md transition-shadow">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-teal-50 to-teal-100 flex items-center justify-center shadow-sm">
                        <svg class="w-6 h-6 text-teal-600" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.745 3A23.933 23.933 0 003 12c0 3.183.62 6.22 1.745 9M19.5 3c.967 2.78 1.5 5.817 1.5 9s-.533 6.22-1.5 9M8.25 8.885l1.444-.89a.75.75 0 011.105.402l2.402 7.206a.75.75 0 001.104.401l1.445-.889m-8.25.75l.213.09a1.687 1.687 0 002.062-.617l4.45-6.676a1.688 1.688 0 012.062-.618l.213.09" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-gray-800">{{ variables.length }}</p>
                        <p class="text-xs text-gray-500 font-medium">Total Variables</p>
                    </div>
                </div>
            </div>
            <div class="section-card px-4 py-4 hover:shadow-md transition-shadow">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-green-50 to-green-100 flex items-center justify-center shadow-sm">
                        <svg class="w-6 h-6 text-green-600" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-gray-800">{{ variables.filter(v => v.is_active).length }}</p>
                        <p class="text-xs text-gray-500 font-medium">Active</p>
                    </div>
                </div>
            </div>
            <div class="section-card px-4 py-4 hover:shadow-md transition-shadow">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-gray-50 to-gray-100 flex items-center justify-center shadow-sm">
                        <svg class="w-6 h-6 text-gray-600" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-gray-800">{{ variables.filter(v => !v.is_active).length }}</p>
                        <p class="text-xs text-gray-500 font-medium">Inactive</p>
                    </div>
                </div>
            </div>
            <div class="section-card px-4 py-4 hover:shadow-md transition-shadow">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-blue-50 to-blue-100 flex items-center justify-center shadow-sm">
                        <svg class="w-6 h-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-gray-800">{{ new Set(variables.map(v => v.type)).size }}</p>
                        <p class="text-xs text-gray-500 font-medium">Types Used</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Toolbar: search + type filter -->
        <div class="section-card px-4 py-3 flex items-center gap-3 flex-wrap">
            <div class="relative flex-1 min-w-[240px]">
                <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
                <input
                    v-model="searchQuery"
                    @input="debouncedSearch"
                    type="text"
                    placeholder="Search by name or description..."
                    class="input-field pl-9"
                />
            </div>
            <div class="flex items-center gap-2">
                <select v-model="typeFilter" @change="fetchVariables" class="input-field w-auto min-w-[120px]">
                    <option value="">All types</option>
                    <option value="string">String</option>
                    <option value="number">Number</option>
                    <option value="date">Date</option>
                    <option value="datetime">DateTime</option>
                    <option value="boolean">Boolean</option>
                </select>
                <select v-model="statusFilter" @change="fetchVariables" class="input-field w-auto min-w-[120px]">
                    <option value="">All status</option>
                    <option value="1">Active</option>
                    <option value="0">Inactive</option>
                </select>
            </div>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="text-center text-gray-400 py-12">Loading...</div>

        <!-- Table -->
        <div v-else class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gradient-to-r from-gray-50 to-gray-100/50 border-b border-gray-200">
                            <th class="text-left px-5 py-3.5 font-semibold text-gray-700 text-xs uppercase tracking-wider">Name</th>
                            <th class="text-left px-5 py-3.5 font-semibold text-gray-700 text-xs uppercase tracking-wider">Type</th>
                            <th class="text-left px-5 py-3.5 font-semibold text-gray-700 text-xs uppercase tracking-wider">Value</th>
                            <th class="text-left px-5 py-3.5 font-semibold text-gray-700 text-xs uppercase tracking-wider">Description</th>
                            <th class="text-center px-5 py-3.5 font-semibold text-gray-700 text-xs uppercase tracking-wider">Status</th>
                            <th class="text-right px-5 py-3.5 font-semibold text-gray-700 text-xs uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="!filteredVariables.length">
                            <td colspan="6" class="px-5 py-24 text-center">
                                <div class="flex flex-col items-center gap-5 max-w-lg mx-auto animate-fade-in">
                                    <div class="relative">
                                        <div class="w-24 h-24 rounded-3xl bg-gradient-to-br from-teal-50 via-teal-100 to-cyan-50 flex items-center justify-center shadow-xl ring-4 ring-teal-50/50 transform transition-transform hover:scale-105">
                                            <svg class="w-12 h-12 text-teal-600" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.745 3A23.933 23.933 0 003 12c0 3.183.62 6.22 1.745 9M19.5 3c.967 2.78 1.5 5.817 1.5 9s-.533 6.22-1.5 9M8.25 8.885l1.444-.89a.75.75 0 011.105.402l2.402 7.206a.75.75 0 001.104.401l1.445-.889m-8.25.75l.213.09a1.687 1.687 0 002.062-.617l4.45-6.676a1.688 1.688 0 012.062-.618l.213.09" />
                                            </svg>
                                        </div>
                                        <div class="absolute -top-2 -right-2 w-8 h-8 rounded-full bg-gradient-to-br from-orange-400 to-orange-500 flex items-center justify-center shadow-lg animate-bounce-slow">
                                            <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                            </svg>
                                        </div>
                                    </div>
                                    <div class="space-y-3">
                                        <h3 class="text-xl font-bold text-gray-900">
                                            {{ searchQuery || typeFilter || statusFilter ? 'No matching variables' : 'No global variables yet' }}
                                        </h3>
                                        <p class="text-sm text-gray-600 leading-relaxed max-w-md">
                                            {{ searchQuery || typeFilter || statusFilter 
                                                ? 'Try adjusting your search or filters to find what you\'re looking for' 
                                                : 'Global variables let you define reusable parameters that can be shared across all your data sources, queries, and reports. Create your first variable to get started!' 
                                            }}
                                        </p>
                                    </div>
                                    <div class="flex gap-3 mt-2">
                                        <button 
                                            v-if="!searchQuery && !typeFilter && !statusFilter"
                                            @click="openCreate" 
                                            class="btn-primary px-6 py-2.5 shadow-lg hover:shadow-xl transition-all duration-200"
                                        >
                                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                            </svg>
                                            <span class="font-semibold">Create Your First Variable</span>
                                        </button>
                                        <button 
                                            v-else
                                            @click="searchQuery = ''; typeFilter = ''; statusFilter = ''" 
                                            class="btn-secondary px-5 py-2.5"
                                        >
                                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                                            </svg>
                                            <span class="font-semibold">Clear Filters</span>
                                        </button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <tr v-for="variable in filteredVariables" :key="variable.id" class="hover:bg-blue-50/30 transition-colors group">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex-shrink-0 h-10 w-10 rounded-lg flex items-center justify-center text-sm font-bold shadow-sm"
                                        :class="typeIconClass(variable.type)">
                                        {{ typeIcon(variable.type) }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-semibold text-gray-900 font-mono text-[13px]">{{ variable.name }}</div>
                                        <div class="text-xs text-gray-500 mt-0.5 sm:hidden">
                                            {{ variable.description || 'No description' }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="badge text-xs font-medium" :class="getTypeClass(variable.type)">
                                    {{ variable.type }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="max-w-[280px]">
                                    <template v-if="variable.type === 'boolean'">
                                        <span :class="isTruthy(variable.value) ? 'text-green-700 bg-green-50' : 'text-gray-600 bg-gray-50'" class="font-mono text-xs px-2 py-1 rounded">
                                            {{ isTruthy(variable.value) ? 'true' : 'false' }}
                                        </span>
                                    </template>
                                    <template v-else>
                                        <code class="text-xs text-gray-700 bg-gray-50 border border-gray-200 rounded px-2 py-1 block truncate font-mono">
                                            {{ variable.value || '-' }}
                                        </code>
                                    </template>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-gray-600 text-sm max-w-[260px]">
                                <span class="block truncate" :title="variable.description">
                                    {{ variable.description || '-' }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-center">
                                <button
                                    @click="toggleActive(variable)"
                                    :class="variable.is_active ? 'bg-green-100 text-green-700 hover:bg-green-200' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                                    class="badge text-xs cursor-pointer transition-all duration-200 font-medium"
                                    :title="variable.is_active ? 'Click to deactivate' : 'Click to activate'"
                                >
                                    <span class="inline-block w-2 h-2 rounded-full mr-1.5"
                                        :class="variable.is_active ? 'bg-green-500' : 'bg-gray-400'"></span>
                                    {{ variable.is_active ? 'Active' : 'Inactive' }}
                                </button>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <div class="flex items-center justify-end gap-1 opacity-70 group-hover:opacity-100 transition-opacity">
                                    <button @click="openEdit(variable)" class="btn-icon" title="Edit">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                        </svg>
                                    </button>
                                    <button @click="confirmDelete(variable)" class="btn-icon text-red-400 hover:bg-red-50 hover:text-red-600" title="Delete">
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

            <!-- Footer summary -->
            <div v-if="filteredVariables.length" class="px-5 py-3 border-t border-gray-100 bg-gray-50/50 text-xs text-gray-500 flex items-center justify-between">
                <span>{{ filteredVariables.length }} variable{{ filteredVariables.length === 1 ? '' : 's' }}</span>
                <span>{{ filteredVariables.filter(v => v.is_active).length }} active</span>
            </div>
        </div>

        <!-- Create/Edit Modal -->
        <Modal v-if="showModal" :title="editing ? 'Edit Variable' : 'New Variable'" @close="closeModal" modalClass="max-w-2xl">
            <form @submit.prevent="save" class="space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <FormField label="Name" class="md:col-span-2">
                        <input
                            v-model="form.name"
                            type="text"
                            required
                            placeholder="e.g. start_date, api_key, max_retries"
                            class="input-field font-mono"
                        />
                        <p class="text-xs text-gray-500 mt-1">Use snake_case for variable names</p>
                    </FormField>

                    <FormField label="Type" class="md:col-span-2">
                        <div class="grid grid-cols-5 gap-2">
                            <button
                                v-for="t in typeOptions"
                                :key="t.value"
                                type="button"
                                @click="form.type = t.value"
                                :class="form.type === t.value ? 'border-teal-500 bg-teal-50 text-teal-700 shadow-sm' : 'border-gray-200 hover:border-gray-300 text-gray-600'"
                                class="p-3 border-2 rounded-lg text-center transition-all duration-200"
                            >
                                <div class="text-xl mb-1">{{ t.icon }}</div>
                                <div class="text-xs font-semibold capitalize">{{ t.label }}</div>
                            </button>
                        </div>
                    </FormField>

                    <FormField label="Value" class="md:col-span-2">
                        <label v-if="form.type === 'boolean'" class="flex items-center gap-3 cursor-pointer px-2 py-3 bg-gray-50 rounded-lg">
                            <input v-model="form.value" type="checkbox" class="w-5 h-5 rounded accent-teal-600" />
                            <span class="text-gray-700 text-sm font-medium">{{ isTruthy(form.value) ? 'True' : 'False' }}</span>
                        </label>
                        <input
                            v-else-if="form.type === 'date'"
                            v-model="form.value"
                            type="date"
                            required
                            class="input-field"
                        />
                        <input
                            v-else-if="form.type === 'datetime'"
                            v-model="form.value"
                            type="datetime-local"
                            required
                            class="input-field"
                        />
                        <input
                            v-else-if="form.type === 'number'"
                            v-model="form.value"
                            type="number"
                            step="any"
                            required
                            class="input-field font-mono"
                            placeholder="0"
                        />
                        <textarea
                            v-else
                            v-model="form.value"
                            required
                            rows="3"
                            class="input-field font-mono"
                            placeholder="Enter value..."
                        ></textarea>
                    </FormField>

                    <FormField label="Description" class="md:col-span-2">
                        <textarea
                            v-model="form.description"
                            rows="2"
                            placeholder="Optional description to help others understand this variable..."
                            class="input-field"
                        ></textarea>
                    </FormField>
                </div>

                <div class="flex items-center justify-between pt-4 border-t border-gray-200">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input v-model="form.is_active" type="checkbox" class="w-4 h-4 rounded accent-teal-600" />
                        <span class="text-gray-700 text-sm font-medium">Active</span>
                    </label>
                    <div class="flex items-center gap-3">
                        <button type="button" @click="closeModal" class="btn-secondary">Cancel</button>
                        <button type="submit" :disabled="saving" class="btn-primary">
                            <svg v-if="saving" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span>{{ saving ? 'Saving...' : (editing ? 'Update Variable' : 'Create Variable') }}</span>
                        </button>
                    </div>
                </div>
            </form>
        </Modal>

        <!-- Delete Confirmation -->
        <ConfirmDialog
            v-if="showDeleteModal"
            title="Delete Variable"
            :message="`Are you sure you want to delete '${deletingVar?.name}'? This action cannot be undone.`"
            @confirm="doDelete"
            @cancel="showDeleteModal = false"
        />
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '@/services/api'
import Modal from '@/components/ui/Modal.vue'
import FormField from '@/components/ui/FormField.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'

const variables = ref([])
const loading = ref(false)
const searchQuery = ref('')
const typeFilter = ref('')
const statusFilter = ref('')
const showModal = ref(false)
const showDeleteModal = ref(false)
const editing = ref(null)
const deletingVar = ref(null)
const saving = ref(false)

const form = ref({
    name: '',
    type: 'string',
    value: '',
    description: '',
    is_active: true,
})

const typeOptions = [
    { value: 'string',   label: 'String',   icon: 'Aa' },
    { value: 'number',   label: 'Number',   icon: '#' },
    { value: 'date',     label: 'Date',     icon: '📅' },
    { value: 'datetime', label: 'DateTime', icon: '🕐' },
    { value: 'boolean',  label: 'Boolean',  icon: '⊘' },
]

let searchTimeout = null

const debouncedSearch = () => {
    clearTimeout(searchTimeout)
    searchTimeout = setTimeout(() => fetchVariables(), 300)
}

const filteredVariables = computed(() => {
    let list = variables.value
    if (typeFilter.value) {
        list = list.filter(v => v.type === typeFilter.value)
    }
    if (statusFilter.value !== '') {
        const active = statusFilter.value === '1'
        list = list.filter(v => !!v.is_active === active)
    }
    return list
})

const fetchVariables = async () => {
    loading.value = true
    try {
        const params = searchQuery.value ? { search: searchQuery.value } : {}
        const response = await api.get('/global-variables', { params })
        variables.value = response.data.data
    } catch (error) {
        console.error('Failed to fetch variables:', error)
    } finally {
        loading.value = false
    }
}

const openCreate = () => {
    editing.value = null
    form.value = { name: '', type: 'string', value: '', description: '', is_active: true }
    showModal.value = true
}

const openEdit = (variable) => {
    editing.value = variable
    form.value = {
        name: variable.name,
        type: variable.type,
        value: variable.type === 'boolean' ? isTruthy(variable.value) : variable.value,
        description: variable.description || '',
        is_active: variable.is_active,
    }
    showModal.value = true
}

const closeModal = () => {
    showModal.value = false
    editing.value = null
}

const confirmDelete = (variable) => {
    deletingVar.value = variable
    showDeleteModal.value = true
}

const save = async () => {
    saving.value = true
    try {
        const payload = { ...form.value }
        if (payload.type === 'boolean') {
            payload.value = isTruthy(payload.value) ? '1' : '0'
        }
        if (editing.value) {
            await api.put(`/global-variables/${editing.value.id}`, payload)
        } else {
            await api.post('/global-variables', payload)
        }
        closeModal()
        await fetchVariables()
    } catch (error) {
        console.error('Failed to save variable:', error)
        alert('Failed to save variable. Please try again.')
    } finally {
        saving.value = false
    }
}

const doDelete = async () => {
    try {
        await api.delete(`/global-variables/${deletingVar.value.id}`)
        showDeleteModal.value = false
        deletingVar.value = null
        await fetchVariables()
    } catch (error) {
        console.error('Failed to delete variable:', error)
        alert('Failed to delete variable. Please try again.')
    }
}

const toggleActive = async (variable) => {
    try {
        await api.put(`/global-variables/${variable.id}`, {
            is_active: !variable.is_active,
        })
        await fetchVariables()
    } catch (error) {
        console.error('Failed to toggle variable:', error)
    }
}

const isTruthy = (val) => {
    if (typeof val === 'boolean') return val
    if (typeof val === 'number') return val !== 0
    return ['1', 'true', 'yes', 'on'].includes(String(val).toLowerCase())
}

const getTypeClass = (type) => {
    const classes = {
        string:   'bg-blue-100 text-blue-800',
        number:   'bg-green-100 text-green-800',
        date:     'bg-purple-100 text-purple-800',
        datetime: 'bg-indigo-100 text-indigo-800',
        boolean:  'bg-amber-100 text-amber-800',
    }
    return classes[type] || 'bg-gray-100 text-gray-800'
}

const typeIcon = (type) => {
    const icons = { string: 'Aa', number: '#', date: '📅', datetime: '🕐', boolean: '⊘' }
    return icons[type] || '?'
}

const typeIconClass = (type) => {
    const classes = {
        string:   'bg-blue-50 text-blue-600',
        number:   'bg-green-50 text-green-600',
        date:     'bg-purple-50 text-purple-600',
        datetime: 'bg-indigo-50 text-indigo-600',
        boolean:  'bg-amber-50 text-amber-600',
    }
    return classes[type] || 'bg-gray-50 text-gray-600'
}

onMounted(() => {
    fetchVariables()
})
</script>
