<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

const form = useForm({
    password: '',
});

const submit = () => {
    form.post(route('password.confirm'), {
        onFinish: () => form.reset(),
    });
};
</script>

<template>
    <AuthLayout title="Confirma tu contraseña" description="Es una zona protegida: escribe tu contraseña para continuar.">
        <Head title="Confirmar contraseña" />

        <form class="space-y-5" @submit.prevent="submit">
            <div>
                <label for="password" class="form-label">Contraseña</label>
                <input id="password" v-model="form.password" type="password" required autofocus autocomplete="current-password" class="form-input py-2.5" />
                <InputError :message="form.errors.password" />
            </div>

            <button type="submit" class="btn btn-primary w-full py-2.5" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="size-4 animate-spin" />
                Continuar
            </button>
        </form>
    </AuthLayout>
</template>
