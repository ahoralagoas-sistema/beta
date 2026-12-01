<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import AdminShell from '../../components/AdminShell.vue';
import PaginationLinks from '../../components/PaginationLinks.vue';

const props = defineProps<{
    portal: string; canManage: boolean; status?: string;
    article: { id: number; title: string; status: string; label: string; revision: number; publishAt: string | null; breakingUntil: string | null; publishedAt: string | null };
    available: string[]; actions: Record<string, string>;
    history: { data: { id: number; event: string; note: string | null; created_at: string }[]; prev_page_url: string | null; next_page_url: string | null };
}>();
const entry = '/admin/artigos/' + props.article.id;
const form = useForm({ action: '', revision: props.article.revision, publish_at: '', hours: 4, title: props.article.title, note: '' });
watch(() => props.article.revision, revision => {
    form.reset('action', 'publish_at', 'hours', 'note');
    form.revision = revision;
    form.title = props.article.title;
});
const confirmedActions = ['publish', 'archive', 'trash'];
function submit() {
    if (confirmedActions.includes(form.action) && !window.confirm(props.actions[form.action] + '?')) return;
    form.post(entry + '/fluxo');
}
</script>

<template>
    <AdminShell :portal="portal" :can-manage="canManage">
        <Link href="/admin/artigos" class="text-sm font-semibold text-teal-900 underline">Voltar aos artigos</Link>
        <h1 class="mt-2 break-words text-3xl font-bold text-slate-950">{{ article.title }}</h1>
        <p class="mt-2 font-semibold text-slate-700">{{ article.label }}</p>
        <p v-if="article.publishAt" class="text-sm text-slate-700">Agendado para {{ article.publishAt }} (Maceió)</p>
        <p v-if="article.publishedAt" class="text-sm text-slate-700">Publicado em {{ article.publishedAt }} (Maceió)</p>
        <p v-if="article.breakingUntil" class="text-sm text-slate-700">Destaque de última hora até {{ article.breakingUntil }} (Maceió)</p>
        <div class="mt-4 flex flex-wrap gap-4 text-sm font-semibold text-teal-900">
            <Link v-if="article.status === 'draft'" :href="entry" class="underline">Editar rascunho</Link>
            <Link v-if="article.status !== 'trashed'" :href="entry + '/historico'" class="underline">Histórico e comentários</Link>
            <a v-if="article.status !== 'trashed'" :href="entry + '/previa'" target="_blank" rel="noopener noreferrer" class="underline">Prévia privada</a>
        </div>
        <p v-if="status" role="status" class="mt-5 text-teal-900">{{ status }}</p>
        <form v-if="available.length" class="mt-6 max-w-xl space-y-4 rounded-xl border border-stone-200 bg-white p-5" @submit.prevent="submit">
            <div class="grid gap-1 text-sm font-semibold">
                <label for="workflow-action">Ação editorial</label>
                <select id="workflow-action" v-model="form.action" class="min-w-0 rounded-lg border border-slate-400 p-2 font-normal" required>
                    <option value="">Escolher ação</option>
                    <option v-for="action in available" :key="action" :value="action">{{ actions[action] }}</option>
                </select>
            </div>
            <label v-if="form.action === 'schedule'" class="grid gap-1 text-sm font-semibold">
                Publicar em (Maceió)
                <input v-model="form.publish_at" type="datetime-local" required class="min-w-0 rounded-lg border border-slate-400 p-2 font-normal">
            </label>
            <label v-if="form.action === 'breaking_on'" class="grid gap-1 text-sm font-semibold">
                Horas em destaque
                <input v-model.number="form.hours" type="number" min="1" max="24" required class="rounded-lg border border-slate-400 p-2 font-normal">
            </label>
            <label v-if="form.action === 'correct'" class="grid gap-1 text-sm font-semibold">
                Título corrigido
                <input v-model="form.title" required maxlength="180" class="rounded-lg border border-slate-400 p-2 font-normal">
            </label>
            <label v-if="form.action === 'correct' || form.action === 'changes'" class="grid gap-1 text-sm font-semibold">
                {{ form.action === 'correct' ? 'Nota de correção' : 'O que precisa ser revisto' }}
                <textarea v-model="form.note" required rows="3" maxlength="2000" class="rounded-lg border border-slate-400 p-2 font-normal" />
            </label>
            <ul v-if="form.hasErrors" role="alert" class="text-sm text-red-800">
                <li v-for="(error, key) in form.errors" :key="key">{{ error }}</li>
            </ul>
            <button :disabled="form.processing || !form.action" class="rounded-lg bg-teal-800 px-4 py-2 font-semibold text-white disabled:opacity-60">Confirmar ação</button>
        </form>
        <section class="mt-7">
            <h2 class="text-xl font-semibold">Movimentações</h2>
            <p v-if="!history.data.length" class="mt-3 text-sm text-slate-700">Ainda não há movimentações.</p>
            <ul v-else class="mt-3 divide-y divide-stone-200 rounded-xl border border-stone-200 bg-white">
                <li v-for="item in history.data" :key="item.id" class="p-4">
                    <p class="font-semibold">{{ item.event }} <span class="text-sm font-normal text-slate-600">· {{ item.created_at }}</span></p>
                    <p v-if="item.note" class="mt-1 whitespace-pre-wrap break-words text-sm">{{ item.note }}</p>
                </li>
            </ul>
            <PaginationLinks :previous="history.prev_page_url" :next="history.next_page_url" />
        </section>
    </AdminShell>
</template>
