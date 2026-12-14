<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import type { License } from '@/types/licenses';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps<{
    license: License | null;
    customers: { id: number; name: string }[];
    defaults: { customer_id: number | null; lease_days: number } | null;
}>();

const title = props.license ? `Editar ${props.license.code}` : 'Nueva licencia';
const breadcrumbs: BreadcrumbItem[] = props.license
    ? [
          { title: 'Licencias', href: '/licencias' },
          { title: props.license.code, href: `/licencias/${props.license.id}` },
          { title: 'Editar', href: '#' },
      ]
    : [
          { title: 'Licencias', href: '/licencias' },
          { title, href: '#' },
      ];

const form = useForm({
    customer_id: props.license?.customer_id ?? props.defaults?.customer_id ?? ('' as number | ''),
    plan: props.license?.plan ?? 'estandar',
    max_agents: props.license?.max_agents ?? ('' as number | ''),
    // <input type="date"> trabaja con AAAA-MM-DD.
    expires_at: props.license?.expires_at ? props.license.expires_at.slice(0, 10) : '',
    lease_days: props.license?.lease_days ?? props.defaults?.lease_days ?? 14,
    max_activations: props.license?.max_activations ?? 1,
    features: (props.license?.features ?? []).join(', '),
    notes: props.license?.notes ?? '',
});

const months = ref<number | ''>('');

/** Vencimiento vigente de la licencia que se edita (null si es nueva, perpetua o ya vencio). */
const currentExpiry = (): Date | null => {
    if (!props.license?.expires_at) return null;
    const d = new Date(props.license.expires_at.slice(0, 10) + 'T00:00:00');
    return d > new Date() ? d : null;
};
const renewing = currentExpiry() !== null;

/**
 * Fija el vencimiento a N meses. Cuenta desde hoy; al editar una licencia aun
 * vigente cuenta desde su vencimiento actual (renovacion).
 */
const setMonths = (n: number) => {
    if (!Number.isInteger(n) || n < 1 || n > 1200) return;
    months.value = n;
    const base = currentExpiry() ?? new Date();
    // Dia 31 + 1 mes no debe saltar al mes siguiente: se queda en el ultimo dia.
    const d = new Date(base.getFullYear(), base.getMonth() + n, 1);
    const lastDay = new Date(d.getFullYear(), d.getMonth() + 1, 0).getDate();
    d.setDate(Math.min(base.getDate(), lastDay));
    // Fecha local: toISOString() usa UTC y de noche adelanta un dia.
    const pad = (v: number) => String(v).padStart(2, '0');
    form.expires_at = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
};

const setPerpetual = () => {
    months.value = '';
    form.expires_at = '';
};

const submit = () => {
    const send = form.transform((data) => ({
        ...data,
        max_agents: data.max_agents === '' ? null : data.max_agents,
        expires_at: data.expires_at || null,
    }));
    if (props.license) {
        send.put(route('licenses.update', props.license.id));
    } else {
        send.post(route('licenses.store'));
    }
};
</script>

<template>
    <Head :title="title" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <h1 class="page-title">{{ title }}</h1>

        <form class="max-w-3xl space-y-6" @submit.prevent="submit">
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Cliente y plan</h2>
                </div>
                <div class="card-body grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="customer_id" class="form-label">Cliente</label>
                        <select id="customer_id" v-model="form.customer_id" required class="form-input">
                            <option value="" disabled>Elige un cliente</option>
                            <option v-for="c in customers" :key="c.id" :value="c.id">{{ c.name }}</option>
                        </select>
                        <p v-if="!license" class="form-hint">
                            ¿No está en la lista?
                            <Link :href="route('customers.create', { licencia: 1 })" class="link">Crear cliente</Link>
                        </p>
                        <InputError :message="form.errors.customer_id" />
                    </div>

                    <div>
                        <label for="plan" class="form-label">Plan</label>
                        <input id="plan" v-model="form.plan" required list="planes" class="form-input" />
                        <datalist id="planes">
                            <option value="estandar"></option>
                            <option value="pro"></option>
                            <option value="empresarial"></option>
                            <option value="evaluacion"></option>
                        </datalist>
                        <InputError :message="form.errors.plan" />
                    </div>

                    <div>
                        <label for="max_agents" class="form-label">Equipos con agente</label>
                        <input id="max_agents" v-model="form.max_agents" type="number" min="1" placeholder="Sin límite" class="form-input" />
                        <p class="form-hint">Vacío = sin límite.</p>
                        <InputError :message="form.errors.max_agents" />
                    </div>

                    <div class="sm:col-span-2">
                        <label for="features" class="form-label">Funciones adicionales</label>
                        <input id="features" v-model="form.features" placeholder="Separadas por coma. * = todas" class="form-input" />
                        <InputError :message="form.errors.features" />
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Vigencia y activación</h2>
                </div>
                <div class="card-body grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="months" class="form-label">Duración en meses</label>
                        <div class="flex flex-wrap items-center gap-2">
                            <input
                                id="months"
                                v-model.number="months"
                                type="number"
                                min="1"
                                max="1200"
                                placeholder="Meses"
                                class="form-input max-w-[7rem]"
                                @input="setMonths(Number(months))"
                            />
                            <button v-for="n in [1, 3, 6, 12, 24]" :key="n" type="button" class="btn btn-outline btn-sm" @click="setMonths(n)">
                                {{ n }} {{ n === 1 ? 'mes' : 'meses' }}
                            </button>
                            <button type="button" class="btn btn-outline btn-sm" @click="setPerpetual">Perpetua</button>
                        </div>
                        <p class="form-hint">
                            {{
                                renewing
                                    ? 'Renovación: los meses se suman al vencimiento actual de la licencia.'
                                    : 'Los meses se cuentan desde hoy.'
                            }}
                        </p>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="expires_at" class="form-label">Vence el</label>
                        <input id="expires_at" v-model="form.expires_at" type="date" class="form-input max-w-[12rem]" @input="months = ''" />
                        <p class="form-hint">Se calcula con los meses; también puedes elegir la fecha. Vacío = licencia perpetua. Vale hasta el final del día indicado.</p>
                        <InputError :message="form.errors.expires_at" />
                    </div>

                    <div>
                        <label for="max_activations" class="form-label">Servidores donde puede activarse</label>
                        <input id="max_activations" v-model="form.max_activations" type="number" min="1" required class="form-input" />
                        <InputError :message="form.errors.max_activations" />
                    </div>

                    <div>
                        <label for="lease_days" class="form-label">Días que funciona sin conexión</label>
                        <input id="lease_days" v-model="form.lease_days" type="number" min="1" max="365" required class="form-input" />
                        <p class="form-hint">
                            Si el servidor del cliente no logra contactar a este sitio, la licencia sigue activa estos días. Es también lo máximo que tarda
                            en surtir efecto una revocación si el cliente bloquea la conexión.
                        </p>
                        <InputError :message="form.errors.lease_days" />
                    </div>

                    <div class="sm:col-span-2">
                        <label for="notes" class="form-label">Notas internas</label>
                        <textarea id="notes" v-model="form.notes" rows="3" class="form-input"></textarea>
                        <InputError :message="form.errors.notes" />
                    </div>
                </div>
            </section>

            <div class="flex justify-end gap-2">
                <Link :href="license ? route('licenses.show', license.id) : route('licenses.index')" class="btn btn-outline">Cancelar</Link>
                <button type="submit" class="btn btn-primary" :disabled="form.processing">{{ license ? 'Guardar cambios' : 'Crear licencia' }}</button>
            </div>
        </form>
    </AppLayout>
</template>
