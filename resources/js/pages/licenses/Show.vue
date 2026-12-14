<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { confirmAction } from '@/composables/useConfirm';
import AppLayout from '@/layouts/AppLayout.vue';
import { daysUntil, fmtDate, fmtDateTime } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import type { Activation, License, LicenseEvent } from '@/types/licenses';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Ban, Check, Copy, Download, Pause, Pencil, Play, RefreshCw, Server, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    license: License;
    events: LicenseEvent[];
    signerConfigured: boolean;
    apiUrl: string;
    offlineToken: string | null;
}>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Licencias', href: '/licencias' },
    { title: props.license.code, href: '#' },
]);

const activations = computed(() => props.license.activations ?? []);
const days = computed(() => daysUntil(props.license.expires_at));

const copied = ref('');
const copy = async (what: string, text: string) => {
    await navigator.clipboard.writeText(text);
    copied.value = what;
    setTimeout(() => (copied.value = ''), 2000);
};

const setStatus = async (status: License['status'], title: string, message: string, confirmText: string, danger = false) => {
    if (await confirmAction({ title, message, confirmText, danger })) {
        router.post(route('licenses.status', props.license.id), { status }, { preserveScroll: true });
    }
};

const suspend = () =>
    setStatus('suspended', '¿Suspender la licencia?', 'Los servidores del cliente dejarán de funcionar en su próxima revalidación. Puedes reactivarla después.', 'Suspender', true);
const reactivate = () => setStatus('active', '¿Reactivar la licencia?', 'El cliente podrá volver a activarla con su clave.', 'Reactivar');
const revoke = () =>
    setStatus('revoked', '¿Revocar la licencia?', 'Los servidores del cliente dejarán de funcionar en su próxima revalidación.', 'Revocar', true);

const regenerateKey = async () => {
    const ok = await confirmAction({
        title: '¿Generar una clave nueva?',
        message: 'La clave actual dejará de funcionar: los servidores ya activados no podrán revalidar hasta que el cliente escriba la nueva.',
        confirmText: 'Regenerar',
        danger: true,
    });
    if (ok) router.post(route('licenses.key', props.license.id), {}, { preserveScroll: true });
};

const release = async (a: Activation) => {
    const ok = await confirmAction({
        title: `¿Liberar la activación de ${a.hostname ?? a.fingerprint}?`,
        message: 'Ese servidor dejará de validar y la licencia podrá activarse en otro.',
        confirmText: 'Liberar',
        danger: true,
    });
    if (ok) router.delete(route('activations.release', a.id), { preserveScroll: true });
};

const destroy = async () => {
    const ok = await confirmAction({
        title: `¿Eliminar la licencia ${props.license.code}?`,
        message: 'Los servidores que la usan dejarán de validar. Esta acción no se puede deshacer.',
        confirmText: 'Eliminar',
        danger: true,
    });
    if (ok) router.delete(route('licenses.destroy', props.license.id));
};

const tokenForm = useForm({ fingerprint: '' });
const generateToken = () => {
    tokenForm.post(route('licenses.token', props.license.id), { preserveScroll: true });
};

const downloadToken = () => {
    if (!props.offlineToken) return;
    const url = URL.createObjectURL(new Blob([props.offlineToken], { type: 'text/plain' }));
    const a = document.createElement('a');
    a.href = url;
    a.download = `licencia-${props.license.code}.txt`;
    a.click();
    URL.revokeObjectURL(url);
};
</script>

<template>
    <Head :title="`Licencia ${license.code}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Encabezado -->
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="page-title">{{ license.customer?.name }}</h1>
                    <StatusBadge :status="license.effective_status" />
                </div>
                <p class="mt-1 text-sm text-gray-500">
                    Licencia {{ license.code }} · plan <span class="capitalize">{{ license.plan }}</span>
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Link :href="route('licenses.edit', license.id)" class="btn btn-outline"><Pencil class="size-4" /> Editar</Link>
                <button v-if="license.status === 'active'" type="button" class="btn btn-outline" @click="suspend"><Pause class="size-4" /> Suspender</button>
                <button v-if="license.status !== 'active'" type="button" class="btn btn-primary" @click="reactivate"><Play class="size-4" /> Reactivar</button>
                <button v-if="license.status !== 'revoked'" type="button" class="btn btn-danger-soft" @click="revoke"><Ban class="size-4" /> Revocar</button>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- Clave -->
            <section class="card lg:col-span-2">
                <div class="card-header">
                    <h2 class="card-title">Clave de licencia</h2>
                    <p class="card-subtitle">El cliente la escribe en su consola, en Sistema → Licencia, para activar en línea.</p>
                </div>
                <div class="card-body space-y-4">
                    <div class="flex flex-wrap items-center gap-3 rounded-lg border border-dashed border-brand/40 bg-brand/5 px-4 py-4">
                        <code class="flex-1 !bg-transparent !p-0 text-lg font-semibold tracking-widest !text-gray-900">{{ license.license_key }}</code>
                        <button type="button" class="btn btn-primary btn-sm" @click="copy('key', license.license_key)">
                            <component :is="copied === 'key' ? Check : Copy" class="size-4" />
                            {{ copied === 'key' ? 'Copiada' : 'Copiar' }}
                        </button>
                        <button type="button" class="btn btn-outline btn-sm" @click="regenerateKey"><RefreshCw class="size-4" /> Regenerar</button>
                    </div>
                    <p class="text-sm text-gray-500">
                        El servidor del cliente debe tener <code>LICENSE_SERVER_URL={{ apiUrl }}</code> en su <code>centinela.env</code>.
                    </p>
                </div>
            </section>

            <!-- Condiciones -->
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Condiciones</h2>
                </div>
                <dl class="divide-y divide-gray-200 text-sm">
                    <div class="flex justify-between gap-4 px-5 py-2.5">
                        <dt class="text-gray-500">Equipos con agente</dt>
                        <dd class="font-medium text-gray-900">{{ license.max_agents ?? 'Sin límite' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 px-5 py-2.5">
                        <dt class="text-gray-500">Vence</dt>
                        <dd class="text-end font-medium text-gray-900">
                            {{ fmtDate(license.expires_at, 'Perpetua') }}
                            <span v-if="days !== null" class="block text-xs font-normal" :class="days < 0 ? 'text-red-600' : days <= 30 ? 'text-amber-700' : 'text-gray-500'">
                                {{ days >= 0 ? `faltan ${days} días` : `venció hace ${-days} días` }}
                            </span>
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 px-5 py-2.5">
                        <dt class="text-gray-500">Servidores</dt>
                        <dd class="font-medium text-gray-900">hasta {{ license.max_activations }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 px-5 py-2.5">
                        <dt class="text-gray-500">Sin conexión</dt>
                        <dd class="font-medium text-gray-900">{{ license.lease_days }} días</dd>
                    </div>
                    <div class="flex justify-between gap-4 px-5 py-2.5">
                        <dt class="text-gray-500">Funciones</dt>
                        <dd class="text-end font-medium text-gray-900">{{ license.features?.length ? license.features.join(', ') : '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 px-5 py-2.5">
                        <dt class="text-gray-500">Creada</dt>
                        <dd class="font-medium text-gray-900">{{ fmtDate(license.created_at) }}</dd>
                    </div>
                    <div v-if="license.notes" class="px-5 py-2.5">
                        <dt class="text-gray-500">Notas</dt>
                        <dd class="mt-1 whitespace-pre-line text-gray-800">{{ license.notes }}</dd>
                    </div>
                </dl>
            </section>
        </div>

        <!-- Servidores activados -->
        <section class="card overflow-hidden">
            <div class="card-header">
                <h2 class="card-title">Servidores activados</h2>
                <p class="card-subtitle">Instalaciones de Centinela que usan esta licencia.</p>
            </div>
            <div v-if="!activations.length" class="flex flex-col items-center px-5 py-10 text-center">
                <span class="flex size-12 items-center justify-center rounded-full bg-gray-100 text-gray-500"><Server class="size-6" /></span>
                <p class="mt-3 text-sm text-gray-500">Todavía no se ha activado en ningún servidor.</p>
            </div>
            <div v-else class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Servidor</th>
                            <th>Huella</th>
                            <th>Versión</th>
                            <th class="!text-end">Equipos</th>
                            <th>Activada</th>
                            <th>Última validación</th>
                            <th><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="a in activations" :key="a.id" :class="{ 'opacity-60': a.released_at }">
                            <td>
                                <span class="font-medium text-gray-900">{{ a.hostname ?? '—' }}</span>
                                <span v-if="a.ip" class="block text-xs text-gray-500">{{ a.ip }}</span>
                            </td>
                            <td class="font-mono text-xs">{{ a.fingerprint }}</td>
                            <td>{{ a.version ?? '—' }}</td>
                            <td class="text-end">{{ a.agents ?? '—' }}</td>
                            <td class="whitespace-nowrap">{{ fmtDate(a.activated_at) }}</td>
                            <td class="whitespace-nowrap">{{ fmtDateTime(a.last_seen_at) }}</td>
                            <td class="whitespace-nowrap text-end">
                                <span v-if="a.released_at" class="text-xs text-gray-500">Liberada el {{ fmtDate(a.released_at) }}</span>
                                <button v-else type="button" class="btn btn-danger-soft btn-sm" @click="release(a)">Liberar</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="grid gap-6 lg:grid-cols-2">
            <!-- Sin conexion -->
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Licencia sin conexión</h2>
                    <p class="card-subtitle">Para servidores sin salida a internet.</p>
                </div>
                <div class="card-body space-y-4">
                    <p class="text-sm text-gray-600">
                        Pide al cliente la huella que aparece en su pantalla Sistema → Licencia y entrégale el token para que lo pegue ahí mismo.
                    </p>
                    <form @submit.prevent="generateToken">
                        <label for="fingerprint" class="form-label">Huella del servidor</label>
                        <div class="flex gap-2">
                            <input id="fingerprint" v-model="tokenForm.fingerprint" required class="form-input font-mono" placeholder="32 caracteres hexadecimales" />
                            <button type="submit" class="btn btn-primary" :disabled="tokenForm.processing || !signerConfigured">Generar</button>
                        </div>
                        <InputError :message="tokenForm.errors.fingerprint" />
                    </form>

                    <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                        Un token sin conexión no consulta a este servidor: <strong>no se puede suspender ni revocar</strong> y vale hasta el vencimiento.
                        Úsalo solo con licencias que tengan fecha de vencimiento.
                    </div>

                    <div v-if="offlineToken">
                        <label for="token" class="form-label">Token generado (solo se muestra ahora)</label>
                        <textarea id="token" readonly rows="5" :value="offlineToken" class="form-input font-mono !text-xs"></textarea>
                        <div class="mt-2 flex gap-2">
                            <button type="button" class="btn btn-outline btn-sm" @click="copy('token', offlineToken!)">
                                <component :is="copied === 'token' ? Check : Copy" class="size-4" />
                                {{ copied === 'token' ? 'Copiado' : 'Copiar' }}
                            </button>
                            <button type="button" class="btn btn-outline btn-sm" @click="downloadToken"><Download class="size-4" /> Descargar .txt</button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Historial -->
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Historial</h2>
                </div>
                <p v-if="!events.length" class="card-body text-sm text-gray-500">Sin movimientos.</p>
                <ol v-else class="card-body max-h-[28rem] space-y-4 overflow-y-auto">
                    <li v-for="e in events" :key="e.id" class="flex gap-3 text-sm">
                        <span class="mt-1.5 size-2 shrink-0 rounded-full" :class="e.type === 'rejected' ? 'bg-red-500' : 'bg-brand'"></span>
                        <div class="min-w-0">
                            <p :class="e.type === 'rejected' ? 'text-red-700' : 'text-gray-800'">{{ e.message }}</p>
                            <p class="text-xs text-gray-500">
                                {{ fmtDateTime(e.created_at) }}<template v-if="e.user"> · {{ e.user.name }}</template
                                ><template v-if="e.hostname || e.fingerprint"> · {{ e.hostname ?? e.fingerprint }}</template>
                            </p>
                        </div>
                    </li>
                </ol>
            </section>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-red-200 bg-white px-5 py-4">
            <div>
                <p class="text-sm font-semibold text-gray-900">Eliminar licencia</p>
                <p class="text-sm text-gray-500">Borra la licencia, sus activaciones y su historial.</p>
            </div>
            <button type="button" class="btn btn-danger-soft" @click="destroy"><Trash2 class="size-4" /> Eliminar</button>
        </div>
    </AppLayout>
</template>
