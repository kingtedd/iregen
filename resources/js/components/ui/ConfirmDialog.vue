<template>
    <Teleport to="body">
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" />
            <div class="relative z-10 w-full max-w-sm bg-white border border-gray-200 rounded-lg shadow-xl p-6">
                <div class="flex items-start gap-4">
                    <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-red-500" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-gray-800 font-semibold text-sm">{{ title }}</h3>
                        <p class="text-gray-500 text-sm mt-1">{{ message }}</p>
                    </div>
                </div>
                <div class="flex justify-end gap-3 mt-6">
                    <button @click="$emit('cancel')" class="btn-secondary">Cancel</button>
                    <button @click="$emit('confirm')" class="bg-red-600 hover:bg-red-700 text-white text-sm font-medium px-4 py-2 rounded transition-colors shadow-sm">Delete</button>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<script setup>
defineProps({ title: String, message: String })
defineEmits(['confirm', 'cancel'])
</script>
