<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { confirmAction } from '@/composables/useConfirm';
import AppLayout from '@/layouts/AppLayout.vue';
import { applyTheme, isHex, type ThemeColors } from '@/lib/theme';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Check, RotateCcw } from 'lucide-vue-next';
import { onBeforeUnmount, watch } from 'vue';

const props = defineProps<{
    colors: ThemeColors;
    defaults: ThemeColors;
    presets: (ThemeColors & { name: string })[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Colores', href: '/settings/colores' }];

const form = useForm<ThemeColors>({ ...props.colors });

const fields: { key: keyof ThemeColors; label: string; hint: string }[] = [
    { key: 'sidebar', label: 'Barra lateral', hint: 'Fondo del menú y del panel de inicio de sesión. El texto se ajusta solo para que se lea.' },
    { key: 'primary', label: 'Color de acento', hint: 'Botones principales, enlaces y elementos resaltados.' },
    { key: 'content', label: 'Fondo del contenido', hint: 'El área de trabajo detrás de las tarjetas. Conviene un tono claro.' },
];

// Vista previa en vivo: los cambios se ven en toda la pagina antes de guardar.
watch(() => ({ ...form.data() }), applyTheme, { deep: true });

// Si se sale sin guardar, vuelven los colores guardados.
let saved: ThemeColors = { ...props.colors };
onBeforeUnmount(() => applyTheme(saved));

const usePreset = (preset: ThemeColors) => {
    form.sidebar = preset.sidebar;
    form.primary = preset.primary;
    form.content = preset.content;
};

const isCurrent = (preset: ThemeColors) => preset.sidebar === form.sidebar && preset.primary === form.primary && preset.content === form.content;

const submit = () => {
    form.put(route('theme.update'), {
        preserveScroll: true,
        onSuccess: () => {
            saved = { ...form.data() };
            form.defaults();
        },
    });
};

const reset = async () => {
    const ok = await confirmAction({ title: '¿Restablecer los colores?', message: 'Vuelven la barra azul oscuro y el contenido claro.', confirmText: 'Restablecer' });
    if (!ok) return;
    router.delete(route('theme.destroy'), {
        preserveScroll: true,
        onSuccess: () => {
            saved = { ...props.defaults };
            usePreset(props.defaults);
            form.defaults();
        },
    });
};
</script>

<template>
    <Head title="Colores" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div>
            <h1 class="page-title">Colores</h1>
            <p class="mt-1 text-sm text-gray-500">Personaliza la interfaz. Los cambios se ven al instante y aplican a todos los usuarios al guardar.</p>
        </div>

        <form class="grid gap-6 xl:grid-cols-3" @submit.prevent="submit">
            <div class="space-y-6 xl:col-span-2">
                <section class="card">
                    <div class="card-header">
                        <h2 class="card-title">Combinaciones listas</h2>
                    </div>
                    <div class="card-body grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <button
                            v-for="preset in presets"
                            :key="preset.name"
                            type="button"
                            class="group rounded-xl border p-3 text-start transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand/40"
                            :class="isCurrent(preset) ? 'border-brand ring-2 ring-brand/20' : 'border-gray-200 hover:border-gray-300'"
                            :aria-pressed="isCurrent(preset)"
                            @click="usePreset(preset)"
                        >
                            <!-- Miniatura: barra + contenido + boton -->
                            <span class="flex h-16 overflow-hidden rounded-lg border border-gray-200" aria-hidden="true">
                                <span class="w-1/3" :style="{ backgroundColor: preset.sidebar }"></span>
                                <span class="flex flex-1 items-end justify-end p-2" :style="{ backgroundColor: preset.content }">
                                    <span class="h-3 w-8 rounded" :style="{ backgroundColor: preset.primary }"></span>
                                </span>
                            </span>
                            <span class="mt-2 flex items-center justify-between text-sm font-medium text-gray-800">
                                {{ preset.name }}
                                <Check v-if="isCurrent(preset)" class="size-4 text-brand" />
                            </span>
                        </button>
                    </div>
                </section>

                <section class="card">
                    <div class="card-header">
                        <h2 class="card-title">Colores a medida</h2>
                    </div>
                    <div class="divide-y divide-gray-200">
                        <div v-for="field in fields" :key="field.key" class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
                            <div class="min-w-0 flex-1">
                                <label :for="`color-${field.key}`" class="text-sm font-medium text-gray-800">{{ field.label }}</label>
                                <p class="text-sm text-gray-500">{{ field.hint }}</p>
                                <InputError :message="form.errors[field.key]" />
                            </div>
                            <div class="flex items-center gap-2">
                                <input
                                    :id="`color-${field.key}`"
                                    type="color"
                                    class="size-10 cursor-pointer rounded-lg border border-gray-200 bg-white p-1"
                                    :value="isHex(form[field.key]) ? form[field.key] : '#000000'"
                                    @input="form[field.key] = ($event.target as HTMLInputElement).value"
                                />
                                <input v-model.trim="form[field.key]" class="form-input w-28 font-mono uppercase" maxlength="7" :aria-label="`${field.label} en hexadecimal`" />
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Vista previa -->
            <div class="space-y-6">
                <section class="card overflow-hidden">
                    <div class="card-header">
                        <h2 class="card-title">Vista previa</h2>
                    </div>
                    <div class="flex h-56" aria-hidden="true">
                        <div class="w-2/5 space-y-2 bg-side p-3 text-side-fg">
                            <div class="mb-3 flex items-center gap-2">
                                <span class="size-5 rounded bg-brand"></span>
                                <span class="text-xs font-semibold">Centinela</span>
                            </div>
                            <div class="rounded-md bg-side-fg/15 px-2 py-1.5 text-xs font-medium">Resumen</div>
                            <div class="px-2 py-1.5 text-xs text-side-fg/70">Licencias</div>
                            <div class="px-2 py-1.5 text-xs text-side-fg/70">Clientes</div>
                        </div>
                        <div class="flex-1 space-y-2 bg-surface p-3">
                            <div class="rounded-lg border border-gray-200 bg-white p-3">
                                <div class="h-2 w-16 rounded bg-gray-300"></div>
                                <div class="mt-2 h-2 w-24 rounded bg-gray-200"></div>
                                <span class="mt-3 inline-block rounded-md bg-brand px-2.5 py-1 text-[11px] font-medium text-brand-fg">Botón</span>
                            </div>
                            <p class="text-xs"><span class="font-medium text-brand">Enlace de ejemplo</span></p>
                        </div>
                    </div>
                </section>

                <div class="flex flex-col gap-2">
                    <button type="submit" class="btn btn-primary" :disabled="form.processing || !form.isDirty">Guardar colores</button>
                    <button type="button" class="btn btn-outline" @click="reset"><RotateCcw class="size-4" /> Restablecer los de fábrica</button>
                </div>
            </div>
        </form>
    </AppLayout>
</template>
