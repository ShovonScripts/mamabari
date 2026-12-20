<script setup lang="ts">
import { computed } from 'vue';

interface Props {
    variant?: 'neutral' | 'green' | 'red' | 'gold';
}

const props = withDefaults(defineProps<Props>(), {
    variant: 'neutral',
});

const classes = computed(() => {
    switch (props.variant) {
        case 'green':
            return 'bg-brand-green-soft text-brand-green';
        case 'red':
            return 'bg-brand-red-soft text-brand-red';
        case 'gold':
            return 'bg-brand-gold-soft text-brand-gold';
        case 'neutral':
        default:
            return 'bg-sand text-stone-600';
    }
});
</script>

<template>
    <span
        :class="[
            'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
            classes,
        ]"
    >
        <slot />
    </span>
</template>
