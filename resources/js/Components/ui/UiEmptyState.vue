<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import UiButton from './UiButton.vue';

defineProps<{
    title: string;
    description?: string;
    ctaLabel?: string;
    ctaHref?: string;
}>();
</script>

<template>
    <div
        class="border-line bg-paper flex flex-col items-center justify-center rounded-xl border px-6 py-12 text-center"
    >
        <div v-if="$slots.icon" class="bg-sand text-brand-green mb-4 rounded-full p-3.5">
            <slot name="icon" />
        </div>
        <h3 class="text-ink font-serif text-xl font-semibold">{{ title }}</h3>
        <p v-if="description" class="mt-2 max-w-md text-sm text-stone-600">{{ description }}</p>
        <Link v-if="ctaLabel && ctaHref" :href="ctaHref" class="mt-6">
            <UiButton>{{ ctaLabel }}</UiButton>
        </Link>
        <div v-else-if="$slots.action" class="mt-6">
            <slot name="action" />
        </div>
    </div>
</template>
