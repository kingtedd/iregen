<template>
    <div class="auth-stage min-h-screen px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto w-full max-w-6xl">
            <div class="auth-shell grid overflow-hidden rounded-3xl border lg:grid-cols-[1.08fr_1fr]">
                <section class="auth-aside hidden lg:flex lg:flex-col lg:justify-between lg:p-9">
                    <div class="space-y-5 text-white ux-fade-up">
                        <p class="inline-flex rounded-full border border-white/25 bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-[0.13em]">
                            iRegen Studio
                        </p>
                        <h1 class="text-3xl leading-tight font-bold">From raw data to clear decisions.</h1>
                        <p class="max-w-md text-sm text-slate-100/85 leading-relaxed">
                            Securely orchestrate data sources, API definitions, analyses, and reports in one tenant-aware workspace.
                        </p>
                    </div>
                    <div class="space-y-3 ux-stagger">
                        <div v-for="item in highlights" :key="item" class="feature-chip flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm text-white/90">
                            <span class="h-2.5 w-2.5 rounded-full bg-orange-300" />
                            {{ item }}
                        </div>
                    </div>
                </section>

                <section class="auth-panel p-6 sm:p-10">
                    <div class="mb-8 ux-fade-up">
                        <p class="text-xs font-semibold uppercase tracking-[0.17em] text-slate-500">Welcome Back</p>
                        <h2 class="mt-2 text-3xl font-bold text-slate-800">Sign in to continue</h2>
                        <p class="mt-2 text-sm text-slate-500">Use your tenant slug and account credentials.</p>
                    </div>

                    <form @submit.prevent="handleLogin" class="space-y-5 ux-fade-up">
                        <div>
                            <label class="form-label">Tenant</label>
                            <input
                                v-model="form.tenant"
                                type="text"
                                placeholder="default"
                                required
                                class="input-field w-full"
                            />
                        </div>

                        <div>
                            <label class="form-label">Email</label>
                            <input
                                v-model="form.email"
                                type="email"
                                placeholder="admin@iregen.local"
                                required
                                class="input-field w-full"
                            />
                        </div>

                        <div>
                            <label class="form-label">Password</label>
                            <div class="relative">
                                <input
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    placeholder="Enter your password"
                                    required
                                    class="input-field w-full pr-11"
                                />
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-slate-600 transition"
                                >
                                    <svg v-if="!showPassword" class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <svg v-else class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div v-if="auth.error" class="flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                            <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                            </svg>
                            {{ auth.error }}
                        </div>

                        <button type="submit" :disabled="auth.loading" class="btn-primary w-full py-3">
                            <svg v-if="auth.loading" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                            </svg>
                            {{ auth.loading ? 'Signing in...' : 'Sign In' }}
                        </button>
                    </form>

                    <p class="mt-8 text-center text-xs text-slate-400">iRegen Report V3 &copy; {{ new Date().getFullYear() }}</p>
                </section>
            </div>
        </div>
    </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const showPassword = ref(false)

const highlights = [
    'Tenant-aware access and JWT security',
    'Realtime data connectors and API orchestration',
    'Report generation pipeline with audit trail',
]

const form = reactive({
    tenant: '',
    email: '',
    password: '',
})

async function handleLogin() {
    const ok = await auth.login(form.email, form.password, form.tenant)
    if (ok) {
        await auth.fetchMe()
        router.push({ name: 'dashboard' })
    }
}
</script>

<style scoped>
.auth-stage {
    display: flex;
    align-items: center;
    justify-content: center;
}

.auth-shell {
    border-color: rgba(189, 208, 222, 0.82);
    background: rgba(255, 255, 255, 0.72);
    box-shadow: 0 30px 60px rgba(17, 39, 58, 0.22);
    backdrop-filter: blur(10px);
}

.auth-aside {
    background:
        radial-gradient(420px 220px at 72% -2%, rgba(249, 115, 22, 0.42), transparent 62%),
        radial-gradient(460px 240px at -6% 110%, rgba(20, 184, 166, 0.36), transparent 65%),
        linear-gradient(160deg, #0d2335, #0f3a50);
}

.auth-panel {
    background: linear-gradient(180deg, rgba(255, 255, 255, 0.9), rgba(246, 251, 255, 0.82));
}

.feature-chip {
    border: 1px solid rgba(255, 255, 255, 0.22);
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(5px);
}
</style>
