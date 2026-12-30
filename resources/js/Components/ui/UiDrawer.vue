<script setup lang="ts">
import { nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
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

const closeButtonRef = ref<HTMLButtonElement | null>(null);
let previouslyFocused: HTMLElement | null = null;

function handleKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && props.open) {
        emit('close');
    }
}

watch(
    () => props.open,
    async (isOpen) => {
        if (isOpen) {
            previouslyFocused = document.activeElement as HTMLElement | null;
            document.body.style.overflow = 'hidden';
            await nextTick();
            closeButtonRef.value?.focus();
        } else {
            document.body.style.overflow = '';
            previouslyFocused?.focus();
            previouslyFocused = null;
        }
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
        <Transition
            enter-active-class="transition-opacity duration-220 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-180 ease-out"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="open"
                class="fixed inset-0 z-50 flex"
                :class="side === 'right' ? 'justify-end' : 'justify-start'"
                role="dialog"
                aria-modal="true"
                :aria-label="title"
            >
                <div class="bg-ink/50 fixed inset-0 backdrop-blur-[2px]" @click="emit('close')" />
                <Transition
                    appear
                    :enter-active-class="'transition-transform duration-[280ms] ease-[cubic-bezier(0.32,0.72,0,1)]'"
                    :enter-from-class="side === 'right' ? 'translate-x-full' : '-translate-x-full'"
                    enter-to-class="translate-x-0"
                    :leave-active-class="'transition-transform duration-200 ease-out'"
                    leave-from-class="translate-x-0"
                    :leave-to-class="side === 'right' ? 'translate-x-full' : '-translate-x-full'"
                >
                    <div
                        :class="[
                            'bg-paper border-line relative z-10 flex h-full w-full max-w-md flex-col shadow-2xl',
                            side === 'right' ? 'border-l' : 'border-r',
                        ]"
                    >
                        <div
                            class="border-line flex items-center justify-between border-b px-5 py-4"
                        >
                            <h2 v-if="title" class="text-ink font-serif text-lg font-semibold">
                                {{ title }}
                            </h2>
                            <button
                                ref="closeButtonRef"
                                type="button"
                                class="hover:bg-sand hover:text-ink ml-auto inline-flex h-11 w-11 cursor-pointer items-center justify-center rounded-lg text-stone-600 transition-colors active:scale-95"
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
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>
