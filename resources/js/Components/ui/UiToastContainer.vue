<script setup lang="ts">
import { CheckCircle2, AlertCircle, Info, X } from 'lucide-vue-next';
import { useToast } from '@/Composables/useToast';

const { toasts, dismiss } = useToast();
</script>

<template>
    <div
        class="pointer-events-none fixed inset-x-4 bottom-4 z-50 flex flex-col gap-2 sm:right-4 sm:left-auto sm:w-full sm:max-w-sm"
        aria-live="polite"
    >
        <TransitionGroup
            enter-active-class="transition-[transform,opacity] duration-220 ease-[cubic-bezier(0.23,1,0.32,1)]"
            enter-from-class="translate-y-3 scale-[0.97] opacity-0"
            enter-to-class="translate-y-0 scale-100 opacity-100"
            leave-active-class="transition-[transform,opacity] duration-160 ease-out"
            leave-from-class="translate-y-0 scale-100 opacity-100"
            leave-to-class="translate-y-2 scale-[0.97] opacity-0"
            move-class="transition-transform duration-200 ease-out"
        >
            <div
                v-for="toast in toasts"
                :key="toast.id"
                :class="[
                    'pointer-events-auto flex items-start gap-3 rounded-xl border p-3.5 shadow-lg',
                    toast.variant === 'success'
                        ? 'border-brand-green/30 bg-brand-green-soft text-brand-green'
                        : toast.variant === 'error'
                          ? 'border-brand-red/30 bg-brand-red-soft text-brand-red'
                          : 'border-line bg-paper text-ink',
                ]"
                role="status"
            >
                <CheckCircle2 v-if="toast.variant === 'success'" class="mt-0.5 h-5 w-5 shrink-0" />
                <AlertCircle
                    v-else-if="toast.variant === 'error'"
                    class="mt-0.5 h-5 w-5 shrink-0"
                />
                <Info v-else class="mt-0.5 h-5 w-5 shrink-0" />
                <p class="flex-1 text-sm font-medium">{{ toast.message }}</p>
                <button
                    type="button"
                    class="cursor-pointer rounded p-0.5 opacity-70 transition-opacity hover:opacity-100"
                    aria-label="Dismiss notification"
                    @click="dismiss(toast.id)"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>
        </TransitionGroup>
    </div>
</template>
