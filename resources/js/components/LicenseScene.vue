<script setup lang="ts">
// Escena animada del inicio de sesion: una licencia que se escribe, se firma y
// se valida contra los servidores del cliente. Todo es de adorno (aria-hidden).
import { Check, LoaderCircle, Server, ShieldCheck } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

// Datos de muestra, inventados.
const samples = [
    { code: 'L-000042', customer: 'Hospital Regional', key: 'CENT-7KQ2M-X9FTA-4HPLD-W3ZNE', plan: 'Empresarial', agents: '250 equipos', expires: '31/12/2027' },
    { code: 'L-000057', customer: 'Colegio San Marcos', key: 'CENT-B4YVR-2MJ8C-TQ6XH-9DLPA', plan: 'Estándar', agents: '60 equipos', expires: '30/06/2027' },
    { code: 'L-000063', customer: 'Cooperativa El Faro', key: 'CENT-HN3WE-P7ZK5-6RCUA-F2MXT', plan: 'Pro', agents: '120 equipos', expires: 'Perpetua' },
];
const servers = ['SRV-CENTRAL', 'SRV-SEDE-02', 'SRV-RESPALDO'];

const index = ref(0);
const typed = ref('');
/** typing -> signing -> valid */
const phase = ref<'typing' | 'signing' | 'valid'>('typing');
const verified = ref(0);

const sample = computed(() => samples[index.value]);

let timers: number[] = [];
const later = (fn: () => void, ms: number) => timers.push(window.setTimeout(fn, ms));

function run() {
    const key = sample.value.key;
    phase.value = 'typing';
    typed.value = '';
    verified.value = 0;

    for (let i = 1; i <= key.length; i++) {
        later(() => (typed.value = key.slice(0, i)), 250 + i * 55);
    }
    const typedAt = 250 + key.length * 55;
    later(() => (phase.value = 'signing'), typedAt + 200);
    later(() => (phase.value = 'valid'), typedAt + 1300);
    servers.forEach((_, i) => later(() => (verified.value = i + 1), typedAt + 1700 + i * 450));
    later(() => {
        index.value = (index.value + 1) % samples.length;
        run();
    }, typedAt + 6200);
}

onMounted(() => {
    // Sin animaciones si la persona las tiene desactivadas: se muestra el estado final.
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        typed.value = sample.value.key;
        phase.value = 'valid';
        verified.value = servers.length;
        return;
    }
    run();
});

onBeforeUnmount(() => timers.forEach(clearTimeout));

// Curvas desde la licencia hasta cada servidor (viewBox 0 0 300 100).
const links = [
    { d: 'M150 0 C150 55, 50 45, 50 100', delay: '0s' },
    { d: 'M150 0 L150 100', delay: '0.5s' },
    { d: 'M150 0 C150 55, 250 45, 250 100', delay: '1s' },
];
</script>

<template>
    <div class="relative mx-auto w-full max-w-md select-none" aria-hidden="true">
        <!-- La licencia -->
        <div class="scene-float relative overflow-hidden rounded-2xl border border-side-fg/15 bg-side-fg/[0.07] shadow-2xl shadow-black/30 backdrop-blur">
            <!-- Brillo que recorre la tarjeta al firmar -->
            <div v-if="phase === 'signing'" class="scene-scan pointer-events-none absolute inset-y-0 w-1/3 bg-gradient-to-r from-transparent via-side-fg/20 to-transparent"></div>

            <div class="flex items-center justify-between gap-3 border-b border-side-fg/10 px-5 py-4">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand text-brand-fg"><ShieldCheck class="size-5" /></span>
                    <div class="min-w-0">
                        <Transition name="scene-swap" mode="out-in">
                            <p :key="sample.code" class="truncate text-sm font-semibold">{{ sample.customer }}</p>
                        </Transition>
                        <p class="text-xs text-side-fg/55">Licencia {{ sample.code }}</p>
                    </div>
                </div>

                <span
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium transition-colors duration-500"
                    :class="phase === 'valid' ? 'bg-emerald-400/20 text-emerald-300' : 'bg-amber-400/20 text-amber-200'"
                >
                    <template v-if="phase === 'valid'">
                        <span class="relative flex size-2">
                            <span class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-75 motion-reduce:hidden"></span>
                            <span class="relative inline-flex size-2 rounded-full bg-emerald-400"></span>
                        </span>
                        Activa
                    </template>
                    <template v-else>
                        <LoaderCircle class="size-3 animate-spin" />
                        {{ phase === 'typing' ? 'Emitiendo' : 'Firmando' }}
                    </template>
                </span>
            </div>

            <div class="px-5 py-4">
                <p class="text-[11px] font-medium uppercase tracking-wider text-side-fg/45">Clave de licencia</p>
                <p class="mt-1 h-7 whitespace-nowrap font-mono text-[15px] font-semibold tracking-wider sm:text-base">
                    {{ typed }}<span v-if="phase === 'typing'" class="scene-caret ms-0.5 inline-block h-4 w-[2px] translate-y-0.5 bg-side-fg"></span>
                </p>

                <dl class="mt-4 grid grid-cols-3 gap-3 text-xs">
                    <div>
                        <dt class="text-side-fg/45">Plan</dt>
                        <dd class="mt-0.5 font-medium">{{ sample.plan }}</dd>
                    </div>
                    <div>
                        <dt class="text-side-fg/45">Límite</dt>
                        <dd class="mt-0.5 font-medium">{{ sample.agents }}</dd>
                    </div>
                    <div>
                        <dt class="text-side-fg/45">Vence</dt>
                        <dd class="mt-0.5 font-medium">{{ sample.expires }}</dd>
                    </div>
                </dl>
            </div>

            <div class="flex items-center gap-2 border-t border-side-fg/10 px-5 py-3 text-xs">
                <span
                    class="flex size-5 items-center justify-center rounded-full transition-colors duration-500"
                    :class="phase === 'valid' ? 'bg-emerald-400 text-emerald-950' : 'bg-side-fg/10 text-side-fg/40'"
                >
                    <Check v-if="phase === 'valid'" class="scene-pop size-3" :stroke-width="3" />
                    <LoaderCircle v-else-if="phase === 'signing'" class="size-3 animate-spin" />
                </span>
                <span :class="phase === 'valid' ? 'text-side-fg/80' : 'text-side-fg/45'">
                    {{ phase === 'valid' ? 'Firma Ed25519 verificada' : phase === 'signing' ? 'Firmando con Ed25519…' : 'Pendiente de firma' }}
                </span>
            </div>
        </div>

        <!-- Conexiones: la licencia viaja a los servidores y estos la revalidan -->
        <svg class="block h-20 w-full text-side-fg" viewBox="0 0 300 100" preserveAspectRatio="none" fill="none">
            <g v-for="(link, i) in links" :key="i">
                <path :d="link.d" stroke="currentColor" stroke-opacity="0.22" stroke-width="1.5" stroke-dasharray="4 5" vector-effect="non-scaling-stroke" />
                <!-- Un punto redondo aunque el dibujo se estire: trazo de longitud cero con extremo redondo -->
                <path d="M0 0h0.01" class="motion-reduce:hidden" stroke="rgb(var(--c-primary))" stroke-width="7" stroke-linecap="round" vector-effect="non-scaling-stroke">
                    <animateMotion :path="link.d" dur="2.2s" :begin="link.delay" repeatCount="indefinite" />
                </path>
                <path d="M0 0h0.01" class="motion-reduce:hidden" stroke="#34d399" stroke-width="5" stroke-linecap="round" vector-effect="non-scaling-stroke">
                    <animateMotion :path="link.d" dur="2.2s" :begin="`${parseFloat(link.delay) + 1.1}s`" repeatCount="indefinite" keyPoints="1;0" keyTimes="0;1" calcMode="linear" />
                </path>
            </g>
        </svg>

        <!-- Servidores del cliente -->
        <div class="grid grid-cols-3">
            <div v-for="(name, i) in servers" :key="name" class="px-1.5">
                <div
                    class="flex flex-col items-center gap-1.5 rounded-xl border px-2 py-3 text-center transition-colors duration-500"
                    :class="verified > i ? 'border-emerald-400/40 bg-emerald-400/10' : 'border-side-fg/15 bg-side-fg/[0.05]'"
                >
                    <span class="relative">
                        <Server class="size-5" :class="verified > i ? 'text-emerald-300' : 'text-side-fg/60'" />
                        <span v-if="verified > i" class="scene-pop absolute -end-2 -top-1.5 flex size-3.5 items-center justify-center rounded-full bg-emerald-400 text-emerald-950">
                            <Check class="size-2.5" :stroke-width="4" />
                        </span>
                    </span>
                    <span class="font-mono text-[10px] tracking-wide text-side-fg/70">{{ name }}</span>
                    <span class="text-[10px]" :class="verified > i ? 'text-emerald-300' : 'text-side-fg/40'">{{ verified > i ? 'Validada' : 'Validando…' }}</span>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.scene-float {
    animation: scene-float 7s ease-in-out infinite;
}
.scene-caret {
    animation: scene-blink 0.9s steps(1) infinite;
}
.scene-scan {
    animation: scene-scan 1.1s ease-in-out;
}
.scene-pop {
    animation: scene-pop 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.scene-swap-enter-active,
.scene-swap-leave-active {
    transition:
        opacity 0.25s,
        transform 0.25s;
}
.scene-swap-enter-from {
    opacity: 0;
    transform: translateY(6px);
}
.scene-swap-leave-to {
    opacity: 0;
    transform: translateY(-6px);
}

@keyframes scene-float {
    0%,
    100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-8px);
    }
}
@keyframes scene-blink {
    50% {
        opacity: 0;
    }
}
@keyframes scene-scan {
    from {
        left: -35%;
    }
    to {
        left: 105%;
    }
}
@keyframes scene-pop {
    from {
        transform: scale(0);
    }
    to {
        transform: scale(1);
    }
}

@media (prefers-reduced-motion: reduce) {
    .scene-float,
    .scene-caret,
    .scene-scan,
    .scene-pop {
        animation: none;
    }
}
</style>
