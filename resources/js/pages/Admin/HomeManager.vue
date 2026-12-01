<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import AdminShell from '../../components/AdminShell.vue';
import PaginationLinks from '../../components/PaginationLinks.vue';

type Article = { id: number; title: string };
type Block = { type: 'latest' | 'category' | 'pinned'; title: string; limit: number; category_id?: number | null; articles?: number[] };
type Version = { id: number; createdAt: string; scheduledFor: string | null; activatedAt: string | null; active: boolean };
const props = defineProps<{
    portal: string; selectedId: number | null; status?: string; blocks: Block[]; articles: Article[];
    categories: { id: number; name: string }[];
    versions: { data: Version[]; prev_page_url: string | null; next_page_url: string | null };
}>();
const form = useForm({ blocks: props.blocks.map(block => ({ ...block, articles: [...(block.articles ?? [])] })) });
const activation = useForm({ scheduled_for: '' });
const query = ref('');
const available = ref<Article[]>([...props.articles]);
const titles = ref<Record<number,string>>(Object.fromEntries(props.articles.map(article => [article.id, article.title])));
const searching = ref(false);
const searchError = ref('');
const dragged = ref<number | null>(null);
const candidate = ref<number | null>(null);

watch(() => props.selectedId, () => {
    form.blocks = props.blocks.map(block => ({ ...block, articles: [...(block.articles ?? [])] }));
    for (const article of props.articles) titles.value[article.id] = article.title;
});

function move(from: number, to: number) {
    if (to < 0 || to >= form.blocks.length) return;
    const [block] = form.blocks.splice(from, 1);
    form.blocks.splice(to, 0, block);
}

async function search() {
    searching.value = true;
    searchError.value = '';
    try {
        const response = await fetch('/admin/home/noticias?' + new URLSearchParams({ q: query.value }), { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error();
        available.value = await response.json();
        for (const article of available.value) titles.value[article.id] = article.title;
        candidate.value = null;
        if (!available.value.length) searchError.value = 'Nenhuma notícia publicada corresponde à busca.';
    } catch {
        searchError.value = 'Não foi possível buscar notícias.';
    } finally {
        searching.value = false;
    }
}

function activate() {
    if (props.selectedId !== null) {
        activation.post('/admin/home/' + props.selectedId + '/ativar', { preserveScroll: true, onSuccess: () => activation.reset() });
    }
}
</script>

<template>
    <AdminShell :portal="portal" can-manage>
        <h1 class="text-3xl font-bold text-slate-950">Gerenciar home</h1>
        <p v-if="status" role="status" class="mt-4 text-teal-900">{{ status }}</p>
        <div class="mt-6 grid gap-6 lg:grid-cols-[2fr_1fr]">
            <section class="min-w-0">
                <h2 class="text-xl font-semibold">Blocos</h2>
                <form class="mt-3 space-y-4" @submit.prevent="form.post('/admin/home')">
                    <p v-if="!form.blocks.length" class="text-sm text-slate-700">Uma versão sem blocos usa a lista padrão de últimas notícias.</p>
                    <fieldset v-for="(block,index) in form.blocks" :key="index" class="min-w-0 space-y-3 rounded-xl border border-stone-200 bg-white p-4"
                        @dragover.prevent @drop.prevent="dragged !== null && move(dragged,index); dragged = null">
                        <legend class="px-2 text-sm font-semibold">Bloco {{ index + 1 }}</legend>
                        <div class="flex flex-wrap gap-3 text-sm font-semibold">
                            <span draggable="true" class="hidden cursor-grab font-normal text-slate-700 sm:inline" @dragstart="dragged = index; $event.dataTransfer?.setData('text/plain',String(index))" @dragend="dragged = null">Arrastar bloco</span>
                            <button v-if="index > 0" type="button" class="text-teal-900 underline" @click="move(index,index-1)">Subir</button>
                            <button v-if="index < form.blocks.length - 1" type="button" class="text-teal-900 underline" @click="move(index,index+1)">Descer</button>
                            <button type="button" class="text-red-800 underline" @click="form.blocks.splice(index,1)">Remover bloco</button>
                        </div>
                        <label class="grid gap-1 text-sm font-semibold">Título do bloco
                            <input v-model="block.title" required maxlength="80" class="rounded-lg border border-slate-400 p-2 font-normal">
                        </label>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="grid gap-1 text-sm font-semibold">
                                <label :for="'block-type-' + index">Tipo de bloco</label>
                                <select :id="'block-type-' + index" v-model="block.type" class="rounded-lg border border-slate-400 p-2 font-normal">
                                    <option value="latest">Mais recentes</option><option value="category">Notícias da editoria</option><option value="pinned">Notícias fixadas</option>
                                </select>
                            </div>
                            <label class="grid gap-1 text-sm font-semibold">Quantidade
                                <input v-model.number="block.limit" type="number" required min="1" max="10" class="rounded-lg border border-slate-400 p-2 font-normal">
                            </label>
                        </div>
                        <div v-if="block.type === 'category'" class="grid gap-1 text-sm font-semibold">
                            <label :for="'layout-category-' + index">Editoria</label>
                            <select :id="'layout-category-' + index" v-model="block.category_id" required class="rounded-lg border border-slate-400 p-2 font-normal">
                                <option :value="null">Escolher editoria</option>
                                <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                            </select>
                        </div>
                        <div v-if="block.type === 'pinned'" class="space-y-2 text-sm">
                            <label class="grid gap-1 font-semibold">Buscar notícia publicada
                                <input v-model="query" maxlength="120" class="rounded-lg border border-slate-400 p-2 font-normal">
                            </label>
                            <button type="button" :disabled="searching" class="font-semibold text-teal-900 underline" @click="search">Pesquisar</button>
                            <p v-if="searchError" role="status" class="text-slate-700">{{ searchError }}</p>
                            <div v-if="available.length" class="grid gap-2">
                                <label :for="'pin-candidate-' + index" class="font-semibold">Notícia</label>
                                <select :id="'pin-candidate-' + index" v-model="candidate" class="min-w-0 rounded-lg border border-slate-400 p-2">
                                    <option :value="null">Escolher notícia</option>
                                    <option v-for="item in available" :key="item.id" :value="item.id">{{ item.title }}</option>
                                </select>
                                <button v-if="candidate && !block.articles.includes(candidate) && block.articles.length < 10" type="button" class="justify-self-start font-semibold text-teal-900 underline" @click="block.articles.push(candidate)">Fixar notícia</button>
                            </div>
                            <ol v-if="block.articles.length" class="list-decimal space-y-1 pl-5">
                                <li v-for="(id,pin) in block.articles" :key="id">
                                    {{ titles[id] ?? 'Notícia indisponível' }}
                                    <button type="button" class="ml-2 text-red-800 underline" @click="block.articles.splice(pin,1)">Remover</button>
                                </li>
                            </ol>
                        </div>
                    </fieldset>
                    <ul v-if="form.hasErrors" role="alert" class="text-sm text-red-800"><li v-for="(error, key) in form.errors" :key="key">{{ error }}</li></ul>
                    <div class="flex flex-wrap items-center gap-4">
                        <button v-if="form.blocks.length < 12" type="button" class="text-sm font-semibold text-teal-900 underline" @click="form.blocks.push({type: 'latest', title: '', limit: 3, category_id: null, articles: []})">Adicionar bloco</button>
                        <button :disabled="form.processing" class="rounded-lg bg-teal-800 px-4 py-2 font-semibold text-white disabled:opacity-60">Salvar nova versão</button>
                    </div>
                </form>
            </section>
            <section class="min-w-0 space-y-4">
                <h2 class="text-xl font-semibold">Versões</h2>
                <ol v-if="versions.data.length" class="divide-y divide-stone-200 rounded-xl border border-stone-200 bg-white">
                    <li v-for="item in versions.data" :key="item.id" class="p-4">
                        <Link :href="'/admin/home?version=' + item.id" class="text-sm font-semibold text-teal-900 underline">Abrir versão de {{ item.createdAt }}</Link>
                        <p class="text-sm text-slate-700">{{ item.active ? 'Ativa' : item.scheduledFor ? 'Agendada para ' + item.scheduledFor : 'Disponível para ativar' }}</p>
                    </li>
                </ol>
                <p v-else class="text-sm text-slate-700">Nenhuma versão salva.</p>
                <PaginationLinks :previous="versions.prev_page_url" :next="versions.next_page_url" />
                <div v-if="selectedId" class="space-y-3 rounded-xl border border-stone-200 bg-white p-4">
                    <a :href="'/admin/home/' + selectedId + '/previa'" target="_blank" rel="noopener noreferrer" class="font-semibold text-teal-900 underline">Prévia da versão salva</a>
                    <form class="space-y-3" @submit.prevent="activate">
                        <label class="grid gap-1 text-sm font-semibold">Agendar para (Maceió, opcional)
                            <input v-model="activation.scheduled_for" type="datetime-local" class="min-w-0 rounded-lg border border-slate-400 p-2 font-normal">
                        </label>
                        <p v-if="activation.errors.scheduled_for" role="alert" class="text-sm text-red-800">{{ activation.errors.scheduled_for }}</p>
                        <button :disabled="activation.processing" class="rounded-lg bg-teal-800 px-4 py-2 font-semibold text-white disabled:opacity-60">{{ activation.scheduled_for ? 'Agendar versão' : 'Ativar versão salva' }}</button>
                    </form>
                </div>
            </section>
        </div>
    </AdminShell>
</template>
