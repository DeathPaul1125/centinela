<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { useForm } from '@inertiajs/vue3';

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <form class="card" @submit.prevent="submit">
        <div class="card-header">
            <h2 class="card-title">Contraseña</h2>
            <p class="card-subtitle">Usa una contraseña larga que no uses en otro sitio.</p>
        </div>
        <div class="card-body space-y-5">
            <div>
                <label for="current_password" class="form-label">Contraseña actual</label>
                <input id="current_password" v-model="form.current_password" type="password" autocomplete="current-password" class="form-input" />
                <InputError :message="form.errors.current_password" />
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="password" class="form-label">Contraseña nueva</label>
                    <input id="password" v-model="form.password" type="password" autocomplete="new-password" class="form-input" />
                    <InputError :message="form.errors.password" />
                </div>
                <div>
                    <label for="password_confirmation" class="form-label">Repite la contraseña</label>
                    <input id="password_confirmation" v-model="form.password_confirmation" type="password" autocomplete="new-password" class="form-input" />
                    <InputError :message="form.errors.password_confirmation" />
                </div>
            </div>
        </div>
        <div class="flex items-center justify-end gap-3 border-t border-gray-200 px-5 py-4">
            <span v-if="form.recentlySuccessful" role="status" class="text-sm text-teal-700">Contraseña cambiada</span>
            <button type="submit" class="btn btn-primary" :disabled="form.processing">Cambiar contraseña</button>
        </div>
    </form>
</template>
