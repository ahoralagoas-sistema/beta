<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import AdminShell from '../../components/AdminShell.vue';
import PaginationLinks from '../../components/PaginationLinks.vue';

const props = defineProps<{
    portal: string;
    canManage: boolean;
    status?: string;
    statuses: Record<string, string>;
    filters: { q?: string; status?: string };
    articles: { data: { id: number; title: string; slug: string; status: string }[]; prev_page_url: string | null; next_page_url: string | null };
}>();

const filters = useForm({ q: props.filters.q ?? '', status: props.filters.status ?? '' });
const bulk = useForm({ action: '', articles: [] as number[] });
function search() {
    router.get('/admin/artigos', Object.fromEntries(Object.entries(filters.data()).filter(([, value]) => value)));
}
function act() {
    if (!window.confirm(`Aplicar a ação a ${bulk.articles.length} artigo(s)?`)) return;
    bulk.post('/admin/artigos/lote', { preserveScroll: true, onSuccess: () => bulk.reset() });
}
</script>

<template>
    <AdminShell :portal="portal" :can-manage="canManage">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="text-3xl font-bold tracking-tight text-slate-950">Artigos</h1>
            <Link href="/admin/artigos/novo" class="rounded-lg bg-teal-800 px-4 py-2 font-semibold text-white">Novo artigo</Link>
        </div>
        <form class="mt-5 flex flex-wrap items-end gap-3" @submit.prevent="search">
            <label class="grid gap-1 text-sm font-semibold">
                Buscar título ou slug
                <input v-model="filters.q" type="search" maxlength="100" class="rounded-lg border border-slate-400 bg-white p-2 font-normal">
            </label>
            <div class="grid gap-1 text-sm font-semibold">
                <label for="article-status-filter">Estado</label>
                <select id="article-status-filter" v-model="filters.status" class="rounded-lg border border-slate-400 bg-white p-2 font-normal">
                    <option value="">Todos</option>
                    <option v-for="(label, key) in statuses" :key="key" :value="key">{{ label }}</option>
                </select>
            </div>
            <button class="rounded-lg border border-slate-400 bg-white px-4 py-2 text-sm font-semibold">Filtrar</button>
        </form>
        <p v-if="status" role="status" class="mt-4 text-teal-900">{{ status }}</p>
        <p v-if="articles.data.length === 0" class="mt-6 rounded-xl border border-stone-200 bg-white p-6 text-slate-700">Nenhum artigo corresponde à seleção.</p>
        <ul v-else class="mt-6 divide-y divide-stone-200 rounded-xl border border-stone-200 bg-white">
            <li v-for="article in articles.data" :key="article.id" class="px-5 py-4">
                <div class="flex items-start gap-4">
                    <input v-if="canManage" v-model="bulk.articles" type="checkbox" :value="article.id" :aria-label="'Selecionar ' + article.title" class="mt-1">
                    <div class="min-w-0">
                        <Link :href="'/admin/artigos/' + article.id" class="break-words font-semibold text-teal-900 underline">{{ article.title }}</Link>
                        <p class="mt-1 break-all text-sm text-slate-600">{{ statuses[article.status] }} · {{ article.slug }}</p>
                    </div>
                </div>
            </li>
        </ul>
        <form v-if="canManage && bulk.articles.length" class="mt-4 flex flex-wrap items-end gap-3" @submit.prevent="act">
            <div class="grid gap-1 text-sm font-semibold">
                <label for="editorial-batch-action">Ação em lote</label>
                <select id="editorial-batch-action" v-model="bulk.action" class="rounded-lg border border-slate-400 bg-white p-2 font-normal" required>
                    <option value="">Escolher ação</option>
                    <option value="archive">Arquivar publicados</option>
                    <option value="trash">Mover rascunhos ou arquivados para a lixeira</option>
                    <option value="restore">Restaurar como rascunhos</option>
                </select>
            </div>
            <button :disabled="bulk.processing" class="rounded-lg bg-teal-800 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">Aplicar</button>
            <ul v-if="bulk.hasErrors" role="alert" class="w-full text-sm text-red-800">
                <li v-for="(error, key) in bulk.errors" :key="key">{{ error }}</li>
            </ul>
        </form>
        <PaginationLinks :previous="articles.prev_page_url" :next="articles.next_page_url" />
    </AdminShell>
</template>
