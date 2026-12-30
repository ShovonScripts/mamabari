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

let previouslyFocused: HTMLElement | null = null;

const widthClass: Record<NonNullable<Props['maxWidth']>, string> = {
    sm: 'max-w-sm',
    md: 'max-w-md',
    lg: 'max-w-lg',
    xl: 'max-w-3xl',
};

function handleKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && props.open) {
        emit('close');
    }
}

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            previouslyFocused = document.activeElement as HTMLElement | null;
            document.body.style.overflow = 'hidden';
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
            enter-active-class="transition-opacity duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150 ease-out"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="open"
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
                role="dialog"
                aria-modal="true"
                :aria-label="title"
            >
                <div class="bg-ink/50 fixed inset-0 backdrop-blur-[2px]" @click="emit('close')" />
                <Transition
                    appear
                    enter-active-class="transition-[transform,opacity] duration-200 ease-[cubic-bezier(0.23,1,0.32,1)]"
                    enter-from-class="translate-y-2 scale-[0.96] opacity-0"
                    enter-to-class="translate-y-0 scale-100 opacity-100"
                    leave-active-class="transition-[transform,opacity] duration-150 ease-out"
                    leave-from-class="translate-y-0 scale-100 opacity-100"
                    leave-to-class="translate-y-1 scale-[0.97] opacity-0"
                >
                    <div
                        :class="[
                            'bg-paper border-line relative z-10 max-h-[90vh] w-full overflow-y-auto rounded-2xl border p-6 shadow-2xl',
                            widthClass[maxWidth],
                        ]"
                    >
                        <div class="mb-4 flex items-center justify-between gap-4">
                            <h2 v-if="title" class="text-ink font-serif text-xl font-semibold">
                                {{ title }}
                            </h2>
                            <button
                                type="button"
                                class="hover:bg-sand hover:text-ink ml-auto inline-flex h-10 w-10 cursor-pointer items-center justify-center rounded-lg text-stone-600 transition-colors active:scale-95"
                                aria-label="Close dialog"
                                @click="emit('close')"
                            >
                                <X class="h-5 w-5" />
                            </button>
                        </div>
                        <slot />
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>
