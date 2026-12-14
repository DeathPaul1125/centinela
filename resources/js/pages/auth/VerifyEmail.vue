<script setup lang="ts">
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

defineProps<{
    status?: string;
}>();

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};
</script>

<template>
    <AuthLayout title="Verifica tu correo" description="Abre el enlace que te enviamos por correo para terminar.">
        <Head title="Verificar correo" />

        <div v-if="status === 'verification-link-sent'" role="status" class="mb-4 rounded-lg border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-800">
            Te enviamos un enlace nuevo.
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <button type="submit" class="btn btn-primary w-full py-2.5" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="size-4 animate-spin" />
                Reenviar el correo
            </button>
            <Link :href="route('logout')" method="post" as="button" class="btn btn-outline w-full">Cerrar sesión</Link>
        </form>
    </AuthLayout>
</template>
