import { reactive } from 'vue';

interface ConfirmOptions {
    title: string;
    message?: string;
    confirmText?: string;
    danger?: boolean;
}

// Un solo dialogo para toda la aplicacion; lo pinta ConfirmDialog.vue en el layout.
export const confirmState = reactive({
    open: false,
    title: '',
    message: '',
    confirmText: 'Confirmar',
    danger: false,
    resolve: null as ((ok: boolean) => void) | null,
});

/** Pregunta antes de una accion delicada. Resuelve true si la persona confirma. */
export function confirmAction(options: ConfirmOptions): Promise<boolean> {
    confirmState.resolve?.(false);
    return new Promise((resolve) => {
        Object.assign(confirmState, {
            open: true,
            title: options.title,
            message: options.message ?? '',
            confirmText: options.confirmText ?? 'Confirmar',
            danger: options.danger ?? false,
            resolve,
        });
    });
}

export function answerConfirm(ok: boolean) {
    confirmState.open = false;
    confirmState.resolve?.(ok);
    confirmState.resolve = null;
}
