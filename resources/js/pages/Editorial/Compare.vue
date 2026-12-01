<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import AdminShell from '../../components/AdminShell.vue';

const props = defineProps<{
    portal: string; canManage: boolean; articleId: number; title: string;
    versionId: number; pastRevision: number; revision: number;
    past: Record<string, unknown>; current: Record<string, unknown>;
    editable: boolean; pastText: string | null; currentText: string | null; contentChanged: boolean;
}>();
const path = '/admin/artigos/' + props.articleId + '/historico';
const form = useForm({ revision: props.revision });
const fields = {
    title: 'Título', slug: 'Slug', eyebrow: 'Chapéu', subtitle: 'Linha fina', summary: 'Resumo',
    sources: 'Fontes', credits: 'Créditos', rights: 'Direitos', seo_title: 'Título SEO',
    seo_description: 'Descrição SEO', planned_at: 'Data prevista (UTC)', term_ids: 'Classificação (IDs)',
    custom_fields: 'Campos personalizados',
};
const changes = computed(() => Object.entries(fields).filter(([key]) => JSON.stringify(props.past[key]) !== JSON.stringify(props.current[key])));

function display(value: unknown): string {
    if (value == null || value === '' || (Array.isArray(value) && value.length === 0)) return 'Vazio';
    if (typeof value === 'string') return value;
    return JSON.stringify(value, null, 2);
}

function restore() {
    if (window.confirm('Restaurar esta versão do rascunho? A versão atual ficará no histórico.')) {
        form.post(path + '/' + props.versionId + '/restaurar');
    }
}
</script>

<template>
    <AdminShell :portal="portal" :can-manage="canManage">
        <Link :href="path" class="text-sm font-semibold text-teal-900 underline">Voltar ao histórico</Link>
        <h1 class="mt-2 text-3xl font-bold text-slate-950">Comparar versões</h1>
        <p class="mt-2 text-slate-700">{{ title }}</p>
        <p v-if="!contentChanged && !changes.length" class="mt-5 text-sm text-slate-700">As duas versões têm o mesmo conteúdo.</p>
        <div v-if="contentChanged" class="mt-6 grid gap-4 lg:grid-cols-2">
            <section class="min-w-0 rounded-xl border border-stone-200 bg-white p-5">
                <h2 class="font-semibold">Versão {{ pastRevision + 1 }}</h2>
                <p class="mt-2 whitespace-pre-wrap break-words text-sm">{{ pastText || 'Sem texto' }}</p>
            </section>
            <section class="min-w-0 rounded-xl border border-stone-200 bg-white p-5">
                <h2 class="font-semibold">Versão atual · {{ revision + 1 }}</h2>
                <p class="mt-2 whitespace-pre-wrap break-words text-sm">{{ currentText || 'Sem texto' }}</p>
            </section>
            <p v-if="pastText === currentText" class="text-sm text-slate-700 lg:col-span-2">O texto é igual. A formatação ou os blocos foram alterados.</p>
        </div>
        <dl v-if="changes.length" class="mt-6 divide-y divide-stone-200 rounded-xl border border-stone-200 bg-white">
            <div v-for="[key, label] in changes" :key="key" class="p-5">
                <dt class="font-semibold">{{ label }}</dt>
                <dd class="mt-2 grid gap-3 sm:grid-cols-2">
                    <div class="min-w-0"><p class="text-sm font-semibold">Anterior</p><p class="whitespace-pre-wrap break-words text-sm">{{ display(past[key]) }}</p></div>
                    <div class="min-w-0"><p class="text-sm font-semibold">Atual</p><p class="whitespace-pre-wrap break-words text-sm">{{ display(current[key]) }}</p></div>
                </dd>
            </div>
        </dl>
        <button v-if="editable" type="button" :disabled="form.processing" class="mt-6 rounded-lg bg-teal-800 px-4 py-2 font-semibold text-white disabled:opacity-60" @click="restore">Restaurar versão {{ pastRevision + 1 }}</button>
        <p v-if="form.errors.revision" role="alert" class="mt-3 text-sm text-red-800">{{ form.errors.revision }}</p>
    </AdminShell>
</template>
