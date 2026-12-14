<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

const props = defineProps<{
    token: string;
    email: string;
}>();

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <AuthLayout title="Nueva contraseña" description="Escribe la contraseña que usarás a partir de ahora.">
        <Head title="Nueva contraseña" />

        <form class="space-y-5" @submit.prevent="submit">
            <div>
                <label for="email" class="form-label">Correo</label>
                <input id="email" v-model="form.email" type="email" readonly autocomplete="email" class="form-input bg-gray-50 py-2.5" />
                <InputError :message="form.errors.email" />
            </div>
            <div>
                <label for="password" class="form-label">Contraseña nueva</label>
                <input id="password" v-model="form.password" type="password" required autofocus autocomplete="new-password" class="form-input py-2.5" />
                <InputError :message="form.errors.password" />
            </div>
            <div>
                <label for="password_confirmation" class="form-label">Repite la contraseña</label>
                <input id="password_confirmation" v-model="form.password_confirmation" type="password" required autocomplete="new-password" class="form-input py-2.5" />
                <InputError :message="form.errors.password_confirmation" />
            </div>

            <button type="submit" class="btn btn-primary w-full py-2.5" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="size-4 animate-spin" />
                Guardar contraseña
            </button>
        </form>
    </AuthLayout>
</template>
