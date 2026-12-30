<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

interface Props {
    variant?: 'primary' | 'secondary' | 'ghost' | 'destructive';
    size?: 'sm' | 'md' | 'lg';
    type?: 'button' | 'submit' | 'reset';
    href?: string;
    loading?: boolean;
    disabled?: boolean;
    fullWidth?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    variant: 'primary',
    size: 'md',
    type: 'button',
    href: undefined,
    loading: false,
    disabled: false,
    fullWidth: false,
});

const variantClasses = computed(() => {
    switch (props.variant) {
        case 'secondary':
            return 'border border-line bg-paper text-ink hover:bg-sand';
        case 'ghost':
            return 'bg-transparent text-ink hover:bg-sand';
        case 'destructive':
            return 'bg-brand-red text-white hover:opacity-90';
        case 'primary':
        default:
            return 'bg-brand-green text-white hover:bg-brand-green-dark';
    }
});

const sizeClasses = computed(() => {
    switch (props.size) {
        case 'sm':
            return 'min-h-[38px] px-3.5 py-1.5 text-sm';
        case 'lg':
            return 'min-h-[48px] px-6 py-3 text-base';
        case 'md':
        default:
            return 'min-h-[44px] px-5 py-2.5 text-sm';
    }
});

const sharedClasses = computed(() => [
    'inline-flex cursor-pointer items-center justify-center gap-2 rounded-lg font-medium transition-[background-color,border-color,color,transform,opacity] duration-150 ease-[cubic-bezier(0.23,1,0.32,1)] active:scale-[0.97] disabled:cursor-not-allowed disabled:opacity-50 disabled:active:scale-100',
    variantClasses.value,
    sizeClasses.value,
    props.fullWidth ? 'w-full' : '',
]);
</script>

<template>
    <Link v-if="href && !disabled && !loading" :href="href" :class="sharedClasses">
        <slot />
    </Link>
    <button v-else :type="type" :disabled="disabled || loading" :class="sharedClasses">
        <span
            v-if="loading"
            class="h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent"
            aria-hidden="true"
        />
        <slot />
    </button>
</template>
