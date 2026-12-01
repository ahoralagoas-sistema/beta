<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import AdminShell from '../../components/AdminShell.vue';
import PaginationLinks from '../../components/PaginationLinks.vue';

type Page<T> = { data: T[]; prev_page_url: string | null; next_page_url: string | null };
const props = defineProps<{
    portal: string;
    canManage: boolean;
    articleId: number;
    title: string;
    status?: string;
    versions: Page<{ id: number; revision: number; created_at: string }>;
    comments: Page<{ id: number; author: string | null; text: string; created_at: string }>;
}>();
const form = useForm({ text: '' });
const path = '/admin/artigos/' + props.articleId;
</script>

<template>
    <AdminShell :portal="portal" :can-manage="canManage">
        <Link :href="path" class="text-sm font-semibold text-teal-900 underline">Voltar ao rascunho</Link>
        <h1 class="mt-2 text-3xl font-bold text-slate-950">{{ title }}</h1>
        <p v-if="status" role="status" class="mt-4 text-teal-900">{{ status }}</p>
        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <section class="min-w-0 rounded-xl border border-stone-200 bg-white p-5">
                <h2 class="text-xl font-semibold">Versões anteriores</h2>
                <p v-if="!versions.data.length" class="mt-3 text-sm text-slate-600">O rascunho ainda não possui versões anteriores.</p>
                <ul v-else class="mt-3 divide-y divide-stone-200">
                    <li v-for="version in versions.data" :key="version.id" class="py-3">
                        <Link :href="path + '/historico/' + version.id" class="font-semibold text-teal-900 underline">Comparar versão {{ version.revision + 1 }}</Link>
                        <p class="text-sm text-slate-600">Substituída em {{ version.created_at }}</p>
                    </li>
                </ul>
                <PaginationLinks :previous="versions.prev_page_url" :next="versions.next_page_url" />
            </section>
            <section class="min-w-0 rounded-xl border border-stone-200 bg-white p-5">
                <h2 class="text-xl font-semibold">Comentários internos</h2>
                <form class="mt-3 space-y-3" @submit.prevent="form.post(path + '/comentarios', { onSuccess: () => form.reset() })">
                    <label class="grid gap-1 text-sm font-semibold">
                        Novo comentário
                        <textarea v-model="form.text" required maxlength="2000" rows="3" class="rounded-lg border border-slate-400 p-2 font-normal" />
                    </label>
                    <p v-if="form.errors.text" role="alert" class="text-sm text-red-800">{{ form.errors.text }}</p>
                    <button :disabled="form.processing" class="rounded-lg bg-teal-800 px-4 py-2 font-semibold text-white disabled:opacity-60">Registrar comentário</button>
                </form>
                <ul v-if="comments.data.length" class="mt-3 divide-y divide-stone-200">
                    <li v-for="comment in comments.data" :key="comment.id" class="py-3">
                        <p class="text-sm font-semibold">{{ comment.author ?? 'Conta removida' }} · {{ comment.created_at }}</p>
                        <p class="mt-1 whitespace-pre-wrap break-words text-slate-700">{{ comment.text }}</p>
                    </li>
                </ul>
                <PaginationLinks :previous="comments.prev_page_url" :next="comments.next_page_url" />
            </section>
        </div>
    </AdminShell>
</template>
