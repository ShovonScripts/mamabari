<script setup lang="ts">
import { computed, useId } from 'vue';

interface Props {
    modelValue: boolean;
    label?: string;
    disabled?: boolean;
    id?: string;
}

const props = withDefaults(defineProps<Props>(), {
    label: undefined,
    disabled: false,
    id: undefined,
});

const emit = defineEmits<{
    'update:modelValue': [value: boolean];
}>();

const generatedId = useId();
const checkboxId = computed(() => props.id ?? `checkbox-${generatedId}`);
</script>

<template>
    <label
        :for="checkboxId"
        class="inline-flex min-h-[36px] cursor-pointer items-center gap-2.5 select-none"
    >
        <input
            :id="checkboxId"
            type="checkbox"
            :checked="modelValue"
            :disabled="disabled"
            class="border-line text-brand-green focus:ring-brand-green h-4 w-4 rounded accent-[#0B5D3B]"
            @change="emit('update:modelValue', ($event.target as HTMLInputElement).checked)"
        />
        <span v-if="label" class="text-ink text-sm">{{ label }}</span>
        <slot v-else />
    </label>
</template>
