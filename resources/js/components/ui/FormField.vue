<template>
    <div>
        <label v-if="label" class="block text-sm font-medium text-gray-600 mb-1.5">{{ label }}</label>
        <slot />
    </div>
</template>

<script setup>
defineProps({ label: String })
</script>
