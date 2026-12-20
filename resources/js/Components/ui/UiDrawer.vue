<script setup lang="ts">
import { onMounted, onUnmounted, watch } from 'vue';
import { X } from 'lucide-vue-next';

interface Props {
    open: boolean;
    title?: string;
    side?: 'left' | 'right';
}

const props = withDefaults(defineProps<Props>(), {
    title: undefined,
    side: 'right',
});

const emit = defineEmits<{
    close: [];
}>();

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
            class="fixed inset-0 z-50 flex"
            :class="side === 'right' ? 'justify-end' : 'justify-start'"
            role="dialog"
            aria-modal="true"
            :aria-label="title"
        >
            <div class="bg-ink/50 fixed inset-0 backdrop-blur-[2px]" @click="emit('close')" />
            <div
                class="bg-paper border-line relative z-10 flex h-full w-full max-w-md flex-col border-l shadow-2xl"
            >
                <div class="border-line flex items-center justify-between border-b px-5 py-4">
                    <h2 v-if="title" class="text-ink font-serif text-lg font-semibold">
                        {{ title }}
                    </h2>
                    <button
                        type="button"
                        class="hover:bg-sand hover:text-ink ml-auto inline-flex h-10 w-10 cursor-pointer items-center justify-center rounded-lg text-stone-600"
                        aria-label="Close panel"
                        @click="emit('close')"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <div class="flex-1 overflow-y-auto p-5">
                    <slot />
                </div>
                <div v-if="$slots.footer" class="border-line border-t p-5">
                    <slot name="footer" />
                </div>
            </div>
        </div>
    </Teleport>
</template>
