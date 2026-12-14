<script setup lang="ts">
import { answerConfirm, confirmState } from '@/composables/useConfirm';
import { TriangleAlert } from 'lucide-vue-next';
import { nextTick, ref, watch } from 'vue';

const confirmButton = ref<HTMLButtonElement>();

watch(
    () => confirmState.open,
    async (open) => {
        if (open) {
            await nextTick();
            confirmButton.value?.focus();
        }
    },
);
</script>

<template>
    <Teleport to="body">
        <Transition enter-active-class="transition duration-150" enter-from-class="opacity-0" leave-active-class="transition duration-100" leave-to-class="opacity-0">
            <div
                v-if="confirmState.open"
                class="fixed inset-0 z-[80] flex items-end justify-center bg-gray-900/50 p-4 sm:items-center"
                @click.self="answerConfirm(false)"
                @keydown.esc="answerConfirm(false)"
            >
                <div role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" class="w-full max-w-md rounded-xl bg-white shadow-xl">
                    <div class="flex gap-4 p-5">
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-full"
                            :class="confirmState.danger ? 'bg-red-50 text-red-600' : 'bg-brand/10 text-brand'"
                        >
                            <TriangleAlert class="size-5" />
                        </span>
                        <div>
                            <h3 id="confirm-title" class="font-semibold text-gray-900">{{ confirmState.title }}</h3>
                            <p v-if="confirmState.message" class="mt-1 text-sm text-gray-600">{{ confirmState.message }}</p>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-gray-200 px-5 py-3">
                        <button type="button" class="btn btn-outline" @click="answerConfirm(false)">Cancelar</button>
                        <button
                            ref="confirmButton"
                            type="button"
                            class="btn"
                            :class="confirmState.danger ? 'btn-danger' : 'btn-primary'"
                            @click="answerConfirm(true)"
                        >
                            {{ confirmState.confirmText }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
