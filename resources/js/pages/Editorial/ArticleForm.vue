<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import type { JSONContent } from '@tiptap/core';
import { onMounted, onUnmounted, ref } from 'vue';
import ArticleEditor from '../../components/ArticleEditor.vue';
import AdminShell from '../../components/AdminShell.vue';

type Term = { id: number; name: string };
type Field = { key: string; value: string | null };
type Draft = {
    content: JSONContent; revision: number; title: string; slug: string; subtitle: string | null; eyebrow: string | null;
    summary: string | null; body: string | null; sources: string | null;
    credits: string | null; rights: string | null; seo_title: string | null;
    seo_description: string | null; planned_at: string | null; custom_fields: Field[];
    category_id: number | null; location_id: number | null; author_ids: number[]; tag_ids: number[];
};
const props = defineProps<{
    portal: string;
    canManage: boolean;
    articleId: number | null;
    initial: Partial<Draft>;
    terms: Partial<Record<'autores' | 'editorias' | 'municipios' | 'tags', Term[]>>;
    status?: string;
}>();
const form = useForm<Draft>({
    title: '', slug: '', subtitle: null, eyebrow: null, summary: null, body: null, sources: null,
    credits: null, rights: null, seo_title: null, seo_description: null, planned_at: null,
    category_id: null, location_id: null, author_ids: [], tag_ids: [],
    ...props.initial,
    custom_fields: props.initial.custom_fields ?? [],
    revision: props.initial.revision ?? 0,
    content: props.initial.content ?? {
        type: 'doc',
        content: (props.initial.body ?? '').split(/\r?\n/).map(text => ({
            type: 'paragraph',
            ...(text ? { content: [{ type: 'text', text }] } : {}),
        })),
    },
});
const fields = [
    { key: 'title', label: 'Título', limit: 180 },
    { key: 'slug', label: 'Slug', limit: 180 },
    { key: 'eyebrow', label: 'Chapéu', limit: 80 },
    { key: 'subtitle', label: 'Linha fina', limit: 240 },
    { key: 'summary', label: 'Resumo', limit: 2000, multiline: true },
    { key: 'sources', label: 'Fontes', limit: 4000, multiline: true },
    { key: 'credits', label: 'Créditos', limit: 4000, multiline: true },
    { key: 'rights', label: 'Direitos', limit: 4000, multiline: true },
    { key: 'seo_title', label: 'Título SEO', limit: 160 },
    { key: 'seo_description', label: 'Descrição SEO', limit: 320, multiline: true },
] as const;

const entryUrl = () => '/admin/artigos/' + props.articleId;

type SaveState = 'idle' | 'waiting' | 'saving' | 'saved' | 'failed' | 'conflict';
const saveState = ref<SaveState>('idle');
const saving = ref(false);
const unsaved = ref(false);
let saveTimer: ReturnType<typeof setTimeout> | undefined;

function queueSave(content: JSONContent) {
    form.content = content;
    unsaved.value = true;
    if (props.articleId === null || saveState.value === 'conflict') return;

    saveState.value = 'waiting';
    clearTimeout(saveTimer);
    saveTimer = setTimeout(autosave, 1200);
}

async function autosave() {
    if (saving.value || form.processing || !unsaved.value || saveState.value === 'conflict' || props.articleId === null) return;

    const token = document.cookie.split('; ').find(cookie => cookie.startsWith('XSRF-TOKEN='))?.slice('XSRF-TOKEN='.length);
    const content = form.content;
    saving.value = true;
    saveState.value = 'saving';
    try {
        const response = await fetch(entryUrl() + '/conteudo', {
            method: 'PATCH',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-XSRF-TOKEN': token ? decodeURIComponent(token) : '',
            },
            body: JSON.stringify({ content, revision: form.revision }),
        });
        if (response.status === 409) {
            saveState.value = 'conflict';
            return;
        }
        if (!response.ok) throw new Error(String(response.status));

        const result = await response.json();
        form.revision = result.revision;
        unsaved.value = form.content !== content;
        saveState.value = unsaved.value ? 'waiting' : 'saved';
        if (unsaved.value) {
            clearTimeout(saveTimer);
            saveTimer = setTimeout(autosave, 1200);
        }
    } catch {
        saveState.value = 'failed';
    } finally {
        saving.value = false;
    }
}

function submit() {
    if (saving.value) return;
    clearTimeout(saveTimer);
    const callbacks: Parameters<typeof form.patch>[1] = {
        onSuccess: page => {
            const initial = page.props.initial as Partial<Draft> | undefined;
            form.revision = initial?.revision ?? form.revision;
            unsaved.value = false;
            saveState.value = 'saved';
        },
    };
    if (props.articleId === null) form.post('/admin/artigos', callbacks);
    else form.patch(entryUrl(), callbacks);
}

function protectUnsaved(event: BeforeUnloadEvent) {
    if (unsaved.value) event.preventDefault();
}

let removeNavigationGuard: (() => void) | undefined;
onMounted(() => {
    window.addEventListener('beforeunload', protectUnsaved);
    removeNavigationGuard = router.on('before', event => {
        if (event.detail.visit.method === 'get' && unsaved.value && !window.confirm('Há alterações de conteúdo que ainda não foram salvas. Sair desta página?')) {
            event.preventDefault();
        }
    });
});
onUnmounted(() => {
    clearTimeout(saveTimer);
    window.removeEventListener('beforeunload', protectUnsaved);
    removeNavigationGuard?.();
});

function remove() {
    if (window.confirm('Mover este rascunho para a lixeira?')) {
        clearTimeout(saveTimer);
        form.delete(entryUrl());
    }
}

function proposeSlug() {
    if (form.slug) return;
    form.slug = form.title.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase()
        .replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 180).replace(/-$/g, '');
}
</script>

<template>
    <AdminShell :portal="portal" :can-manage="canManage">
        <Link href="/admin/artigos" class="text-sm font-semibold text-teal-900 underline">Voltar aos artigos</Link>
        <Link v-if="articleId" :href="entryUrl() + '/fluxo'" class="ml-4 text-sm font-semibold text-teal-900 underline">Fluxo editorial</Link>
        <Link v-if="articleId" :href="entryUrl() + '/historico'" class="ml-4 text-sm font-semibold text-teal-900 underline">Histórico e comentários</Link>
        <Link v-if="articleId" :href="entryUrl() + '/assistente'" class="ml-4 text-sm font-semibold text-teal-900 underline">Assistente de IA</Link>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">{{ articleId ? 'Editar artigo' : 'Novo artigo' }}</h1>
        <p v-if="status" role="status" class="mt-4 text-teal-900">{{ status }}</p>
        <form class="mt-6 max-w-3xl space-y-7 rounded-xl border border-stone-200 bg-white p-5 sm:p-8" @submit.prevent="submit">
            <label v-for="field in fields" :key="field.key" class="grid gap-1 text-sm font-semibold">
                {{ field.label }}
                <textarea v-if="'multiline' in field" v-model="form[field.key]" :maxlength="field.limit" rows="3" class="rounded-lg border border-slate-400 p-2.5 font-normal" />
                <input v-else v-model="form[field.key]" :maxlength="field.limit" :required="field.key === 'title' || field.key === 'slug'" class="rounded-lg border border-slate-400 p-2.5 font-normal" @blur="field.key === 'title' && proposeSlug()">
                <span v-if="form.errors[field.key]" role="alert" class="text-red-800">{{ form.errors[field.key] }}</span>
            </label>
            <ArticleEditor :content="form.content" :disabled="form.processing" @change="queueSave" />
            <div v-if="articleId" class="flex flex-wrap items-center gap-3 text-sm">
                <p role="status" class="text-slate-700">
                    <template v-if="saveState === 'waiting'">Conteúdo aguardando salvamento…</template>
                    <template v-else-if="saveState === 'saving'">Salvando conteúdo…</template>
                    <template v-else-if="saveState === 'saved'">Conteúdo salvo.</template>
                    <template v-else-if="saveState === 'failed'">O conteúdo ainda não foi salvo. Revise os blocos ou tente novamente.</template>
                    <template v-else-if="saveState === 'conflict'">Há uma versão mais recente. Copie suas alterações e reabra o rascunho.</template>
                </p>
                <button v-if="saveState === 'failed'" type="button" class="font-semibold text-teal-900 underline" @click="autosave">Tentar salvar</button>
                <a v-if="!unsaved" :href="entryUrl() + '/previa'" target="_blank" rel="noopener noreferrer" class="font-semibold text-teal-900 underline">Abrir prévia</a>
            </div>
            <fieldset class="grid gap-4 border-t border-stone-200 pt-4 sm:grid-cols-2">
                <legend class="pr-2 font-semibold">Classificação</legend>
                <div class="grid gap-1 text-sm font-semibold">
                    <label for="article-category">Editoria</label>
                    <select id="article-category" v-model="form.category_id" class="min-w-0 rounded-lg border border-slate-400 p-2 font-normal">
                        <option :value="null">Sem editoria</option>
                        <option v-for="term in terms.editorias" :key="term.id" :value="term.id">{{ term.name }}</option>
                    </select>
                </div>
                <div class="grid gap-1 text-sm font-semibold">
                    <label for="article-location">Município</label>
                    <select id="article-location" v-model="form.location_id" class="min-w-0 rounded-lg border border-slate-400 p-2 font-normal">
                        <option :value="null">Sem município</option>
                        <option v-for="term in terms.municipios" :key="term.id" :value="term.id">{{ term.name }}</option>
                    </select>
                </div>
                <fieldset class="space-y-1">
                    <legend class="text-sm font-semibold">Autores</legend>
                    <p v-if="!terms.autores?.length" class="text-sm text-slate-600">Nenhum autor cadastrado.</p>
                    <label v-for="term in terms.autores" :key="term.id" class="flex gap-2 text-sm">
                        <input v-model="form.author_ids" type="checkbox" :value="term.id"> {{ term.name }}
                    </label>
                </fieldset>
                <fieldset class="space-y-1">
                    <legend class="text-sm font-semibold">Tags</legend>
                    <p v-if="!terms.tags?.length" class="text-sm text-slate-600">Nenhuma tag cadastrada.</p>
                    <label v-for="term in terms.tags" :key="term.id" class="flex gap-2 text-sm">
                        <input v-model="form.tag_ids" type="checkbox" :value="term.id"> {{ term.name }}
                    </label>
                </fieldset>
            </fieldset>
            <label class="grid gap-1 text-sm font-semibold">
                Data prevista (horário de Maceió)
                <input v-model="form.planned_at" type="datetime-local" class="rounded-lg border border-slate-400 p-2.5 font-normal">
            </label>
            <fieldset class="space-y-3 border-t border-stone-200 pt-4">
                <legend class="pr-2 font-semibold">Campos personalizados</legend>
                <div v-for="(field, index) in form.custom_fields" :key="index" class="flex flex-wrap items-end gap-3">
                    <label class="grid gap-1 text-sm font-semibold">
                        Nome
                        <input v-model="field.key" maxlength="80" required class="rounded-lg border border-slate-400 p-2 font-normal">
                    </label>
                    <label class="grid gap-1 text-sm font-semibold">
                        Valor
                        <input v-model="field.value" maxlength="1000" class="rounded-lg border border-slate-400 p-2 font-normal">
                    </label>
                    <button type="button" class="p-2 text-sm font-semibold text-red-800 underline" @click="form.custom_fields.splice(index, 1)">Remover campo</button>
                </div>
                <button v-if="form.custom_fields.length < 20" type="button" class="text-sm font-semibold text-teal-900 underline" @click="form.custom_fields.push({ key: '', value: '' })">Adicionar campo</button>
            </fieldset>
            <ul v-if="form.hasErrors" role="alert" class="space-y-1 text-sm text-red-800">
                <li v-for="(error, field) in form.errors" :key="field">{{ error }}</li>
            </ul>
            <div class="flex flex-wrap items-center gap-4">
                <button :disabled="form.processing || saving || saveState === 'conflict'" class="rounded-lg bg-teal-800 px-4 py-2 font-semibold text-white disabled:opacity-60">Salvar rascunho</button>
                <button v-if="articleId" type="button" :disabled="form.processing || saving" class="text-sm font-semibold text-red-800 underline" @click="remove">Mover para a lixeira</button>
            </div>
        </form>
    </AdminShell>
</template>
