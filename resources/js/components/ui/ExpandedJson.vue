<template>
    <div class="space-y-1">
        <div v-for="(value, key) in data" :key="key" class="text-xs">
            <div v-if="isObject(value)" class="flex items-start gap-2">
                <button @click="toggleExpanded(key)" class="mt-0.5 flex-shrink-0 w-4 h-4 flex items-center justify-center hover:bg-gray-200 rounded transition">
                    <svg :class="expanded[key] ? 'rotate-90' : ''" class="w-3 h-3 transition text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </button>
                <div class="flex-1">
                    <div class="font-medium text-gray-700 cursor-pointer hover:text-blue-600" @click="toggleExpanded(key)">
                        {{ key }}
                        <span class="text-gray-400 font-normal text-xs">{{ Array.isArray(value) ? `[${value.length}]` : `{...}` }}</span>
                    </div>
                    <div v-if="expanded[key]" class="ml-4 mt-1 pl-2 border-l border-gray-300 space-y-1">
                        <ExpandedJson :data="value" />
                    </div>
                </div>
            </div>
            <div v-else class="flex items-start gap-2">
                <span class="flex-shrink-0 w-4"></span>
                <div class="flex-1">
                    <span class="font-medium text-gray-700">{{ key }}</span>
                    <span class="text-gray-400">:</span>
                    <span v-if="value === null" class="text-gray-400 italic">null</span>
                    <span v-else-if="typeof value === 'boolean'" :class="value ? 'text-green-600' : 'text-gray-500'" class="font-mono">{{ value ? 'true' : 'false' }}</span>
                    <span v-else-if="typeof value === 'number'" class="text-blue-600 font-mono">{{ value }}</span>
                    <span v-else class="text-gray-700 break-words font-mono text-xs">{{ String(value) }}</span>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed } from 'vue'

const props = defineProps({
    data: {
        type: [Object, Array],
        required: true,
    },
})

const expanded = ref({})

function isObject(value) {
    return value !== null && typeof value === 'object'
}

function toggleExpanded(key) {
    expanded.value[key] = !expanded.value[key]
}
</script>
