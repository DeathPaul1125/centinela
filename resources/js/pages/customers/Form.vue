<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import type { Customer } from '@/types/licenses';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps<{ customer: Customer | null }>();

const title = props.customer ? 'Editar cliente' : 'Nuevo cliente';
const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Clientes', href: '/clientes' },
    { title, href: '#' },
];

// Si se llega desde "nueva licencia", al guardar se vuelve a ese formulario.
const thenLicense = new URLSearchParams(window.location.search).has('licencia');

const form = useForm({
    name: props.customer?.name ?? '',
    tax_id: props.customer?.tax_id ?? '',
    contact_name: props.customer?.contact_name ?? '',
    email: props.customer?.email ?? '',
    phone: props.customer?.phone ?? '',
    notes: props.customer?.notes ?? '',
    then_license: thenLicense,
});

const submit = () => {
    if (props.customer) {
        form.put(route('customers.update', props.customer.id));
    } else {
        form.post(route('customers.store'));
    }
};
</script>

<template>
    <Head :title="title" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <h1 class="page-title">{{ title }}</h1>

        <form class="card max-w-3xl" @submit.prevent="submit">
            <div class="card-body grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="form-label">Nombre o razón social</label>
                    <input id="name" v-model="form.name" class="form-input" required autofocus />
                    <InputError :message="form.errors.name" />
                </div>
                <div>
                    <label for="tax_id" class="form-label">NIT</label>
                    <input id="tax_id" v-model="form.tax_id" class="form-input" />
                    <InputError :message="form.errors.tax_id" />
                </div>
                <div>
                    <label for="contact_name" class="form-label">Persona de contacto</label>
                    <input id="contact_name" v-model="form.contact_name" class="form-input" />
                    <InputError :message="form.errors.contact_name" />
                </div>
                <div>
                    <label for="email" class="form-label">Correo</label>
                    <input id="email" v-model="form.email" type="email" class="form-input" />
                    <InputError :message="form.errors.email" />
                </div>
                <div>
                    <label for="phone" class="form-label">Teléfono</label>
                    <input id="phone" v-model="form.phone" class="form-input" />
                    <InputError :message="form.errors.phone" />
                </div>
                <div class="sm:col-span-2">
                    <label for="notes" class="form-label">Notas</label>
                    <textarea id="notes" v-model="form.notes" rows="3" class="form-input"></textarea>
                    <InputError :message="form.errors.notes" />
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-gray-200 px-5 py-4">
                <Link :href="route('customers.index')" class="btn btn-outline">Cancelar</Link>
                <button type="submit" class="btn btn-primary" :disabled="form.processing">{{ thenLicense ? 'Guardar y crear licencia' : 'Guardar' }}</button>
            </div>
        </form>
    </AppLayout>
</template>
