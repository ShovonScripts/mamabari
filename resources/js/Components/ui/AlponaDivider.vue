<script setup lang="ts">
withDefaults(
    defineProps<{
        variant?: 'gold' | 'multicolour';
    }>(),
    {
        variant: 'multicolour',
    },
);
</script>

<template>
    <div class="flex w-full items-center justify-center py-2" aria-hidden="true">
        <div
            class="h-px flex-1"
            :class="
                variant === 'multicolour'
                    ? 'via-brand-gold to-brand-red/60 bg-gradient-to-r from-transparent'
                    : 'to-brand-gold/60 bg-gradient-to-r from-transparent'
            "
        />
        <svg
            class="mx-3 h-7 w-24 shrink-0"
            viewBox="0 0 96 28"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
        >
            <!-- Central Alpona lotus motif -->
            <path
                d="M48 3C51 9 54 11 60 14C54 17 51 19 48 25C45 19 42 17 36 14C42 11 45 9 48 3Z"
                fill="#C9932B"
                fill-opacity="0.22"
                stroke="#C9932B"
                stroke-width="1.2"
            />
            <circle cx="48" cy="14" r="3" fill="#B92B27" />
            <circle cx="24" cy="14" r="2.2" fill="#0B5D3B" />
            <circle cx="72" cy="14" r="2.2" fill="#0B5D3B" />
            <path
                d="M6 14H18M78 14H90"
                stroke="#A84A2C"
                stroke-width="1.1"
                stroke-linecap="round"
            />
            <circle cx="12" cy="14" r="1.2" fill="#C9932B" />
            <circle cx="84" cy="14" r="1.2" fill="#C9932B" />
        </svg>
        <div
            class="h-px flex-1"
            :class="
                variant === 'multicolour'
                    ? 'via-brand-gold to-brand-red/60 bg-gradient-to-l from-transparent'
                    : 'to-brand-gold/60 bg-gradient-to-l from-transparent'
            "
        />
    </div>
</template>
