<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import AdminShell from '../../components/AdminShell.vue';
import AiSuggestionReview, { type AiSuggestion } from '../../components/AiSuggestionReview.vue';
import PaginationLinks from '../../components/PaginationLinks.vue';

const props = defineProps<{
    portal: string; canManage: boolean; article: { id: number; title: string; revision: number };
    status?: string; tasks: Record<string,string>; availableTasks: Record<string,string>;
    providers: { engine: string; label: string; model: string }[];
    suggestions: { data: AiSuggestion[]; prev_page_url: string | null; next_page_url: string | null };
}>();
const entry = '/admin/artigos/' + props.article.id;
const path = entry + '/assistente';
const form = useForm({ engine: '', task: '', provider: '' });
const ready = computed(() => props.providers.length > 0 && Object.keys(props.availableTasks).length > 0);
</script>

<template>
    <AdminShell :portal="portal" :can-manage="canManage">
        <Link :href="entry" class="text-sm font-semibold text-teal-900 underline">Voltar ao rascunho</Link>
        <h1 class="mt-2 text-3xl font-bold text-slate-950">Assistente editorial</h1>
        <p class="mt-2 break-words text-slate-700">{{ article.title }}</p>
        <p v-if="status" role="status" class="mt-4 text-teal-900">{{ status }}</p>
        <form v-if="ready" class="mt-5 max-w-2xl space-y-4 rounded-xl border border-stone-200 bg-white p-5" @submit.prevent="form.post(path)">
            <div class="grid gap-3 sm:grid-cols-2">
                <div class="grid gap-1 text-sm font-semibold">
                    <label for="assistant-provider">Provedor e modelo</label>
                    <select id="assistant-provider" v-model="form.engine" required class="min-w-0 rounded-lg border border-slate-400 p-2 font-normal">
                        <option value="">Selecione um provedor</option>
                        <option v-for="item in providers" :key="item.engine" :value="item.engine">{{ item.label }} · {{ item.model }}</option>
                    </select>
                </div>
                <div class="grid gap-1 text-sm font-semibold">
                    <label for="assistant-task">Tarefa</label>
                    <select id="assistant-task" v-model="form.task" required class="rounded-lg border border-slate-400 p-2 font-normal">
                        <option value="">Selecione a tarefa</option>
                        <option v-for="(label,task) in availableTasks" :key="task" :value="task">{{ label }}</option>
                    </select>
                </div>
            </div>
            <p class="text-sm text-slate-700">Ao gerar, você envia ao provedor o título, a linha fina, o resumo, um trecho das fontes e até 11.000 caracteres do texto. Envie apenas material autorizado. A chamada pode consumir créditos.</p>
            <ul v-if="form.hasErrors" role="alert" class="text-sm text-red-800">
                <li v-for="(error,key) in form.errors" :key="key">{{ error }}</li>
            </ul>
            <button :disabled="form.processing" class="rounded-lg bg-teal-800 px-4 py-2 font-semibold text-white disabled:opacity-60">{{ form.processing ? 'Gerando…' : 'Gerar sugestão' }}</button>
        </form>
        <div v-else class="mt-5 space-y-2 rounded-xl border border-stone-200 bg-white p-5">
            <p class="text-sm text-slate-700">A geração exige um provedor ativo e um prompt configurado para a tarefa.</p>
            <Link v-if="canManage" href="/admin/ia" class="text-sm font-semibold text-teal-900 underline">Configurar IA</Link>
        </div>
        <section class="mt-8">
            <h2 class="text-xl font-semibold">Sugestões e revisões</h2>
            <p v-if="suggestions.data.length === 0" class="mt-3 text-sm text-slate-700">Este rascunho ainda não tem sugestões.</p>
            <div v-else class="mt-4 space-y-4">
                <AiSuggestionReview v-for="item in suggestions.data" :key="item.id" :item="item" :task-label="tasks[item.task]" :revision="article.revision" :path="path" />
            </div>
            <PaginationLinks :previous="suggestions.prev_page_url" :next="suggestions.next_page_url" />
        </section>
    </AdminShell>
</template>
