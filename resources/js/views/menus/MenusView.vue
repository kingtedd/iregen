<template>
    <div class="space-y-5">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold text-gray-800">Menu Items</h1>
                <p class="text-gray-500 text-sm mt-0.5">Build the navigation menu for your tenant</p>
            </div>
            <button @click="openCreate(null)" class="btn-primary">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Add Item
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

        <!-- Tree View -->
        <div v-else class="bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden">
            <div v-if="!rootItems.length" class="py-12 text-center text-gray-400">
                No menu items yet. Click "Add Item" to get started.
            </div>

            <div v-else>
                <!-- Header row -->
                <div class="px-5 py-3 border-b border-gray-200 bg-gray-50 flex items-center text-xs font-semibold uppercase tracking-wide text-gray-500 gap-3">
                    <span class="flex-1">Item</span>
                    <span class="w-40">Route / URL</span>
                    <span class="w-32">Permission</span>
                    <span class="w-20 text-center">Visible</span>
                    <span class="w-20 text-center">Order</span>
                    <span class="w-20 text-right">Actions</span>
                </div>

                <!-- Rows -->
                <div class="divide-y divide-gray-100">
                    <template v-for="item in rootItems" :key="item.id">
                        <!-- Root item -->
                        <MenuRow
                            :item="item"
                            :depth="0"
                            @edit="openEdit"
                            @delete="confirmDelete"
                            @add-child="openCreate"
                            @toggle-visible="toggleVisible"
                        />
                        <!-- Children -->
                        <template v-for="child in childrenOf(item.id)" :key="child.id">
                            <MenuRow
                                :item="child"
                                :depth="1"
                                @edit="openEdit"
                                @delete="confirmDelete"
                                @add-child="openCreate"
                                @toggle-visible="toggleVisible"
                            />
                        </template>
                    </template>
                </div>
            </div>
        </div>

        <!-- Modal: Create / Edit -->
        <Modal v-if="showModal" :title="editing ? 'Edit Menu Item' : 'New Menu Item'" @close="showModal = false">
            <form @submit.prevent="save" class="space-y-4">
                <FormField label="Label">
                    <input v-model="form.name" type="text" class="input-field" placeholder="Dashboard" required />
                </FormField>
                <FormField label="Route / URL">
                    <input v-model="form.route" type="text" class="input-field" placeholder="/dashboard" />
                </FormField>
                <FormField label="Icon">
                    <input v-model="form.icon" type="text" class="input-field" placeholder="dashboard" />
                    <p class="text-gray-400 text-xs mt-1">Icon identifier (e.g. dashboard, users, settings)</p>
                </FormField>
                <FormField label="Parent Item">
                    <select v-model="form.parent_id" class="input-field">
                        <option value="">— Root level —</option>
                        <option v-for="m in rootItems" :key="m.id" :value="m.id">{{ m.name }}</option>
                    </select>
                </FormField>
                <FormField label="Order">
                    <input v-model.number="form.order" type="number" class="input-field" placeholder="0" min="0" />
                </FormField>
                <FormField label="Required Permission">
                    <select v-model="form.required_permission_id" class="input-field">
                        <option value="">— None —</option>
                        <option v-for="p in permissions" :key="p.id" :value="p.id">{{ p.name }}</option>
                    </select>
                </FormField>
                <FormField label="Visibility">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input v-model="form.is_visible" type="checkbox" class="w-4 h-4 rounded accent-blue-600" />
                        <span class="text-gray-600 text-sm">Visible in navigation</span>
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
            title="Delete Menu Item"
            :message="`Delete '${deletingItem?.name}'? Child items will also be removed.`"
            @confirm="deleteItem"
            @cancel="showDeleteConfirm = false"
        />
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '@/services/api'
import Modal from '@/components/ui/Modal.vue'
import FormField from '@/components/ui/FormField.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'

/* ── inline sub-component ──────────────────────────────────────── */
const MenuRow = {
    name: 'MenuRow',
    props: { item: Object, depth: { type: Number, default: 0 } },
    emits: ['edit', 'delete', 'add-child', 'toggle-visible'],
    template: `
        <div class="px-5 py-3 flex items-center gap-3 hover:bg-gray-50 transition-colors"
             :style="{ paddingLeft: (20 + depth * 28) + 'px' }">
            <!-- Indent indicator -->
            <span v-if="depth > 0" class="text-gray-300 text-xs mr-1">└</span>
            <!-- Icon badge -->
            <div class="w-7 h-7 rounded bg-gray-100 flex items-center justify-center flex-shrink-0">
                <span class="text-xs text-gray-500">{{ item.icon?.charAt(0)?.toUpperCase() ?? '•' }}</span>
            </div>
            <!-- Name -->
            <span class="flex-1 text-gray-800 text-sm font-medium">{{ item.name }}</span>
            <!-- Route -->
            <span class="w-40 text-gray-400 text-xs truncate font-mono">{{ item.route ?? '—' }}</span>
            <!-- Permission -->
            <span class="w-32 text-gray-400 text-xs truncate">{{ item.permission?.name ?? '—' }}</span>
            <!-- Visible -->
            <div class="w-20 flex justify-center">
                <button @click="$emit('toggle-visible', item)" class="text-xs font-medium px-2 py-0.5 rounded transition"
                        :class="item.is_visible ? 'bg-green-100 text-green-700 hover:bg-green-200' : 'bg-gray-100 text-gray-400 hover:bg-gray-200'">
                    {{ item.is_visible ? 'Yes' : 'No' }}
                </button>
            </div>
            <!-- Order -->
            <span class="w-20 text-gray-400 text-xs text-center">{{ item.order }}</span>
            <!-- Actions -->
            <div class="w-20 flex items-center justify-end gap-1">
                <button v-if="depth === 0" @click="$emit('add-child', item)" class="btn-icon" title="Add child">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                </button>
                <button @click="$emit('edit', item)" class="btn-icon" title="Edit">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                    </svg>
                </button>
                <button @click="$emit('delete', item)" class="btn-icon text-red-400 hover:bg-red-500/10" title="Delete">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                    </svg>
                </button>
            </div>
        </div>
    `,
}

/* ── state ─────────────────────────────────────────────────────── */
const items       = ref([])
const permissions = ref([])
const loading     = ref(true)

const showModal   = ref(false)
const editing     = ref(null)
const saving      = ref(false)
const formError   = ref(null)

const showDeleteConfirm = ref(false)
const deletingItem      = ref(null)

const emptyForm = (parent = null) => ({
    name: '', route: '', icon: '', order: 0,
    is_visible: true, parent_id: parent?.id ?? '',
    required_permission_id: '',
})
const form = ref(emptyForm())

/* ── computed ──────────────────────────────────────────────────── */
const rootItems = computed(() =>
    items.value.filter(i => !i.parent_id).sort((a, b) => a.order - b.order)
)
const childrenOf = (id) =>
    items.value.filter(i => i.parent_id === id).sort((a, b) => a.order - b.order)

/* ── fetch ─────────────────────────────────────────────────────── */
async function fetchMenus() {
    loading.value = true
    try {
        const [menuRes, permRes] = await Promise.all([
            api.get('/menus'),
            api.get('/permissions'),
        ])
        items.value       = menuRes.data?.data ?? menuRes.data ?? []
        permissions.value = permRes.data?.data ?? permRes.data ?? []
    } catch {
        items.value = []
    } finally {
        loading.value = false
    }
}

/* ── crud ──────────────────────────────────────────────────────── */
function openCreate(parent = null) {
    editing.value   = null
    form.value      = emptyForm(parent)
    formError.value = null
    showModal.value = true
}

function openEdit(item) {
    editing.value   = item
    formError.value = null
    form.value = {
        name: item.name,
        route: item.route ?? '',
        icon: item.icon ?? '',
        order: item.order ?? 0,
        is_visible: item.is_visible,
        parent_id: item.parent_id ?? '',
        required_permission_id: item.required_permission_id ?? '',
    }
    showModal.value = true
}

async function save() {
    saving.value    = true
    formError.value = null
    const payload = {
        ...form.value,
        parent_id: form.value.parent_id || null,
        required_permission_id: form.value.required_permission_id || null,
    }
    try {
        if (editing.value) {
            await api.put(`/menus/${editing.value.id}`, payload)
        } else {
            await api.post('/menus', payload)
        }
        showModal.value = false
        await fetchMenus()
    } catch (err) {
        formError.value = err.response?.data?.message ?? 'Failed to save menu item'
    } finally {
        saving.value = false
    }
}

function confirmDelete(item) {
    deletingItem.value      = item
    showDeleteConfirm.value = true
}

async function deleteItem() {
    try {
        await api.delete(`/menus/${deletingItem.value.id}`)
    } catch {
        // ignore
    } finally {
        showDeleteConfirm.value = false
        await fetchMenus()
    }
}

async function toggleVisible(item) {
    try {
        await api.put(`/menus/${item.id}`, { ...item, is_visible: !item.is_visible })
        item.is_visible = !item.is_visible
    } catch {
        // ignore
    }
}

onMounted(fetchMenus)
</script>
