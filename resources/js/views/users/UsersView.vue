<template>
    <div class="space-y-5">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold text-gray-800">Users</h1>
                <p class="text-gray-500 text-sm mt-0.5">Manage tenant users and their roles</p>
            </div>
            <button @click="openCreate" class="btn-primary">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Add User
            </button>
        </div>

        <!-- Table Card -->
        <div class="bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden">
            <!-- Search bar -->
            <div class="px-5 py-4 border-b border-gray-200 flex items-center gap-3">
                <div class="relative flex-1 max-w-sm">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    <input v-model="search" type="text" placeholder="Search users..." class="input-field pl-9 py-2 text-sm w-full" @input="debouncedFetch" />
                </div>
                <span class="text-gray-400 text-sm">{{ total }} total</span>
            </div>

            <!-- Loading state -->
            <div v-if="loading" class="p-8 text-center text-gray-400 text-sm">
                <svg class="animate-spin w-6 h-6 mx-auto mb-2" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                </svg>
                Loading...
            </div>

            <!-- Table -->
            <div v-else class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-gray-500 text-xs uppercase tracking-wide border-b border-gray-200 bg-gray-50">
                            <th class="px-5 py-3 text-left font-semibold">User</th>
                            <th class="px-5 py-3 text-left font-semibold">Role</th>
                            <th class="px-5 py-3 text-left font-semibold">Department</th>
                            <th class="px-5 py-3 text-left font-semibold">Status</th>
                            <th class="px-5 py-3 text-left font-semibold">Created</th>
                            <th class="px-5 py-3 text-right font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="!users.length">
                            <td colspan="6" class="px-5 py-8 text-center text-gray-400">No users found</td>
                        </tr>
                        <tr v-for="u in users" :key="u.id" class="hover:bg-gray-50 transition-colors">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-blue-600 flex items-center justify-center text-white text-xs font-semibold flex-shrink-0">
                                        {{ (u.profile?.full_name ?? u.email).charAt(0).toUpperCase() }}
                                    </div>
                                    <div>
                                        <p class="text-gray-800 font-medium">{{ u.profile?.full_name ?? '—' }}</p>
                                        <p class="text-gray-400 text-xs">{{ u.email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium bg-purple-100 text-purple-700">
                                    {{ u.role?.name ?? '—' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-gray-500">{{ u.profile?.department ?? '—' }}</td>
                            <td class="px-5 py-3.5">
                                <span :class="u.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'"
                                      class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded text-xs font-medium">
                                    <span :class="u.is_active ? 'bg-green-500' : 'bg-gray-400'" class="w-1.5 h-1.5 rounded-full"></span>
                                    {{ u.is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-gray-400 text-xs">{{ formatDate(u.created_at) }}</td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <button @click="openEdit(u)" class="btn-icon" title="Edit">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                        </svg>
                                    </button>
                                    <button @click="confirmDelete(u)" class="btn-icon text-red-400 hover:bg-red-500/10" title="Delete">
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

        <!-- Modal: Create / Edit User -->
        <Modal v-if="showModal" :title="editingUser ? 'Edit User' : 'Create User'" @close="showModal = false">
            <form @submit.prevent="saveUser" class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <FormField label="Full Name" class="col-span-2">
                        <input v-model="form.full_name" type="text" class="input-field" placeholder="John Doe" required />
                    </FormField>
                    <FormField label="Email">
                        <input v-model="form.email" type="email" class="input-field" placeholder="user@example.com" required />
                    </FormField>
                    <FormField label="Department">
                        <input v-model="form.department" type="text" class="input-field" placeholder="IT" />
                    </FormField>
                    <FormField label="Phone">
                        <input v-model="form.phone" type="text" class="input-field" placeholder="+62..." />
                    </FormField>
                    <FormField label="Role">
                        <select v-model="form.role_id" class="input-field">
                            <option value="">Select role</option>
                            <option v-for="r in roles" :key="r.id" :value="r.id">{{ r.name }}</option>
                        </select>
                    </FormField>
                    <FormField label="Password" :class="editingUser ? '' : 'col-span-2'">
                        <input v-model="form.password" type="password" class="input-field" :placeholder="editingUser ? 'Leave blank to keep current' : 'Minimum 8 characters'" :required="!editingUser" />
                    </FormField>
                    <FormField v-if="!editingUser" label="Confirm Password">
                        <input v-model="form.password_confirmation" type="password" class="input-field" placeholder="Repeat password" required />
                    </FormField>
                    <FormField label="Status" class="col-span-2">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input v-model="form.is_active" type="checkbox" class="w-4 h-4 rounded accent-blue-600" />
                            <span class="text-gray-600 text-sm">Active</span>
                        </label>
                    </FormField>
                </div>

                <div v-if="formError" class="bg-red-50 border border-red-200 rounded px-4 py-3 text-sm text-red-600">{{ formError }}</div>

                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" @click="showModal = false" class="btn-secondary">Cancel</button>
                    <button type="submit" :disabled="saving" class="btn-primary">
                        {{ saving ? 'Saving...' : editingUser ? 'Update' : 'Create' }}
                    </button>
                </div>
            </form>
        </Modal>

        <!-- Confirm Delete -->
        <ConfirmDialog
            v-if="showDeleteConfirm"
            title="Delete User"
            :message="`Are you sure you want to delete ${deletingUser?.email}? This cannot be undone.`"
            @confirm="deleteUser"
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

const users = ref([])
const roles = ref([])
const loading = ref(true)
const search = ref('')
const currentPage = ref(1)
const lastPage = ref(1)
const total = ref(0)

const showModal = ref(false)
const editingUser = ref(null)
const saving = ref(false)
const formError = ref(null)

const showDeleteConfirm = ref(false)
const deletingUser = ref(null)

const emptyForm = () => ({
    full_name: '', email: '', phone: '', department: '',
    role_id: '', password: '', password_confirmation: '',
    is_active: true,
})
const form = ref(emptyForm())

const debouncedFetch = useDebounceFn(() => {
    currentPage.value = 1
    fetchUsers()
}, 400)

async function fetchUsers() {
    loading.value = true
    try {
        const { data } = await api.get('/users', {
            params: { page: currentPage.value, per_page: 15, search: search.value || undefined },
        })
        users.value = data.data
        total.value = data.meta?.total ?? data.data.length
        lastPage.value = data.meta?.last_page ?? 1
    } finally {
        loading.value = false
    }
}

async function fetchRoles() {
    const { data } = await api.get('/roles')
    roles.value = data.data
}

function changePage(page) {
    if (page < 1 || page > lastPage.value) return
    currentPage.value = page
    fetchUsers()
}

function openCreate() {
    editingUser.value = null
    form.value = emptyForm()
    formError.value = null
    showModal.value = true
}

function openEdit(u) {
    editingUser.value = u
    form.value = {
        full_name: u.profile?.full_name ?? '',
        email: u.email,
        phone: u.profile?.phone ?? '',
        department: u.profile?.department ?? '',
        role_id: u.role_id ?? '',
        password: '',
        password_confirmation: '',
        is_active: u.is_active,
    }
    formError.value = null
    showModal.value = true
}

async function saveUser() {
    saving.value = true
    formError.value = null
    try {
        const payload = { ...form.value }
        if (!payload.password) {
            delete payload.password
            delete payload.password_confirmation
        }
        if (editingUser.value) {
            await api.put(`/users/${editingUser.value.id}`, payload)
        } else {
            await api.post('/users', payload)
        }
        showModal.value = false
        fetchUsers()
    } catch (err) {
        const errors = err.response?.data?.errors
        if (errors) {
            formError.value = Object.values(errors).flat().join(' ')
        } else {
            formError.value = err.response?.data?.message ?? 'Something went wrong'
        }
    } finally {
        saving.value = false
    }
}

function confirmDelete(u) {
    deletingUser.value = u
    showDeleteConfirm.value = true
}

async function deleteUser() {
    await api.delete(`/users/${deletingUser.value.id}`)
    showDeleteConfirm.value = false
    fetchUsers()
}

function formatDate(dt) {
    return new Date(dt).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })
}

onMounted(() => {
    fetchUsers()
    fetchRoles()
})
</script>
