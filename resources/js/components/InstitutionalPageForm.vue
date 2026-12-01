<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';

export type PageRecord = { id: number; title: string; slug: string; body: string; published: boolean | number };
const props = defineProps<{ item?: PageRecord }>();
const form = useForm({
    title: props.item?.title ?? '', slug: props.item?.slug ?? '', body: props.item?.body ?? '',
    published: Boolean(props.item?.published),
});
function submit() {
    if (props.item) form.patch('/admin/site/paginas/' + props.item.id, { preserveScroll: true });
    else form.post('/admin/site/paginas', { preserveScroll: true, onSuccess: () => form.reset() });
}
</script>

<template>
    <form class="mt-4 space-y-3" @submit.prevent="submit">
        <label class="grid gap-1 text-sm font-semibold">
            Título
            <input v-model="form.title" required maxlength="160" class="rounded-lg border border-slate-400 p-2 font-normal">
        </label>
        <label class="grid gap-1 text-sm font-semibold">
            Slug
            <input v-model="form.slug" required maxlength="160" pattern="[a-z0-9]+(-[a-z0-9]+)*" class="rounded-lg border border-slate-400 p-2 font-normal">
        </label>
        <label class="grid gap-1 text-sm font-semibold">
            Texto da página
            <textarea v-model="form.body" required maxlength="50000" rows="6" class="rounded-lg border border-slate-400 p-2 font-normal" />
        </label>
        <label class="flex gap-2 text-sm font-semibold"><input v-model="form.published" type="checkbox"> Página publicada</label>
        <ul v-if="form.hasErrors" role="alert" class="text-sm text-red-800"><li v-for="(error, key) in form.errors" :key="key">{{ error }}</li></ul>
        <button :disabled="form.processing" class="rounded-lg bg-teal-800 px-4 py-2 font-semibold text-white disabled:opacity-60">Salvar página</button>
    </form>
</template>
