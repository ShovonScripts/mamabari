<script setup lang="ts">
import { computed } from 'vue';
import { formatPence } from '@/Composables/useFormatPrice';

const props = withDefaults(
    defineProps<{
        pricePence: number;
        compareAtPence?: number | null;
        size?: 'sm' | 'md' | 'lg';
    }>(),
    {
        compareAtPence: null,
        size: 'md',
    },
);

const isOnSale = computed(
    () => props.compareAtPence !== null && props.compareAtPence > props.pricePence,
);

const sizeClasses = computed(() => {
    switch (props.size) {
        case 'sm':
            return 'text-sm';
        case 'lg':
            return 'text-xl';
        case 'md':
        default:
            return 'text-base';
    }
});
</script>

<template>
    <div class="inline-flex flex-wrap items-baseline gap-2">
        <span :class="['font-semibold', isOnSale ? 'text-brand-red' : 'text-ink', sizeClasses]">
            {{ formatPence(pricePence) }}
        </span>
        <span
            v-if="isOnSale && compareAtPence"
            class="text-sm text-stone-400 line-through"
            aria-label="Original price"
        >
            {{ formatPence(compareAtPence) }}
        </span>
    </div>
</template>
