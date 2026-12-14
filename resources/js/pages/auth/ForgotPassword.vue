<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

defineProps<{
    status?: string;
}>();

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <AuthLayout title="Recuperar contraseña" description="Te enviaremos un enlace para crear una nueva.">
        <Head title="Recuperar contraseña" />

        <div v-if="status" role="status" class="mb-4 rounded-lg border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-800">{{ status }}</div>

        <form class="space-y-5" @submit.prevent="submit">
            <div>
                <label for="email" class="form-label">Correo</label>
                <input id="email" v-model="form.email" type="email" required autofocus autocomplete="email" class="form-input py-2.5" />
                <InputError :message="form.errors.email" />
            </div>

            <button type="submit" class="btn btn-primary w-full py-2.5" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="size-4 animate-spin" />
                Enviar enlace
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-gray-600"><Link :href="route('login')" class="link">Volver a iniciar sesión</Link></p>
    </AuthLayout>
</template>
