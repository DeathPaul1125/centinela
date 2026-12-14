<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <AuthLayout title="Crear administrador" description="Es la única cuenta que se puede registrar; después el registro se cierra.">
        <Head title="Crear administrador" />

        <form class="space-y-5" @submit.prevent="submit">
            <div>
                <label for="name" class="form-label">Nombre</label>
                <input id="name" v-model="form.name" required autofocus autocomplete="name" class="form-input py-2.5" />
                <InputError :message="form.errors.name" />
            </div>
            <div>
                <label for="email" class="form-label">Correo</label>
                <input id="email" v-model="form.email" type="email" required autocomplete="email" class="form-input py-2.5" />
                <InputError :message="form.errors.email" />
            </div>
            <div>
                <label for="password" class="form-label">Contraseña</label>
                <input id="password" v-model="form.password" type="password" required autocomplete="new-password" class="form-input py-2.5" />
                <p class="form-hint">Mínimo 8 caracteres.</p>
                <InputError :message="form.errors.password" />
            </div>
            <div>
                <label for="password_confirmation" class="form-label">Repite la contraseña</label>
                <input id="password_confirmation" v-model="form.password_confirmation" type="password" required autocomplete="new-password" class="form-input py-2.5" />
                <InputError :message="form.errors.password_confirmation" />
            </div>

            <button type="submit" class="btn btn-primary w-full py-2.5" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="size-4 animate-spin" />
                Crear cuenta
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-gray-600">¿Ya tienes cuenta? <Link :href="route('login')" class="link">Inicia sesión</Link></p>
    </AuthLayout>
</template>
