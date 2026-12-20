import { ref } from 'vue';

export type ToastVariant = 'success' | 'error' | 'info';

export interface ToastItem {
    id: number;
    message: string;
    variant: ToastVariant;
}

const toasts = ref<ToastItem[]>([]);
let nextId = 1;

export function useToast() {
    function show(message: string, variant: ToastVariant = 'info', durationMs = 4000): number {
        const id = nextId++;
        toasts.value.push({ id, message, variant });

        if (durationMs > 0) {
            setTimeout(() => dismiss(id), durationMs);
        }

        return id;
    }

    function dismiss(id: number): void {
        toasts.value = toasts.value.filter((t) => t.id !== id);
    }

    return {
        toasts,
        show,
        success: (message: string, durationMs = 4000) => show(message, 'success', durationMs),
        error: (message: string, durationMs = 5000) => show(message, 'error', durationMs),
        info: (message: string, durationMs = 4000) => show(message, 'info', durationMs),
        dismiss,
    };
}
