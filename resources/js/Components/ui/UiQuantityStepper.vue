<script setup lang="ts">
import { Minus, Plus } from 'lucide-vue-next';

const props = withDefaults(
    defineProps<{
        modelValue: number;
        min?: number;
        max?: number;
        disabled?: boolean;
    }>(),
    {
        min: 1,
        max: 99,
        disabled: false,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: number];
}>();

function decrement(): void {
    if (props.modelValue > props.min && !props.disabled) {
        emit('update:modelValue', props.modelValue - 1);
    }
}

function increment(): void {
    if (props.modelValue < props.max && !props.disabled) {
        emit('update:modelValue', props.modelValue + 1);
    }
}
</script>

<template>
    <div class="border-line bg-paper inline-flex items-center rounded-lg border">
        <button
            type="button"
            class="text-ink hover:bg-sand inline-flex h-11 w-11 cursor-pointer items-center justify-center rounded-l-lg disabled:cursor-not-allowed disabled:opacity-40"
            :disabled="disabled || modelValue <= min"
            aria-label="Decrease quantity"
            @click="decrement"
        >
            <Minus class="h-4 w-4" />
        </button>
        <span class="text-ink min-w-[2.5rem] text-center text-sm font-medium" aria-live="polite">
            {{ modelValue }}
        </span>
        <button
            type="button"
            class="text-ink hover:bg-sand inline-flex h-11 w-11 cursor-pointer items-center justify-center rounded-r-lg disabled:cursor-not-allowed disabled:opacity-40"
            :disabled="disabled || modelValue >= max"
            aria-label="Increase quantity"
            @click="increment"
        >
            <Plus class="h-4 w-4" />
        </button>
    </div>
</template>
