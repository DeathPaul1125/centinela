<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import PasswordForm from '@/components/PasswordForm.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';

defineProps<{
    mustVerifyEmail: boolean;
    status?: string;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Mi cuenta', href: '/settings/profile' }];

const user = usePage<SharedData>().props.auth.user;

const form = useForm({
    name: user.name,
    email: user.email,
});

const submit = () => {
    form.patch(route('profile.update'), { preserveScroll: true });
};
</script>

<template>
    <Head title="Mi cuenta" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div>
            <h1 class="page-title">Mi cuenta</h1>
            <p class="mt-1 text-sm text-gray-500">Tus datos para entrar al gestor de licencias.</p>
        </div>

        <div class="max-w-3xl space-y-6">
            <form class="card" @submit.prevent="submit">
                <div class="card-header">
                    <h2 class="card-title">Datos</h2>
                </div>
                <div class="card-body grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="name" class="form-label">Nombre</label>
                        <input id="name" v-model="form.name" required autocomplete="name" class="form-input" />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div>
                        <label for="email" class="form-label">Correo</label>
                        <input id="email" v-model="form.email" type="email" required autocomplete="username" class="form-input" />
                        <InputError :message="form.errors.email" />
                    </div>
                </div>
                <div class="flex items-center justify-end gap-3 border-t border-gray-200 px-5 py-4">
                    <span v-if="form.recentlySuccessful" role="status" class="text-sm text-teal-700">Guardado</span>
                    <button type="submit" class="btn btn-primary" :disabled="form.processing">Guardar</button>
                </div>
            </form>

            <PasswordForm />
        </div>
    </AppLayout>
</template>
