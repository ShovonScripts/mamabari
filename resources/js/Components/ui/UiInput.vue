<script setup lang="ts">
import { computed, ref, useId } from 'vue';

interface Props {
    modelValue: string | number | null | undefined;
    label?: string;
    type?: string;
    placeholder?: string;
    error?: string;
    hint?: string;
    required?: boolean;
    disabled?: boolean;
    autocomplete?: string;
    min?: string | number;
    max?: string | number;
    step?: string | number;
    id?: string;
}

const props = withDefaults(defineProps<Props>(), {
    label: undefined,
    type: 'text',
    placeholder: '',
    error: undefined,
    hint: undefined,
    required: false,
    disabled: false,
    autocomplete: undefined,
    min: undefined,
    max: undefined,
    step: undefined,
    id: undefined,
});

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const inputEl = ref<HTMLInputElement | null>(null);
const generatedId = useId();
const inputId = computed(() => props.id ?? `input-${generatedId}`);

defineExpose({
    focus: () => inputEl.value?.focus(),
});
</script>

<template>
    <div class="w-full">
        <label v-if="label" :for="inputId" class="text-ink mb-1.5 block text-sm font-medium">
            {{ label }}
            <span v-if="required" class="text-brand-red" aria-hidden="true">*</span>
        </label>
        <input
            :id="inputId"
            ref="inputEl"
            :type="type"
            :value="modelValue ?? ''"
            :placeholder="placeholder"
            :required="required"
            :disabled="disabled"
            :autocomplete="autocomplete"
            :min="min"
            :max="max"
            :step="step"
            :aria-invalid="Boolean(error)"
            :aria-describedby="error ? `${inputId}-error` : hint ? `${inputId}-hint` : undefined"
            :class="[
                'bg-paper text-ink min-h-[44px] w-full rounded-lg border px-3.5 py-2.5 text-sm transition-colors duration-150 placeholder:text-stone-400 disabled:cursor-not-allowed disabled:opacity-60',
                error
                    ? 'border-brand-red focus:border-brand-red'
                    : 'border-line focus:border-brand-green',
            ]"
            @input="emit('update:modelValue', ($event.target as HTMLInputElement).value)"
        />
        <p v-if="error" :id="`${inputId}-error`" class="text-brand-red mt-1 text-xs" role="alert">
            {{ error }}
        </p>
        <p v-else-if="hint" :id="`${inputId}-hint`" class="mt-1 text-xs text-stone-600">
            {{ hint }}
        </p>
    </div>
</template>
