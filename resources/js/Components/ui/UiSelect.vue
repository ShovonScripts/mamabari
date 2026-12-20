<script setup lang="ts">
import { computed, useId } from 'vue';

export interface SelectOption {
    value: string | number;
    label: string;
    disabled?: boolean;
}

interface Props {
    modelValue: string | number | null | undefined;
    options: SelectOption[];
    label?: string;
    placeholder?: string;
    error?: string;
    required?: boolean;
    disabled?: boolean;
    id?: string;
}

const props = withDefaults(defineProps<Props>(), {
    label: undefined,
    placeholder: undefined,
    error: undefined,
    required: false,
    disabled: false,
    id: undefined,
});

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const generatedId = useId();
const selectId = computed(() => props.id ?? `select-${generatedId}`);
</script>

<template>
    <div class="w-full">
        <label v-if="label" :for="selectId" class="text-ink mb-1.5 block text-sm font-medium">
            {{ label }}
            <span v-if="required" class="text-brand-red" aria-hidden="true">*</span>
        </label>
        <select
            :id="selectId"
            :value="modelValue ?? ''"
            :required="required"
            :disabled="disabled"
            :aria-invalid="Boolean(error)"
            :class="[
                'bg-paper text-ink min-h-[44px] w-full rounded-lg border px-3.5 py-2.5 text-sm transition-colors duration-150 disabled:cursor-not-allowed disabled:opacity-60',
                error
                    ? 'border-brand-red focus:border-brand-red'
                    : 'border-line focus:border-brand-green',
            ]"
            @change="emit('update:modelValue', ($event.target as HTMLSelectElement).value)"
        >
            <option v-if="placeholder" value="" disabled>{{ placeholder }}</option>
            <option
                v-for="option in options"
                :key="option.value"
                :value="option.value"
                :disabled="option.disabled"
            >
                {{ option.label }}
            </option>
        </select>
        <p v-if="error" class="text-brand-red mt-1 text-xs" role="alert">{{ error }}</p>
    </div>
</template>
