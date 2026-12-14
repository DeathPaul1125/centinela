<script setup lang="ts">
import type { Paginated } from '@/types/licenses';
import { Link } from '@inertiajs/vue3';

defineProps<{ page: Paginated<unknown> }>();

// Laravel manda "&laquo; Previous" / "Next &raquo;" en la primera y la última.
const label = (text: string) => (text.includes('Previous') ? '‹ Anterior' : text.includes('Next') ? 'Siguiente ›' : text);
</script>

<template>
    <div v-if="page.last_page > 1" class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 px-5 py-3 text-sm">
        <span class="text-gray-500">{{ page.from }}–{{ page.to }} de {{ page.total }}</span>
        <nav class="flex flex-wrap items-center gap-1" aria-label="Paginación">
            <template v-for="link in page.links" :key="link.label">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    class="flex min-h-9 min-w-9 items-center justify-center rounded-lg px-3 text-sm"
                    :class="link.active ? 'bg-brand font-medium text-brand-fg' : 'text-gray-700 hover:bg-gray-100'"
                    :aria-current="link.active ? 'page' : undefined"
                    >{{ label(link.label) }}</Link
                >
                <span v-else class="flex min-h-9 min-w-9 items-center justify-center rounded-lg px-3 text-sm text-gray-400">{{ label(link.label) }}</span>
            </template>
        </nav>
    </div>
</template>
