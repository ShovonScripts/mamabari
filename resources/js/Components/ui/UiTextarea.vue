<script setup lang="ts">
import { computed, useId } from 'vue';

interface Props {
    modelValue: string | null | undefined;
    label?: string;
    placeholder?: string;
    error?: string;
    rows?: number;
    required?: boolean;
    disabled?: boolean;
    id?: string;
}

const props = withDefaults(defineProps<Props>(), {
    label: undefined,
    placeholder: '',
    error: undefined,
    rows: 4,
    required: false,
    disabled: false,
    id: undefined,
});

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const generatedId = useId();
const textareaId = computed(() => props.id ?? `textarea-${generatedId}`);
</script>

<template>
    <div class="w-full">
        <label v-if="label" :for="textareaId" class="text-ink mb-1.5 block text-sm font-medium">
            {{ label }}
            <span v-if="required" class="text-brand-red" aria-hidden="true">*</span>
        </label>
        <textarea
            :id="textareaId"
            :rows="rows"
            :value="modelValue ?? ''"
            :placeholder="placeholder"
            :required="required"
            :disabled="disabled"
            :aria-invalid="Boolean(error)"
            :class="[
                'bg-paper text-ink w-full rounded-lg border px-3.5 py-2.5 text-sm transition-colors duration-150 placeholder:text-stone-400 disabled:cursor-not-allowed disabled:opacity-60',
                error
                    ? 'border-brand-red focus:border-brand-red'
                    : 'border-line focus:border-brand-green',
            ]"
            @input="emit('update:modelValue', ($event.target as HTMLTextAreaElement).value)"
        />
        <p v-if="error" class="text-brand-red mt-1 text-xs" role="alert">{{ error }}</p>
    </div>
</template>
