<script setup lang="ts">
import Pagination from '@/components/Pagination.vue';
import { confirmAction } from '@/composables/useConfirm';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import type { Customer, Paginated } from '@/types/licenses';
import { Head, Link, router } from '@inertiajs/vue3';
import { Building2, Pencil, Plus, Search, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Clientes', href: '/clientes' }];

const props = defineProps<{
    customers: Paginated<Customer>;
    filters: { search: string };
}>();

const search = ref(props.filters.search);

const applySearch = () => {
    router.get(route('customers.index'), { search: search.value || undefined }, { preserveState: true, replace: true });
};

const remove = async (c: Customer) => {
    if (await confirmAction({ title: `¿Eliminar a ${c.name}?`, message: 'Esta acción no se puede deshacer.', confirmText: 'Eliminar', danger: true })) {
        router.delete(route('customers.destroy', c.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Clientes" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="page-title">Clientes</h1>
                <p class="mt-1 text-sm text-gray-500">Organizaciones a las que se les emiten licencias.</p>
            </div>
            <Link :href="route('customers.create')" class="btn btn-primary"><Plus class="size-4" /> Nuevo cliente</Link>
        </div>

        <section class="card overflow-hidden">
            <form class="flex flex-wrap gap-2 border-b border-gray-200 px-5 py-4" @submit.prevent="applySearch">
                <div class="relative w-full max-w-sm">
                    <Search class="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-gray-400" />
                    <input v-model="search" type="search" class="form-input ps-9" placeholder="Buscar por nombre, NIT o correo" aria-label="Buscar clientes" />
                </div>
                <button type="submit" class="btn btn-outline">Buscar</button>
            </form>

            <div v-if="customers.data.length" class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>NIT</th>
                            <th>Contacto</th>
                            <th>Correo</th>
                            <th class="!text-end">Licencias</th>
                            <th><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="c in customers.data" :key="c.id" class="hover:bg-gray-50">
                            <td class="font-medium !text-gray-900">{{ c.name }}</td>
                            <td>{{ c.tax_id || '—' }}</td>
                            <td>
                                {{ c.contact_name || '—' }}
                                <span v-if="c.phone" class="block text-xs text-gray-500">{{ c.phone }}</span>
                            </td>
                            <td>{{ c.email || '—' }}</td>
                            <td class="text-end">
                                <Link :href="route('licenses.index', { search: c.name })" class="link">{{ c.licenses_count }}</Link>
                            </td>
                            <td class="whitespace-nowrap text-end">
                                <Link :href="route('customers.edit', c.id)" class="btn btn-ghost btn-sm" :aria-label="`Editar ${c.name}`"><Pencil class="size-4" /></Link>
                                <button type="button" class="btn btn-ghost btn-sm hover:!bg-red-50 hover:!text-red-700" :aria-label="`Eliminar ${c.name}`" @click="remove(c)">
                                    <Trash2 class="size-4" />
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-else class="flex flex-col items-center px-5 py-14 text-center">
                <span class="flex size-12 items-center justify-center rounded-full bg-gray-100 text-gray-500"><Building2 class="size-6" /></span>
                <p class="mt-4 font-medium text-gray-800">{{ filters.search ? 'Ningún cliente coincide con la búsqueda' : 'Todavía no hay clientes' }}</p>
                <p class="mt-1 text-sm text-gray-500">{{ filters.search ? 'Prueba con otro nombre, NIT o correo.' : 'Crea el primero para poder emitirle una licencia.' }}</p>
                <Link v-if="!filters.search" :href="route('customers.create')" class="btn btn-primary mt-5"><Plus class="size-4" /> Nuevo cliente</Link>
            </div>

            <Pagination :page="customers" />
        </section>
    </AppLayout>
</template>
