<template>
    <div class="space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold text-gray-800">Roles</h1>
                <p class="text-gray-500 text-sm mt-0.5">Manage roles and their permissions</p>
            </div>
            <button @click="openCreate" class="btn-primary">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Add Role
            </button>
        </div>

        <div v-if="loading" class="text-center text-gray-400 py-12">Loading...</div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            <div v-for="role in roles" :key="role.id" class="bg-white border border-gray-200 rounded-lg shadow-sm p-5 space-y-3">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-gray-800 font-semibold text-sm">{{ role.name }}</h3>
                            <span v-if="role.is_system" class="badge bg-blue-100 text-blue-700">System</span>
                        </div>
                        <p class="text-gray-500 text-xs mt-0.5">{{ role.description ?? 'No description' }}</p>
                    </div>
                    <div class="flex gap-1">
                        <button @click="openEdit(role)" class="btn-icon"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" /></svg></button>
                        <button v-if="!role.is_system" @click="confirmDelete(role)" class="btn-icon text-red-400 hover:bg-red-50"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg></button>
                    </div>
                </div>
                <!-- Permissions list -->
                <div class="flex flex-wrap gap-1.5">
                    <span v-for="perm in role.permissions" :key="perm.id" class="badge bg-gray-100 text-gray-600 text-xs">
                        {{ perm.name }}
                    </span>
                    <span v-if="!role.permissions?.length" class="text-gray-400 text-xs italic">No permissions</span>
                </div>
            </div>
        </div>

        <!-- Modal -->
        <Modal v-if="showModal" :title="editingRole ? 'Edit Role' : 'Create Role'" @close="showModal = false">
            <form @submit.prevent="saveRole" class="space-y-4">
                <FormField label="Name">
                    <input v-model="form.name" type="text" class="input-field" placeholder="e.g. editor" required />
                </FormField>
                <FormField label="Description">
                    <input v-model="form.description" type="text" class="input-field" placeholder="Optional description" />
                </FormField>
                <FormField label="Permissions">
                    <div class="max-h-48 overflow-y-auto rounded border border-gray-300 p-3 space-y-2 bg-gray-50">
                        <label v-for="perm in allPermissions" :key="perm.id" class="flex items-center gap-2 cursor-pointer text-sm text-gray-700 hover:text-gray-900">
                            <input type="checkbox" :value="perm.id" v-model="form.permission_ids" class="w-4 h-4 rounded accent-blue-600" />
                            {{ perm.name }}
                        </label>
                    </div>
                </FormField>
                <div v-if="formError" class="bg-red-50 border border-red-200 rounded px-4 py-3 text-sm text-red-600">{{ formError }}</div>
                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" @click="showModal = false" class="btn-secondary">Cancel</button>
                    <button type="submit" :disabled="saving" class="btn-primary">{{ saving ? 'Saving...' : editingRole ? 'Update' : 'Create' }}</button>
                </div>
            </form>
        </Modal>

        <ConfirmDialog v-if="showDeleteConfirm" title="Delete Role" :message="`Delete role '${deletingRole?.name}'?`" @confirm="deleteRole" @cancel="showDeleteConfirm = false" />
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import Modal from '@/components/ui/Modal.vue'
import FormField from '@/components/ui/FormField.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'

const roles = ref([])
const allPermissions = ref([])
const loading = ref(true)
const showModal = ref(false)
const editingRole = ref(null)
const saving = ref(false)
const formError = ref(null)
const showDeleteConfirm = ref(false)
const deletingRole = ref(null)

const form = ref({ name: '', description: '', permission_ids: [] })

async function fetchRoles() {
    loading.value = true
    const { data } = await api.get('/roles')
    roles.value = data.data
    loading.value = false
}

async function fetchPermissions() {
    const { data } = await api.get('/permissions')
    allPermissions.value = data.data
}

function openCreate() {
    editingRole.value = null
    form.value = { name: '', description: '', permission_ids: [] }
    formError.value = null
    showModal.value = true
}

function openEdit(role) {
    editingRole.value = role
    form.value = {
        name: role.name,
        description: role.description ?? '',
        permission_ids: role.permissions?.map(p => p.id) ?? [],
    }
    formError.value = null
    showModal.value = true
}

async function saveRole() {
    saving.value = true
    formError.value = null
    try {
        if (editingRole.value) {
            await api.put(`/roles/${editingRole.value.id}`, form.value)
        } else {
            await api.post('/roles', form.value)
        }
        showModal.value = false
        fetchRoles()
    } catch (err) {
        formError.value = err.response?.data?.message ?? 'Error saving role'
    } finally {
        saving.value = false
    }
}

function confirmDelete(role) { deletingRole.value = role; showDeleteConfirm.value = true }
async function deleteRole() {
    await api.delete(`/roles/${deletingRole.value.id}`)
    showDeleteConfirm.value = false
    fetchRoles()
}

onMounted(() => { fetchRoles(); fetchPermissions() })
</script>
