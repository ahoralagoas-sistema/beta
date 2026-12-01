<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AdminShell from '../../components/AdminShell.vue';
import PaginationLinks from '../../components/PaginationLinks.vue';

defineProps<{
    portal: string;
    canManage: boolean;
    status?: string;
    articles: { data: { id: number; title: string; slug: string }[]; prev_page_url: string | null; next_page_url: string | null };
}>();
</script>

<template>
    <AdminShell :portal="portal" :can-manage="canManage">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="text-3xl font-bold tracking-tight text-slate-950">Rascunhos</h1>
            <Link href="/admin/artigos/novo" class="rounded-lg bg-teal-800 px-4 py-2 font-semibold text-white">Novo artigo</Link>
        </div>
        <p v-if="status" role="status" class="mt-4 text-teal-900">{{ status }}</p>
        <p v-if="articles.data.length === 0" class="mt-6 rounded-xl border border-stone-200 bg-white p-6 text-slate-700">Nenhum rascunho disponível.</p>
        <ul v-else class="mt-6 divide-y divide-stone-200 rounded-xl border border-stone-200 bg-white">
            <li v-for="article in articles.data" :key="article.id" class="px-5 py-4">
                <Link :href="'/admin/artigos/' + article.id" class="break-words font-semibold text-teal-900 underline">{{ article.title }}</Link>
                <p class="mt-1 break-all text-sm text-slate-600">{{ article.slug }}</p>
            </li>
        </ul>
        <PaginationLinks :previous="articles.prev_page_url" :next="articles.next_page_url" />
    </AdminShell>
</template>
