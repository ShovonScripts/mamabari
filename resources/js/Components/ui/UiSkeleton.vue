<script setup lang="ts">
withDefaults(
    defineProps<{
        height?: string;
        width?: string;
        rounded?: string;
    }>(),
    {
        height: 'h-4',
        width: 'w-full',
        rounded: 'rounded-lg',
    },
);
</script>

<template>
    <div :class="['bg-line/70 animate-pulse', height, width, rounded]" aria-hidden="true" />
</template>
