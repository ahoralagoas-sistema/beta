<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AdminShell from '../../components/AdminShell.vue';
import EditorialTermForm from '../../components/EditorialTermForm.vue';
import PaginationLinks from '../../components/PaginationLinks.vue';

defineProps<{
    portal: string;
    kind: string;
    kinds: Record<string, string>;
    status?: string;
    terms: { data: { id: number; name: string; slug: string }[]; prev_page_url: string | null; next_page_url: string | null };
}>();
</script>

<template>
    <AdminShell :portal="portal" can-manage>
        <h1 class="text-3xl font-bold tracking-tight text-slate-950">{{ kinds[kind] }}</h1>
        <nav aria-label="Tipos de classificação" class="mt-4 flex flex-wrap gap-4 text-sm font-semibold text-teal-900">
            <Link v-for="(label, key) in kinds" :key="key" :href="'/admin/classificacao/' + key" :aria-current="key === kind ? 'page' : undefined" class="underline">{{ label }}</Link>
        </nav>
        <p v-if="status" role="status" class="mt-4 text-teal-900">{{ status }}</p>
        <section class="mt-6 rounded-xl border border-stone-200 bg-white">
            <h2 class="px-5 pt-4 text-lg font-bold">Novo cadastro</h2>
            <EditorialTermForm :key="kind" :kind="kind" />
        </section>
        <p v-if="terms.data.length === 0" class="mt-6 text-slate-700">Nenhum item cadastrado.</p>
        <ul v-else class="mt-6 divide-y divide-stone-200 rounded-xl border border-stone-200 bg-white">
            <li v-for="term in terms.data" :key="term.id">
                <EditorialTermForm :kind="kind" :term="term" />
            </li>
        </ul>
        <PaginationLinks :previous="terms.prev_page_url" :next="terms.next_page_url" />
    </AdminShell>
</template>
