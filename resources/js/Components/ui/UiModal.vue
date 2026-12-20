<script setup lang="ts">
import { onMounted, onUnmounted, watch } from 'vue';
import { X } from 'lucide-vue-next';

interface Props {
    open: boolean;
    title?: string;
    maxWidth?: 'sm' | 'md' | 'lg' | 'xl';
}

const props = withDefaults(defineProps<Props>(), {
    title: undefined,
    maxWidth: 'md',
});

const emit = defineEmits<{
    close: [];
}>();

const widthClass: Record<NonNullable<Props['maxWidth']>, string> = {
    sm: 'max-w-sm',
    md: 'max-w-md',
    lg: 'max-w-lg',
    xl: 'max-w-2xl',
};

function handleKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && props.open) {
        emit('close');
    }
}

watch(
    () => props.open,
    (isOpen) => {
        document.body.style.overflow = isOpen ? 'hidden' : '';
    },
);

onMounted(() => window.addEventListener('keydown', handleKeydown));
onUnmounted(() => {
    window.removeEventListener('keydown', handleKeydown);
    document.body.style.overflow = '';
});
</script>

<template>
    <Teleport to="body">
        <div
            v-if="open"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            :aria-label="title"
        >
            <div
                class="bg-ink/50 fixed inset-0 backdrop-blur-[2px] transition-opacity"
                @click="emit('close')"
            />
            <div
                :class="[
                    'bg-paper border-line relative z-10 w-full rounded-xl border p-6 shadow-xl',
                    widthClass[maxWidth],
                ]"
            >
                <div class="mb-4 flex items-center justify-between gap-4">
                    <h2 v-if="title" class="text-ink font-serif text-xl font-semibold">
                        {{ title }}
                    </h2>
                    <button
                        type="button"
                        class="hover:bg-sand hover:text-ink ml-auto inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-lg text-stone-600"
                        aria-label="Close dialog"
                        @click="emit('close')"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <slot />
            </div>
        </div>
    </Teleport>
</template>
