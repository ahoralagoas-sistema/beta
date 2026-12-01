<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';

export type RedirectRecord = { id: number; source: string; destination: string; code: number };
const props = defineProps<{ item?: RedirectRecord }>();
const form = useForm({ source: props.item?.source ?? '', destination: props.item?.destination ?? '', code: props.item?.code ?? 301 });

function submit() {
    if (props.item) form.patch('/admin/redirecionamentos/' + props.item.id, { preserveScroll: true });
    else form.post('/admin/redirecionamentos', { onSuccess: () => form.reset() });
}

function remove() {
    if (props.item && window.confirm('Remover este redirecionamento?')) form.delete('/admin/redirecionamentos/' + props.item.id, { preserveScroll: true });
}
</script>

<template>
    <form class="mt-3 space-y-3" @submit.prevent="submit">
        <label class="grid gap-1 text-sm font-semibold">
            Caminho antigo
            <input v-model="form.source" maxlength="240" required class="rounded-lg border border-slate-400 p-2 font-normal">
        </label>
        <label class="grid gap-1 text-sm font-semibold">
            Destino interno
            <input v-model="form.destination" maxlength="240" required class="rounded-lg border border-slate-400 p-2 font-normal">
        </label>
        <div class="grid gap-1 text-sm font-semibold">
            <label :for="'redirect-code-' + (item?.id ?? 'new')">Tipo</label>
            <select :id="'redirect-code-' + (item?.id ?? 'new')" v-model="form.code" class="rounded-lg border border-slate-400 p-2 font-normal">
                <option :value="301">301 · Permanente</option>
                <option :value="302">302 · Temporário</option>
            </select>
        </div>
        <ul v-if="form.hasErrors" role="alert" class="text-sm text-red-800"><li v-for="(error, key) in form.errors" :key="key">{{ error }}</li></ul>
        <div class="flex flex-wrap items-center gap-4">
            <button :disabled="form.processing" class="rounded-lg bg-teal-800 px-4 py-2 font-semibold text-white disabled:opacity-60">Salvar redirecionamento</button>
            <button v-if="item" :disabled="form.processing" type="button" class="text-sm font-semibold text-red-800 underline" @click="remove">Remover</button>
        </div>
    </form>
</template>
