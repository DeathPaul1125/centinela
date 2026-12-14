<script setup lang="ts">
import Pagination from '@/components/Pagination.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { daysUntil, fmtDate } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import type { License, Paginated } from '@/types/licenses';
import { Head, Link, router } from '@inertiajs/vue3';
import { KeyRound, Plus, Search } from 'lucide-vue-next';
import { ref } from 'vue';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Licencias', href: '/licencias' }];

const props = defineProps<{
    licenses: Paginated<License>;
    filters: { search: string; status: string };
}>();

const search = ref(props.filters.search);
const status = ref(props.filters.status);

const tabs = [
    { value: '', label: 'Todas' },
    { value: 'active', label: 'Activas' },
    { value: 'expired', label: 'Vencidas' },
    { value: 'suspended', label: 'Suspendidas' },
    { value: 'revoked', label: 'Revocadas' },
];

const apply = () => {
    router.get(route('licenses.index'), { search: search.value || undefined, status: status.value || undefined }, { preserveState: true, replace: true });
};

const setStatus = (value: string) => {
    status.value = value;
    apply();
};

const open = (l: License) => router.visit(route('licenses.show', l.id));
</script>

<template>
    <Head title="Licencias" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="page-title">Licencias</h1>
                <p class="mt-1 text-sm text-gray-500">Claves emitidas y su estado.</p>
            </div>
            <Link :href="route('licenses.create')" class="btn btn-primary"><Plus class="size-4" /> Nueva licencia</Link>
        </div>

        <section class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-5 py-4">
                <div class="flex flex-wrap gap-1" role="group" aria-label="Filtrar por estado">
                    <button
                        v-for="tab in tabs"
                        :key="tab.value"
                        type="button"
                        class="rounded-lg px-3 py-1.5 text-sm font-medium transition"
                        :class="status === tab.value ? 'bg-brand/10 text-brand' : 'text-gray-600 hover:bg-gray-100'"
                        :aria-pressed="status === tab.value"
                        @click="setStatus(tab.value)"
                    >
                        {{ tab.label }}
                    </button>
                </div>
                <form class="flex w-full gap-2 sm:w-auto" @submit.prevent="apply">
                    <div class="relative w-full sm:w-72">
                        <Search class="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-gray-400" />
                        <input v-model="search" type="search" class="form-input ps-9" placeholder="Cliente, clave o número" aria-label="Buscar licencias" />
                    </div>
                    <button type="submit" class="btn btn-outline">Buscar</button>
                </form>
            </div>

            <div v-if="licenses.data.length" class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Licencia</th>
                            <th>Cliente</th>
                            <th>Plan</th>
                            <th class="!text-end">Equipos</th>
                            <th>Vence</th>
                            <th class="!text-end">Servidores</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="l in licenses.data" :key="l.id" class="cursor-pointer hover:bg-gray-50" @click="open(l)">
                            <td>
                                <Link :href="route('licenses.show', l.id)" class="link" @click.stop>{{ l.code }}</Link>
                                <span class="block font-mono text-xs text-gray-500">{{ l.license_key }}</span>
                            </td>
                            <td class="font-medium !text-gray-900">{{ l.customer?.name }}</td>
                            <td class="capitalize">{{ l.plan }}</td>
                            <td class="text-end">{{ l.max_agents ?? 'Sin límite' }}</td>
                            <td class="whitespace-nowrap">
                                {{ fmtDate(l.expires_at, 'Perpetua') }}
                                <span
                                    v-if="l.effective_status === 'active' && l.expires_at && (daysUntil(l.expires_at) ?? 99) <= 30"
                                    class="block text-xs font-medium text-amber-700"
                                    >en {{ daysUntil(l.expires_at) }} días</span
                                >
                            </td>
                            <td class="text-end">{{ l.active_activations_count }} / {{ l.max_activations }}</td>
                            <td><StatusBadge :status="l.effective_status" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-else class="flex flex-col items-center px-5 py-14 text-center">
                <span class="flex size-12 items-center justify-center rounded-full bg-gray-100 text-gray-500"><KeyRound class="size-6" /></span>
                <p class="mt-4 font-medium text-gray-800">{{ filters.search || filters.status ? 'Ninguna licencia coincide con el filtro' : 'Todavía no hay licencias' }}</p>
                <p class="mt-1 text-sm text-gray-500">{{ filters.search || filters.status ? 'Cambia el estado o la búsqueda.' : 'Crea la primera y entrega la clave a tu cliente.' }}</p>
                <Link v-if="!filters.search && !filters.status" :href="route('licenses.create')" class="btn btn-primary mt-5"><Plus class="size-4" /> Nueva licencia</Link>
            </div>

            <Pagination :page="licenses" />
        </section>
    </AppLayout>
</template>
