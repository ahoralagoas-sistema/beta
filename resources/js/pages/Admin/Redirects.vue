<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AdminShell from '../../components/AdminShell.vue';
import PaginationLinks from '../../components/PaginationLinks.vue';
import RedirectForm, { type RedirectRecord } from '../../components/RedirectForm.vue';

defineProps<{
    portal: string; status?: string;
    redirects: { data: RedirectRecord[]; prev_page_url: string | null; next_page_url: string | null };
}>();
</script>

<template>
    <AdminShell :portal="portal" can-manage>
        <Link href="/admin/site" class="text-sm font-semibold text-teal-900 underline">Voltar ao portal</Link>
        <h1 class="mt-2 text-3xl font-bold text-slate-950">Redirecionamentos</h1>
        <p v-if="status" role="status" class="mt-4 text-teal-900">{{ status }}</p>
        <div class="mt-5 max-w-2xl space-y-4">
            <details class="rounded-xl border border-stone-200 bg-white p-5">
                <summary class="cursor-pointer font-semibold">Novo redirecionamento</summary>
                <p class="mt-2 text-sm text-slate-700">Use um caminho antigo que não tem mais página e o destino público final neste portal.</p>
                <RedirectForm />
            </details>
            <p v-if="!redirects.data.length" class="text-sm text-slate-700">Nenhum redirecionamento cadastrado.</p>
            <details v-for="item in redirects.data" :key="item.id" class="rounded-xl border border-stone-200 bg-white p-5">
                <summary class="cursor-pointer break-all font-semibold">{{ item.source }} → {{ item.destination }} · {{ item.code }}</summary>
                <RedirectForm :item="item" />
            </details>
            <PaginationLinks :previous="redirects.prev_page_url" :next="redirects.next_page_url" />
        </div>
    </AdminShell>
</template>
