<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { daysUntil, fmtDate, fmtDateTime } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import type { License, LicenseEvent } from '@/types/licenses';
import { Head, Link } from '@inertiajs/vue3';
import { Building2, CalendarClock, CircleAlert, KeyRound, Plus, Server } from 'lucide-vue-next';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Resumen', href: '/dashboard' }];

defineProps<{
    stats: { customers: number; licenses: number; active: number; expiring: number; expired: number; activations: number };
    expiring: License[];
    events: LicenseEvent[];
    signer: { configured: boolean; public_key: string | null };
    apiUrl: string;
}>();
</script>

<template>
    <Head title="Resumen" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div v-if="!signer.configured" role="alert" class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <CircleAlert class="mt-0.5 size-4 shrink-0" />
            <span>
                <strong>Falta la clave de firma.</strong> Este servidor no puede emitir licencias hasta que configures
                <code>LICENSE_PRIVATE_KEY</code> en el archivo <code>.env</code>.
            </span>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="page-title">Resumen</h1>
                <p class="mt-1 text-sm text-gray-500">Estado de las licencias de Centinela.</p>
            </div>
            <Link :href="route('licenses.create')" class="btn btn-primary"><Plus class="size-4" /> Nueva licencia</Link>
        </div>

        <!-- Indicadores -->
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <Link :href="route('licenses.index', { status: 'active' })" class="card flex items-center gap-4 p-5 transition hover:shadow-md">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-brand/10 text-brand"><KeyRound class="size-5" /></span>
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Licencias activas</p>
                    <p class="mt-1 text-2xl font-semibold text-gray-900">{{ stats.active }}</p>
                    <p class="text-xs text-gray-500">de {{ stats.licenses }} emitidas</p>
                </div>
            </Link>
            <Link :href="route('licenses.index', { status: 'expired' })" class="card flex items-center gap-4 p-5 transition hover:shadow-md">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700"><CalendarClock class="size-5" /></span>
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Vencen en 30 días</p>
                    <p class="mt-1 text-2xl font-semibold text-gray-900">{{ stats.expiring }}</p>
                    <p class="text-xs text-gray-500">{{ stats.expired }} ya vencidas</p>
                </div>
            </Link>
            <div class="card flex items-center gap-4 p-5">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-teal-100 text-teal-700"><Server class="size-5" /></span>
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Servidores activados</p>
                    <p class="mt-1 text-2xl font-semibold text-gray-900">{{ stats.activations }}</p>
                    <p class="text-xs text-gray-500">instalaciones conectadas</p>
                </div>
            </div>
            <Link :href="route('customers.index')" class="card flex items-center gap-4 p-5 transition hover:shadow-md">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700"><Building2 class="size-5" /></span>
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Clientes</p>
                    <p class="mt-1 text-2xl font-semibold text-gray-900">{{ stats.customers }}</p>
                    <p class="text-xs text-gray-500">registrados</p>
                </div>
            </Link>
        </div>

        <div class="grid items-start gap-6 lg:grid-cols-2">
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Próximas a vencer</h2>
                    <p class="card-subtitle">Licencias que vencen en los próximos 30 días.</p>
                </div>
                <p v-if="!expiring.length" class="card-body text-sm text-gray-500">Ninguna licencia vence en los próximos 30 días.</p>
                <ul v-else class="divide-y divide-gray-200">
                    <li v-for="l in expiring" :key="l.id">
                        <Link :href="route('licenses.show', l.id)" class="flex items-center justify-between gap-3 px-5 py-3 text-sm hover:bg-gray-50">
                            <span class="min-w-0">
                                <span class="block truncate font-medium text-gray-800">{{ l.customer?.name }}</span>
                                <span class="text-xs text-gray-500">{{ l.code }} · {{ l.plan }}</span>
                            </span>
                            <span class="shrink-0 text-end">
                                <span class="block text-gray-800">{{ fmtDate(l.expires_at) }}</span>
                                <span class="text-xs font-medium text-amber-700">en {{ daysUntil(l.expires_at) }} días</span>
                            </span>
                        </Link>
                    </li>
                </ul>
            </section>

            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Actividad reciente</h2>
                    <p class="card-subtitle">Activaciones, rechazos y cambios.</p>
                </div>
                <p v-if="!events.length" class="card-body text-sm text-gray-500">Todavía no hay actividad.</p>
                <ul v-else class="divide-y divide-gray-200">
                    <li v-for="e in events" :key="e.id">
                        <Link :href="route('licenses.show', e.license_id)" class="flex items-start gap-3 px-5 py-3 text-sm hover:bg-gray-50">
                            <span class="mt-1.5 size-2 shrink-0 rounded-full" :class="e.type === 'rejected' ? 'bg-red-500' : 'bg-brand'"></span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-medium text-gray-800">{{ e.license?.customer?.name ?? 'Licencia' }}</span>
                                <span :class="e.type === 'rejected' ? 'text-red-700' : 'text-gray-500'">{{ e.message }}</span>
                            </span>
                            <span class="shrink-0 text-xs text-gray-400">{{ fmtDateTime(e.created_at) }}</span>
                        </Link>
                    </li>
                </ul>
            </section>
        </div>

        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Conexión con Centinela</h2>
                <p class="card-subtitle">Datos para que cada instalación valide su licencia contra este servidor.</p>
            </div>
            <div class="card-body grid gap-5 text-sm lg:grid-cols-2">
                <div>
                    <p class="text-gray-600">En el <code>centinela.env</code> de cada instalación:</p>
                    <pre class="mt-2 overflow-x-auto rounded-lg bg-gray-900 px-4 py-3 font-mono text-xs text-gray-100">LICENSE_SERVER_URL={{ apiUrl }}</pre>
                </div>
                <div v-if="signer.public_key">
                    <p class="text-gray-600">Clave pública de firma (debe ser la que lleva compilada el programa):</p>
                    <pre class="mt-2 overflow-x-auto rounded-lg bg-gray-900 px-4 py-3 font-mono text-xs text-gray-100">{{ signer.public_key }}</pre>
                </div>
            </div>
        </section>
    </AppLayout>
</template>
