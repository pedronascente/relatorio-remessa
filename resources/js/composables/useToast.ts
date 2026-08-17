import { reactive } from 'vue';

export type ToastType = 'success' | 'error' | 'info';

export interface ToastMessage {
    id: number;
    type: ToastType;
    message: string;
}

const toasts = reactive<ToastMessage[]>([]);

export function useToast() {
    function push(type: ToastType, message: string) {
        const toast = { id: Date.now() + Math.random(), type, message };
        toasts.push(toast);
        window.setTimeout(() => dismiss(toast.id), 3800);
    }

    function dismiss(id: number) {
        const index = toasts.findIndex((toast) => toast.id === id);

        if (index >= 0) {
            toasts.splice(index, 1);
        }
    }

    return {
        toasts,
        success: (message: string) => push('success', message),
        error: (message: string) => push('error', message),
        info: (message: string) => push('info', message),
        dismiss,
    };
}
