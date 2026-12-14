<script setup lang="ts">
import type { LicenseStatus } from '@/types/licenses';

defineProps<{ status: LicenseStatus }>();

const labels: Record<LicenseStatus, string> = {
    active: 'Activa',
    expired: 'Vencida',
    suspended: 'Suspendida',
    revoked: 'Revocada',
};

const classes: Record<LicenseStatus, string> = {
    active: 'bg-teal-100 text-teal-800',
    expired: 'bg-amber-100 text-amber-800',
    suspended: 'bg-gray-100 text-gray-700',
    revoked: 'bg-red-100 text-red-800',
};

const dots: Record<LicenseStatus, string> = {
    active: 'bg-teal-600',
    expired: 'bg-amber-500',
    suspended: 'bg-gray-500',
    revoked: 'bg-red-600',
};
</script>

<template>
    <span class="inline-flex items-center gap-x-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium" :class="classes[status]">
        <span class="size-1.5 rounded-full" :class="dots[status]"></span>
        {{ labels[status] }}
    </span>
</template>
