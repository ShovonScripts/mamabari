<script setup lang="ts">
import { Star } from 'lucide-vue-next';

withDefaults(
    defineProps<{
        rating: number;
        count?: number;
    }>(),
    {
        count: undefined,
    },
);
</script>

<template>
    <div class="inline-flex items-center gap-1.5">
        <div class="flex items-center gap-0.5" :aria-label="`Rated ${rating.toFixed(1)} out of 5`">
            <Star
                v-for="star in 5"
                :key="star"
                class="h-4 w-4"
                :class="
                    star <= Math.round(rating)
                        ? 'fill-brand-gold text-brand-gold'
                        : 'text-line fill-transparent'
                "
            />
        </div>
        <span v-if="count !== undefined" class="text-xs text-stone-600">({{ count }})</span>
    </div>
</template>
