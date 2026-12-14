<script setup lang="ts">
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import FlashMessage from '@/components/FlashMessage.vue';
import type { BreadcrumbItemType, SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { Building2, ChevronDown, ChevronRight, KeyRound, LayoutGrid, LogOut, Menu, Palette, ShieldCheck, UserRound, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

withDefaults(defineProps<{ breadcrumbs?: BreadcrumbItemType[] }>(), {
    breadcrumbs: () => [],
});

const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user);
const initials = computed(() =>
    (user.value?.name ?? '')
        .split(/\s+/)
        .slice(0, 2)
        .map((w) => w[0]?.toUpperCase() ?? '')
        .join(''),
);

const groups = [
    {
        label: 'Gestión',
        items: [
            { title: 'Resumen', href: '/dashboard', icon: LayoutGrid },
            { title: 'Licencias', href: '/licencias', icon: KeyRound },
            { title: 'Clientes', href: '/clientes', icon: Building2 },
        ],
    },
    {
        label: 'Configuración',
        items: [
            { title: 'Colores', href: '/settings/colores', icon: Palette },
            { title: 'Mi cuenta', href: '/settings/profile', icon: UserRound, match: ['/settings/profile', '/settings/password'] },
        ],
    },
];

const isActive = (item: { href: string; match?: string[] }) => (item.match ?? [item.href]).some((prefix) => page.url.startsWith(prefix));

// Barra lateral en pantallas pequeñas.
const sidebarOpen = ref(false);
</script>

<template>
    <div class="min-h-screen bg-surface">
        <!-- Fondo oscuro al abrir la barra en el movil -->
        <div v-if="sidebarOpen" class="fixed inset-0 z-[55] bg-gray-900/50 lg:hidden" aria-hidden="true" @click="sidebarOpen = false"></div>

        <!-- Barra lateral -->
        <aside
            id="app-sidebar"
            class="fixed inset-y-0 start-0 z-[60] flex w-64 flex-col border-e border-side-fg/10 bg-side text-side-fg transition-transform duration-300 lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            aria-label="Menú principal"
        >
            <div class="flex h-16 shrink-0 items-center justify-between px-5">
                <Link :href="route('dashboard')" class="flex items-center gap-3 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-side-fg/50">
                    <span class="flex size-9 items-center justify-center rounded-lg bg-brand text-brand-fg shadow-sm">
                        <ShieldCheck class="size-5" />
                    </span>
                    <span class="leading-tight">
                        <span class="block text-sm font-semibold">Centinela</span>
                        <span class="block text-xs text-side-fg/60">Licencias</span>
                    </span>
                </Link>
                <button type="button" class="rounded-lg p-1.5 text-side-fg/70 hover:bg-side-fg/10 lg:hidden" aria-label="Cerrar menú" @click="sidebarOpen = false">
                    <X class="size-5" />
                </button>
            </div>

            <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-4">
                <div v-for="group in groups" :key="group.label">
                    <p class="mb-2 px-3 text-xs font-semibold uppercase tracking-wider text-side-fg/45">{{ group.label }}</p>
                    <ul class="space-y-1">
                        <li v-for="item in group.items" :key="item.href">
                            <Link
                                :href="item.href"
                                class="flex items-center gap-x-3 rounded-lg px-3 py-2 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-side-fg/50"
                                :class="isActive(item) ? 'bg-side-fg/15 text-side-fg' : 'text-side-fg/70 hover:bg-side-fg/10 hover:text-side-fg'"
                                :aria-current="isActive(item) ? 'page' : undefined"
                            >
                                <component :is="item.icon" class="size-4 shrink-0" />
                                {{ item.title }}
                            </Link>
                        </li>
                    </ul>
                </div>
            </nav>

            <div class="shrink-0 border-t border-side-fg/10 px-5 py-3 text-xs text-side-fg/45">Servidor de licencias</div>
        </aside>

        <!-- Contenido -->
        <div class="lg:ps-64">
            <header class="sticky top-0 z-40 flex h-16 items-center gap-3 border-b border-gray-200 bg-white/90 px-4 backdrop-blur sm:px-6">
                <button type="button" class="btn btn-ghost -ms-2 px-2 lg:hidden" aria-label="Abrir menú" aria-controls="app-sidebar" @click="sidebarOpen = true">
                    <Menu class="size-5" />
                </button>

                <nav aria-label="Ruta" class="min-w-0 flex-1">
                    <ol class="flex items-center gap-1.5 text-sm">
                        <li v-for="(crumb, i) in breadcrumbs" :key="i" class="flex min-w-0 items-center gap-1.5">
                            <ChevronRight v-if="i > 0" class="size-4 shrink-0 text-gray-400" />
                            <span v-if="i === breadcrumbs.length - 1" class="truncate font-semibold text-gray-800" aria-current="page">{{ crumb.title }}</span>
                            <Link v-else :href="crumb.href" class="truncate text-gray-500 hover:text-brand">{{ crumb.title }}</Link>
                        </li>
                    </ol>
                </nav>

                <!-- Menu de usuario (dropdown de Preline) -->
                <div class="hs-dropdown relative inline-flex [--placement:bottom-right]">
                    <button
                        id="user-menu"
                        type="button"
                        class="hs-dropdown-toggle inline-flex items-center gap-x-2 rounded-full py-1 pe-2 ps-1 text-sm font-medium text-gray-700 hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand/40"
                        aria-haspopup="menu"
                        aria-expanded="false"
                        aria-label="Menú de usuario"
                    >
                        <span class="flex size-8 items-center justify-center rounded-full bg-brand text-xs font-semibold text-brand-fg">{{ initials }}</span>
                        <span class="hidden max-w-40 truncate sm:block">{{ user?.name }}</span>
                        <ChevronDown class="size-4 text-gray-400" />
                    </button>

                    <div
                        class="hs-dropdown-menu z-50 mt-2 hidden min-w-60 rounded-xl border border-gray-200 bg-white p-1.5 opacity-0 shadow-lg transition-[opacity,margin] duration-150 hs-dropdown-open:opacity-100"
                        role="menu"
                        aria-labelledby="user-menu"
                    >
                        <div class="px-3 py-2">
                            <p class="truncate text-sm font-semibold text-gray-800">{{ user?.name }}</p>
                            <p class="truncate text-xs text-gray-500">{{ user?.email }}</p>
                        </div>
                        <div class="my-1 border-t border-gray-200"></div>
                        <Link :href="route('profile.edit')" role="menuitem" class="flex items-center gap-x-3 rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            <UserRound class="size-4" /> Mi cuenta
                        </Link>
                        <Link :href="route('theme.edit')" role="menuitem" class="flex items-center gap-x-3 rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            <Palette class="size-4" /> Colores
                        </Link>
                        <div class="my-1 border-t border-gray-200"></div>
                        <Link
                            :href="route('logout')"
                            method="post"
                            as="button"
                            role="menuitem"
                            class="flex w-full items-center gap-x-3 rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-gray-100"
                        >
                            <LogOut class="size-4" /> Cerrar sesión
                        </Link>
                    </div>
                </div>
            </header>

            <main class="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">
                <FlashMessage />
                <slot />
            </main>
        </div>

        <ConfirmDialog />
    </div>
</template>
