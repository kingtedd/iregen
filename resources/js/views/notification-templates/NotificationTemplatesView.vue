<template>
    <div class="space-y-6">
        <!-- Header -->
        <section class="section-card p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Notification Templates</h1>
                    <p class="mt-1 text-sm text-slate-500">Design email templates for automated notifications</p>
                </div>
                <button
                    @click="showCreateModal = true"
                    class="btn-primary flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700 transition"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Create Template
                </button>
            </div>
        </section>

        <!-- Templates List -->
        <section class="section-card p-6">
            <div v-if="loading" class="flex items-center justify-center h-48">
                <div class="animate-pulse text-slate-400">Loading...</div>
            </div>
            <div v-else-if="templates.length === 0" class="flex flex-col items-center justify-center h-48 text-slate-400">
                <svg class="w-12 h-12 mb-2" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                </svg>
                <p class="text-sm">No notification templates yet</p>
            </div>
            <div v-else class="space-y-3">
                <div
                    v-for="template in templates"
                    :key="template.id"
                    class="flex items-center gap-4 rounded-lg border border-slate-200 p-4 hover:bg-slate-50 transition"
                >
                    <div class="w-10 h-10 rounded-lg flex items-center justify-center bg-amber-50 text-amber-600">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2">
                            <p class="text-sm font-semibold text-slate-800">{{ template.name }}</p>
                            <span
                                class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold"
                                :class="template.is_active ? 'bg-green-50 text-green-700' : 'bg-slate-100 text-slate-600'"
                            >
                                {{ template.is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-600 mt-0.5 truncate">{{ template.subject }}</p>
                        <p class="text-xs text-slate-500 mt-1">
                            Recipients: {{ template.recipients?.length ?? 0 }}
                            <span v-if="template.cc_recipients?.length"> • CC: {{ template.cc_recipients.length }}</span>
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            @click="testTemplate(template)"
                            class="p-2 rounded-lg hover:bg-slate-100 transition"
                            title="Test"
                        >
                            <svg class="w-4 h-4 text-teal-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                            </svg>
                        </button>
                        <button
                            @click="deleteTemplate(template)"
                            class="p-2 rounded-lg hover:bg-red-50 transition"
                            title="Delete"
                        >
                            <svg class="w-4 h-4 text-red-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- Create Modal -->
        <div v-if="showCreateModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50" @click.self="showCreateModal = false">
            <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full mx-4 p-6 max-h-[90vh] overflow-y-auto">
                <h3 class="text-lg font-semibold text-slate-800 mb-4">Create Notification Template</h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Name</label>
                        <input
                            v-model="createForm.name"
                            type="text"
                            placeholder="Weekly Report Notification"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-500 focus:ring-1 focus:ring-teal-500"
                        />
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Subject</label>
                        <input
                            v-model="createForm.subject"
                            type="text"
                            placeholder="Your Weekly Report is Ready"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-500 focus:ring-1 focus:ring-teal-500"
                        />
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Body (HTML)</label>
                        <textarea
                            v-model="createForm.body_html"
                            rows="8"
                            placeholder="<h1>Hello {{name}}</h1><p>Your report is ready...</p>"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono focus:border-teal-500 focus:ring-1 focus:ring-teal-500"
                        />
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Recipients (comma-separated emails)</label>
                        <input
                            v-model="createForm.recipients_input"
                            type="text"
                            placeholder="user1@example.com, user2@example.com"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-500 focus:ring-1 focus:ring-teal-500"
                        />
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">CC Recipients (comma-separated emails)</label>
                        <input
                            v-model="createForm.cc_recipients_input"
                            type="text"
                            placeholder="cc1@example.com, cc2@example.com"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-500 focus:ring-1 focus:ring-teal-500"
                        />
                    </div>
                </div>
                <div class="flex gap-3 mt-6">
                    <button
                        @click="showCreateModal = false"
                        class="flex-1 rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition"
                    >
                        Cancel
                    </button>
                    <button
                        @click="createTemplate"
                        :disabled="creating"
                        class="flex-1 rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700 transition disabled:opacity-50"
                    >
                        {{ creating ? 'Creating...' : 'Create' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '@/services/api'

const loading = ref(true)
const templates = ref([])
const showCreateModal = ref(false)
const creating = ref(false)
const createForm = ref({
    name: '',
    subject: '',
    body_html: '',
    recipients_input: '',
    cc_recipients_input: '',
})

async function loadTemplates() {
    try {
        const { data } = await api.get('/notification-templates?per_page=50')
        templates.value = data.data ?? []
    } catch (err) {
        console.error('Failed to load templates:', err)
    }
}

async function createTemplate() {
    if (!createForm.value.name || !createForm.value.subject || !createForm.value.body_html) {
        alert('Please fill in all required fields')
        return
    }

    creating.value = true
    try {
        const recipients = createForm.value.recipients_input
            .split(',')
            .map(e => e.trim())
            .filter(e => e)
        const cc_recipients = createForm.value.cc_recipients_input
            .split(',')
            .map(e => e.trim())
            .filter(e => e)

        await api.post('/notification-templates', {
            name: createForm.value.name,
            subject: createForm.value.subject,
            body_html: createForm.value.body_html,
            recipients: recipients,
            cc_recipients: cc_recipients,
        })
        showCreateModal.value = false
        createForm.value = { name: '', subject: '', body_html: '', recipients_input: '', cc_recipients_input: '' }
        await loadTemplates()
    } catch (err) {
        console.error('Failed to create template:', err)
        alert('Failed to create template: ' + (err.response?.data?.message ?? err.message))
    } finally {
        creating.value = false
    }
}

async function testTemplate(template) {
    try {
        const { data } = await api.post(`/notification-templates/${template.id}/test`)
        alert('Test prepared: ' + (data.message ?? 'OK'))
    } catch (err) {
        console.error('Failed to test template:', err)
        alert('Failed to test: ' + (err.response?.data?.message ?? err.message))
    }
}

async function deleteTemplate(template) {
    if (!confirm(`Delete "${template.name}"?`)) return

    try {
        await api.delete(`/notification-templates/${template.id}`)
        await loadTemplates()
    } catch (err) {
        console.error('Failed to delete template:', err)
    }
}

onMounted(async () => {
    try {
        await loadTemplates()
    } finally {
        loading.value = false
    }
})
</script>
