import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/services/api'

export const useAuthStore = defineStore('auth', () => {
    const user = ref(null)
    const token = ref(localStorage.getItem('token') ?? null)
    const loading = ref(false)
    const error = ref(null)

    const isAuthenticated = computed(() => !!token.value)

    async function login(email, password, tenant) {
        loading.value = true
        error.value = null
        try {
            const { data } = await api.post('/auth/login', { email, password, tenant })
            token.value = data.access_token
            user.value = data.user
            localStorage.setItem('token', data.access_token)
            return true
        } catch (err) {
            error.value = err.response?.data?.error ?? 'Login failed'
            return false
        } finally {
            loading.value = false
        }
    }

    async function fetchMe() {
        if (!token.value) return
        try {
            const { data } = await api.get('/auth/me')
            user.value = data
        } catch {
            logout()
        }
    }

    async function logout() {
        try {
            await api.post('/auth/logout')
        } catch {
            // ignore
        }
        token.value = null
        user.value = null
        localStorage.removeItem('token')
    }

    return { user, token, loading, error, isAuthenticated, login, logout, fetchMe }
})
