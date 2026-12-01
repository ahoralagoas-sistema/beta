<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';

const props = defineProps<{ kind: string; term?: { id: number; name: string; slug: string } }>();
const form = useForm({ name: props.term?.name ?? '', slug: props.term?.slug ?? '' });
const root = '/admin/classificacao/' + props.kind;

function submit() {
    if (props.term) form.patch(root + '/' + props.term.id, { preserveScroll: true });
    else form.post(root, { onSuccess: () => form.reset() });
}

function remove() {
    if (props.term && window.confirm('Excluir este item de classificação?')) {
        form.delete(root + '/' + props.term.id, { preserveScroll: true });
    }
}
</script>

<template>
    <form class="space-y-2 px-5 py-4" @submit.prevent="submit">
        <div class="flex flex-wrap items-end gap-3">
            <label class="grid gap-1 text-sm font-semibold">
                Nome
                <input v-model="form.name" required maxlength="120" class="rounded-lg border border-slate-400 p-2 font-normal">
            </label>
            <label class="grid gap-1 text-sm font-semibold">
                Slug
                <input v-model="form.slug" required maxlength="120" pattern="[a-z0-9]+(-[a-z0-9]+)*" class="rounded-lg border border-slate-400 p-2 font-normal">
            </label>
            <button :disabled="form.processing" class="rounded-lg bg-teal-800 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">{{ term ? 'Salvar' : 'Cadastrar' }}</button>
            <button v-if="term" type="button" :disabled="form.processing" class="p-2 text-sm font-semibold text-red-800 underline" @click="remove">Excluir</button>
        </div>
        <ul v-if="form.hasErrors" role="alert" class="text-sm text-red-800">
            <li v-for="(error, field) in form.errors" :key="field">{{ error }}</li>
        </ul>
    </form>
</template>
