<template>
    <div class="space-y-5">
        <div>
            <h1 class="text-xl font-semibold text-gray-800">Settings</h1>
            <p class="text-gray-500 text-sm mt-0.5">Account and profile settings</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Profile -->
            <div class="bg-white border border-gray-200 rounded-lg shadow-sm p-6 space-y-4">
                <h3 class="text-gray-800 font-semibold text-sm">Profile</h3>
                <form @submit.prevent="saveProfile" class="space-y-3">
                    <FormField label="Full Name">
                        <input v-model="profile.full_name" type="text" class="input-field" />
                    </FormField>
                    <FormField label="Phone">
                        <input v-model="profile.phone" type="text" class="input-field" />
                    </FormField>
                    <FormField label="Department">
                        <input v-model="profile.department" type="text" class="input-field" />
                    </FormField>
                    <div v-if="profileMsg" class="text-green-600 text-sm">{{ profileMsg }}</div>
                    <div class="flex justify-end">
                        <button type="submit" :disabled="savingProfile" class="btn-primary">
                            {{ savingProfile ? 'Saving...' : 'Save Profile' }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- Account info -->
            <div class="bg-white border border-gray-200 rounded-lg shadow-sm p-6 space-y-4">
                <h3 class="text-gray-800 font-semibold text-sm">Account</h3>
                <dl class="space-y-3">
                    <div class="flex justify-between">
                        <dt class="text-gray-500 text-sm">Email</dt>
                        <dd class="text-gray-800 text-sm">{{ auth.user?.email }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-500 text-sm">Tenant</dt>
                        <dd class="text-gray-800 text-sm">{{ auth.user?.tenant?.name }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-500 text-sm">Role</dt>
                        <dd class="text-gray-800 text-sm">{{ auth.user?.role?.name }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'
import FormField from '@/components/ui/FormField.vue'

const auth = useAuthStore()
const savingProfile = ref(false)
const profileMsg = ref('')
const profile = ref({ full_name: '', phone: '', department: '' })

onMounted(() => {
    profile.value = {
        full_name: auth.user?.profile?.full_name ?? '',
        phone: auth.user?.profile?.phone ?? '',
        department: auth.user?.profile?.department ?? '',
    }
})

async function saveProfile() {
    savingProfile.value = true
    profileMsg.value = ''
    try {
        await api.put('/me/profile', profile.value)
        await auth.fetchMe()
        profileMsg.value = 'Profile updated!'
        setTimeout(() => { profileMsg.value = '' }, 3000)
    } finally {
        savingProfile.value = false
    }
}
</script>
