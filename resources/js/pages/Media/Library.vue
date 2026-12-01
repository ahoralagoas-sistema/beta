<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import AdminShell from '../../components/AdminShell.vue';
import MediaItem from '../../components/MediaItem.vue';
import MediaMetadata from '../../components/MediaMetadata.vue';
import PaginationLinks from '../../components/PaginationLinks.vue';

type Asset = InstanceType<typeof MediaItem>['$props']['asset'];
const props = defineProps<{
    portal: string; canManage: boolean; status?: string;
    assets: { data: Asset[]; prev_page_url: string | null; next_page_url: string | null };
    filters: { q?: string; folder?: string; tag?: string };
}>();
const fileInput = ref<HTMLInputElement>();
const filters = reactive({ q: props.filters.q ?? '', folder: props.filters.folder ?? '', tag: props.filters.tag ?? '' });
const upload = useForm({ files: [] as File[], alt: '', credit: '', license: '', folder: '', tags: [] as string[] });
function submit() {
    upload.transform(data => ({ ...data, tags: data.tags.map(tag => tag.trim()).filter(Boolean) }))
        .post('/admin/midia', {
            forceFormData: true,
            onSuccess: () => { upload.reset(); if (fileInput.value) fileInput.value.value = ''; },
        });
}
function search() {
    router.get('/admin/midia', Object.fromEntries(Object.entries(filters).filter(([, value]) => value)));
}
</script>

<template>
    <AdminShell :portal="portal" :can-manage="canManage">
        <h1 class="text-3xl font-bold text-slate-950">Biblioteca de mídia</h1>
        <p v-if="status" role="status" class="mt-4 text-teal-900">{{ status }}</p>
        <details class="mt-5 max-w-2xl rounded-xl border border-stone-200 bg-white p-5">
            <summary class="cursor-pointer font-semibold">Enviar imagens</summary>
            <form class="mt-4 space-y-4" @submit.prevent="submit">
                <label class="grid gap-1 text-sm font-semibold">
                    Arquivos JPEG, PNG ou WebP (até 8, 5 MB por arquivo)
                    <input ref="fileInput" type="file" accept="image/jpeg,image/png,image/webp" multiple required class="max-w-full font-normal" @change="upload.files = Array.from(($event.target as HTMLInputElement).files ?? [])">
                </label>
                <p class="text-sm text-slate-700">Os metadados serão aplicados às imagens novas deste envio.</p>
                <MediaMetadata v-model:alt="upload.alt" v-model:credit="upload.credit" v-model:license="upload.license" v-model:folder="upload.folder" v-model:tags="upload.tags" />
                <ul v-if="upload.hasErrors" role="alert" class="text-sm text-red-800"><li v-for="(error, key) in upload.errors" :key="key">{{ error }}</li></ul>
                <p v-if="upload.progress" role="status" class="text-sm text-slate-700">{{ upload.progress.percentage }}% enviado</p>
                <button :disabled="upload.processing" class="rounded-lg bg-teal-800 px-4 py-2 font-semibold text-white disabled:opacity-60">Enviar imagens</button>
            </form>
        </details>
        <form class="mt-5 flex flex-wrap items-end gap-3" @submit.prevent="search">
            <label class="grid gap-1 text-sm font-semibold">Nome <input v-model="filters.q" type="search" maxlength="120" class="rounded-lg border border-slate-400 bg-white p-2 font-normal"></label>
            <label class="grid gap-1 text-sm font-semibold">Pasta <input v-model="filters.folder" maxlength="120" class="rounded-lg border border-slate-400 bg-white p-2 font-normal"></label>
            <label class="grid gap-1 text-sm font-semibold">Tag <input v-model="filters.tag" maxlength="60" class="rounded-lg border border-slate-400 bg-white p-2 font-normal"></label>
            <button class="rounded-lg border border-slate-400 bg-white px-4 py-2 text-sm font-semibold">Filtrar</button>
        </form>
        <p v-if="!assets.data.length" class="mt-6 text-slate-700">Nenhuma imagem encontrada.</p>
        <div v-else class="mt-6 grid gap-4 md:grid-cols-2">
            <MediaItem v-for="asset in assets.data" :key="asset.id" :asset="asset" />
        </div>
        <PaginationLinks :previous="assets.prev_page_url" :next="assets.next_page_url" />
    </AdminShell>
</template>
