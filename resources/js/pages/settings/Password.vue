<script setup lang="ts">
import PasswordForm from '@/components/PasswordForm.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Mi cuenta', href: '/settings/profile' },
    { title: 'Contraseña', href: '#' },
];
</script>

<template>
    <Head title="Contraseña" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <h1 class="page-title">Contraseña</h1>
        <div class="max-w-3xl">
            <PasswordForm />
        </div>
    </AppLayout>
</template>
