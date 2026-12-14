<script setup lang="ts">
import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { CircleAlert, CircleCheck } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage<SharedData>();
const flash = computed(() => page.props.flash);
</script>

<template>
    <div v-if="flash?.success" role="status" class="flex items-start gap-3 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-800">
        <CircleCheck class="mt-0.5 size-4 shrink-0" />
        <span>{{ flash.success }}</span>
    </div>
    <div v-if="flash?.error" role="alert" class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <CircleAlert class="mt-0.5 size-4 shrink-0" />
        <span>{{ flash.error }}</span>
    </div>
</template>
