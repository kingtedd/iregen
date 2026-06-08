<template>
    <Teleport to="body">
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <!-- Backdrop -->
            <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="$emit('close')" />

            <!-- Panel -->
            <div class="relative z-10 w-full bg-white rounded-lg shadow-xl border border-gray-200" :class="modalClass">
                <!-- Header -->
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
                    <h3 class="text-gray-800 font-semibold text-base">{{ title }}</h3>
                    <button @click="$emit('close')" class="text-gray-400 hover:text-gray-600 transition p-1 rounded hover:bg-gray-100">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Body -->
                <div class="px-6 py-5 max-h-screen overflow-y-auto">
                    <slot />
                </div>
            </div>
        </div>
    </Teleport>
</template>

<script setup>
defineProps({ 
    title: String,
    modalClass: {
        type: String,
        default: 'max-w-lg'
    }
})
defineEmits(['close'])
</script>
