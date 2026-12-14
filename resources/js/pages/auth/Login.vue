<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, LoaderCircle, Lock, Mail } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{
    status?: string;
    canResetPassword: boolean;
    canRegister: boolean;
}>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const showPassword = ref(false);

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <AuthLayout title="Iniciar sesión" description="Ingresa con tu correo y contraseña.">
        <Head title="Ingresar" />

        <div v-if="status" role="status" class="mb-4 rounded-lg border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-800">{{ status }}</div>

        <form class="space-y-5" @submit.prevent="submit">
            <div>
                <label for="email" class="form-label">Correo</label>
                <div class="relative">
                    <Mail class="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-gray-400" />
                    <input id="email" v-model="form.email" type="email" required autofocus autocomplete="email" class="form-input py-2.5 ps-9" placeholder="tu@correo.com" />
                </div>
                <InputError :message="form.errors.email" />
            </div>

            <div>
                <div class="mb-1.5 flex items-center justify-between">
                    <label for="password" class="text-sm font-medium text-gray-800">Contraseña</label>
                    <Link v-if="canResetPassword" :href="route('password.request')" class="link text-sm">¿La olvidaste?</Link>
                </div>
                <div class="relative">
                    <Lock class="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-gray-400" />
                    <input
                        id="password"
                        v-model="form.password"
                        :type="showPassword ? 'text' : 'password'"
                        required
                        autocomplete="current-password"
                        class="form-input px-9 py-2.5"
                    />
                    <button
                        type="button"
                        class="absolute end-2 top-1/2 -translate-y-1/2 rounded-md p-1 text-gray-400 hover:text-gray-600"
                        :aria-label="showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                        @click="showPassword = !showPassword"
                    >
                        <component :is="showPassword ? EyeOff : Eye" class="size-4" />
                    </button>
                </div>
                <InputError :message="form.errors.password" />
            </div>

            <label class="flex items-center gap-2.5 text-sm text-gray-700">
                <input v-model="form.remember" type="checkbox" class="size-4 rounded border-gray-300 text-brand focus:ring-brand/30" />
                Mantener la sesión iniciada
            </label>

            <button type="submit" class="btn btn-primary w-full py-2.5" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="size-4 animate-spin" />
                Ingresar
            </button>
        </form>

        <p v-if="canRegister" class="mt-6 rounded-lg bg-brand/5 px-4 py-3 text-center text-sm text-gray-600">
            ¿Primera vez? <Link :href="route('register')" class="link">Crea la cuenta de administrador</Link>
        </p>
    </AuthLayout>
</template>
