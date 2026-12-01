<script setup lang="ts">
import AdminShell from '../../components/AdminShell.vue';

defineProps<{ portal: string; name: string; memberCount: number | null; canManage: boolean; canManagePlatform: boolean }>();
</script>

<template>
    <AdminShell :portal="portal" :can-manage="canManage" :can-manage-platform="canManagePlatform">
        <h1 class="text-3xl font-bold tracking-tight text-slate-950">Painel</h1>
        <p class="mt-3 text-slate-700">Você entrou como {{ name }}.</p>
        <dl v-if="memberCount !== null" class="mt-6 max-w-xs rounded-xl border border-stone-200 bg-white p-6">
            <dt class="font-semibold text-slate-700">Contas vinculadas ao portal</dt>
            <dd class="mt-2 text-3xl font-bold text-slate-950">{{ memberCount }}</dd>
        </dl>
    </AdminShell>
</template>
