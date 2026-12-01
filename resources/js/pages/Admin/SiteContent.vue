<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import AdminShell from '../../components/AdminShell.vue';
import InstitutionalPageForm, { type PageRecord } from '../../components/InstitutionalPageForm.vue';
import PaginationLinks from '../../components/PaginationLinks.vue';

type MenuItem = { label: string; kind: 'home' | 'search' | 'page' | 'term'; target: number | null };
const props = defineProps<{
    portal: string; status?: string; enabled: boolean; menu: MenuItem[];
    pages: { data: PageRecord[]; prev_page_url: string | null; next_page_url: string | null };
    targets: { page: { id: number; label: string }[]; term: { id: number; label: string; kind: string }[] };
}>();
const form = useForm({ links: props.menu.map(item => ({ ...item })) });

function move(index: number, step: number) {
    const target = index + step;
    if (target < 0 || target >= form.links.length) return;
    const [item] = form.links.splice(index, 1);
    form.links.splice(target, 0, item);
}
</script>

<template>
    <AdminShell :portal="portal" can-manage>
        <h1 class="text-3xl font-bold text-slate-950">Conteúdo do portal</h1>
        <Link href="/admin/redirecionamentos" class="mt-3 inline-block text-sm font-semibold text-teal-900 underline">Gerenciar redirecionamentos</Link>
        <p v-if="!enabled" class="mt-4 text-sm text-slate-700">A abertura do portal está desativada neste ambiente.</p>
        <p v-if="status" role="status" class="mt-4 text-teal-900">{{ status }}</p>
        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <section class="min-w-0 space-y-4">
                <h2 class="text-xl font-semibold">Páginas institucionais</h2>
                <details class="rounded-xl border border-stone-200 bg-white p-5">
                    <summary class="cursor-pointer font-semibold">Nova página</summary>
                    <InstitutionalPageForm />
                </details>
                <p v-if="!pages.data.length" class="text-sm text-slate-700">Nenhuma página cadastrada.</p>
                <details v-for="item in pages.data" :key="item.id" class="rounded-xl border border-stone-200 bg-white p-5">
                    <summary class="cursor-pointer break-words font-semibold">{{ item.title }} · {{ item.published ? 'Publicada' : 'Rascunho' }}</summary>
                    <a v-if="enabled && item.published" :href="'/paginas/' + item.slug" target="_blank" rel="noopener noreferrer" class="mt-2 block text-sm font-semibold text-teal-900 underline">Abrir página pública</a>
                    <InstitutionalPageForm :item="item" />
                </details>
                <PaginationLinks :previous="pages.prev_page_url" :next="pages.next_page_url" />
            </section>
            <section class="min-w-0">
                <h2 class="text-xl font-semibold">Menu principal</h2>
                <form class="mt-4 space-y-4 rounded-xl border border-stone-200 bg-white p-5" @submit.prevent="form.patch('/admin/site/menu')">
                    <p v-if="!form.links.length" class="text-sm text-slate-700">O menu padrão mostra o link Início.</p>
                    <fieldset v-for="(item,index) in form.links" :key="index" class="space-y-3 rounded-lg border border-stone-200 p-3">
                        <legend class="px-1 text-sm font-semibold">Link {{ index + 1 }}</legend>
                        <label class="grid gap-1 text-sm font-semibold">
                            Texto do link
                            <input v-model="item.label" required maxlength="70" class="rounded-lg border border-slate-400 p-2 font-normal">
                        </label>
                        <div class="grid gap-1 text-sm font-semibold">
                            <label :for="'menu-kind-' + index">Destino</label>
                            <select :id="'menu-kind-' + index" v-model="item.kind" class="rounded-lg border border-slate-400 p-2 font-normal" @change="item.target = null">
                                <option value="home">Início</option>
                                <option value="search">Busca</option>
                                <option value="page">Página institucional</option>
                                <option value="term">Editoria, município ou autoria</option>
                            </select>
                        </div>
                        <div v-if="item.kind === 'page' || item.kind === 'term'" class="grid gap-1 text-sm font-semibold">
                            <label :for="'menu-target-' + index">Item</label>
                            <select :id="'menu-target-' + index" v-model="item.target" required class="min-w-0 rounded-lg border border-slate-400 p-2 font-normal">
                                <option :value="null">Selecionar</option>
                                <option v-for="target in targets[item.kind]" :key="target.id" :value="target.id">{{ target.label }}</option>
                            </select>
                        </div>
                        <div class="flex flex-wrap gap-3 text-sm font-semibold">
                            <button v-if="index > 0" type="button" class="text-teal-900 underline" @click="move(index,-1)">Subir</button>
                            <button v-if="index < form.links.length - 1" type="button" class="text-teal-900 underline" @click="move(index,1)">Descer</button>
                            <button type="button" class="text-red-800 underline" @click="form.links.splice(index,1)">Remover link</button>
                        </div>
                    </fieldset>
                    <ul v-if="form.hasErrors" role="alert" class="text-sm text-red-800"><li v-for="(error, key) in form.errors" :key="key">{{ error }}</li></ul>
                    <div class="flex flex-wrap items-center gap-4">
                        <button v-if="form.links.length < 12" type="button" class="text-sm font-semibold text-teal-900 underline" @click="form.links.push({ label: '', kind: 'home', target: null })">Adicionar link</button>
                        <button :disabled="form.processing" class="rounded-lg bg-teal-800 px-4 py-2 font-semibold text-white disabled:opacity-60">Salvar menu</button>
                    </div>
                </form>
            </section>
        </div>
    </AdminShell>
</template>
