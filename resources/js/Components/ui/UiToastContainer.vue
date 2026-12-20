<script setup lang="ts">
import { CheckCircle2, AlertCircle, Info, X } from 'lucide-vue-next';
import { useToast } from '@/Composables/useToast';

const { toasts, dismiss } = useToast();
</script>

<template>
    <div
        class="pointer-events-none fixed right-4 bottom-4 z-50 flex w-full max-w-sm flex-col gap-2"
        aria-live="polite"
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
            <AlertCircle v-else-if="toast.variant === 'error'" class="mt-0.5 h-5 w-5 shrink-0" />
            <Info v-else class="mt-0.5 h-5 w-5 shrink-0" />
            <p class="flex-1 text-sm font-medium">{{ toast.message }}</p>
            <button
                type="button"
                class="cursor-pointer opacity-70 hover:opacity-100"
                aria-label="Dismiss notification"
                @click="dismiss(toast.id)"
            >
                <X class="h-4 w-4" />
            </button>
        </div>
    </div>
</template>
