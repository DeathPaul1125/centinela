<script setup lang="ts">
import LicenseScene from '@/components/LicenseScene.vue';
import { Lock, ShieldCheck } from 'lucide-vue-next';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="grid min-h-screen lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)]">
        <!-- Panel de marca: lo que hace el sistema, en movimiento -->
        <div class="relative hidden overflow-hidden bg-side text-side-fg lg:flex lg:flex-col lg:justify-between lg:p-10 xl:p-12">
            <!-- Cuadricula tenue y resplandores -->
            <div class="auth-grid pointer-events-none absolute inset-0 text-side-fg" aria-hidden="true"></div>
            <div class="auth-glow pointer-events-none absolute -end-32 -top-32 size-[28rem] rounded-full bg-brand/40 blur-3xl" aria-hidden="true"></div>
            <div class="auth-glow auth-glow-slow pointer-events-none absolute -bottom-40 -start-24 size-[26rem] rounded-full bg-brand/20 blur-3xl" aria-hidden="true"></div>

            <div class="auth-enter relative flex items-center gap-3">
                <span class="flex size-10 items-center justify-center rounded-xl bg-brand text-brand-fg shadow-lg"><ShieldCheck class="size-6" /></span>
                <span class="leading-tight">
                    <span class="block text-lg font-semibold">Centinela</span>
                    <span class="block text-xs text-side-fg/55">Servidor de licencias</span>
                </span>
            </div>

            <div class="auth-enter relative py-8" style="animation-delay: 120ms">
                <LicenseScene />
            </div>

            <div class="auth-enter relative max-w-md" style="animation-delay: 240ms">
                <h2 class="text-2xl font-semibold leading-tight xl:text-3xl">Cada licencia, emitida, firmada y bajo control.</h2>
                <p class="mt-2 text-sm text-side-fg/65">
                    Crea la clave, entrégala al cliente y mira en qué servidores está activa. Si hace falta, suspéndela o revócala desde aquí.
                </p>
            </div>
        </div>

        <!-- Formulario -->
        <div class="flex flex-col items-center justify-center bg-surface px-4 py-10 sm:px-8">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <span class="flex size-10 items-center justify-center rounded-xl bg-brand text-brand-fg"><ShieldCheck class="size-6" /></span>
                <span class="text-lg font-semibold text-gray-900">Centinela · Licencias</span>
            </div>

            <div class="auth-enter card w-full max-w-md p-6 sm:p-8" style="animation-delay: 80ms">
                <h1 class="text-2xl font-semibold text-gray-900">{{ title }}</h1>
                <p v-if="description" class="mt-1.5 text-sm text-gray-500">{{ description }}</p>
                <div class="mt-6">
                    <slot />
                </div>
            </div>

            <p class="mt-6 flex items-center gap-2 text-xs text-gray-500">
                <Lock class="size-3.5" /> Acceso solo para administradores de licencias
            </p>
        </div>
    </div>
</template>

<style scoped>
.auth-grid {
    background-image:
        linear-gradient(to right, currentColor 1px, transparent 1px),
        linear-gradient(to bottom, currentColor 1px, transparent 1px);
    background-size: 44px 44px;
    opacity: 0.05;
    mask-image: radial-gradient(ellipse at center, black 30%, transparent 75%);
}
.auth-glow {
    animation: auth-drift 14s ease-in-out infinite alternate;
}
.auth-glow-slow {
    animation-duration: 20s;
    animation-direction: alternate-reverse;
}
.auth-enter {
    animation: auth-enter 0.6s cubic-bezier(0.22, 1, 0.36, 1) both;
}

@keyframes auth-drift {
    from {
        transform: translate(0, 0) scale(1);
    }
    to {
        transform: translate(-40px, 30px) scale(1.12);
    }
}
@keyframes auth-enter {
    from {
        opacity: 0;
        transform: translateY(14px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@media (prefers-reduced-motion: reduce) {
    .auth-glow,
    .auth-enter {
        animation: none;
    }
}
</style>
