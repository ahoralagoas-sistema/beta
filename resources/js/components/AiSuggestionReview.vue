<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

type Field = { label: string; max: number };
export type AiSuggestion = {
    id: number; model: string; task: string; state: string; source_revision: number;
    baseline: Record<string, string | null>; suggestion: string; review_text: string | null;
    applied_field: string | null; created_at: string; fields: Record<string, Field>;
};
const props = defineProps<{ item: AiSuggestion; taskLabel: string; path: string; revision: number }>();
const form = useForm({ decision: '', field: Object.keys(props.item.fields)[0] ?? '', review_text: props.item.suggestion });
const stale = computed(() => props.item.source_revision !== props.revision);
const baseline = computed(() => props.item.baseline.reference ?? props.item.baseline[form.field] ?? '');
const stateLabels: Record<string,string> = {
    pending: 'Aguardando revisão', approved: 'Aprovada para uso manual', applied: 'Aplicada ao rascunho', rejected: 'Descartada',
};

function decide(decision: 'apply' | 'approve' | 'reject') {
    form.decision = decision;
    form.transform(data => decision === 'reject' ? { decision } : data)
        .patch(props.path + '/' + props.item.id, { preserveScroll: true });
}
</script>

<template>
    <details class="rounded-xl border border-stone-200 bg-white p-5">
        <summary class="cursor-pointer break-words font-semibold">
            {{ taskLabel }} · {{ item.created_at }}
            <span class="ml-2 text-sm font-normal text-slate-600">{{ stateLabels[item.state] }}</span>
        </summary>
        <p class="mt-1 break-words text-sm text-slate-700">{{ item.model }}</p>
        <div v-if="Object.keys(item.fields).length > 1" class="mt-4 grid max-w-xs gap-1 text-sm font-semibold">
            <label :for="'target-' + item.id">Campo do rascunho</label>
            <select :id="'target-' + item.id" v-model="form.field" :disabled="item.state !== 'pending'" class="rounded-lg border border-slate-400 p-2 font-normal">
                <option v-for="(field,key) in item.fields" :key="key" :value="key">{{ field.label }}</option>
            </select>
        </div>
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <div class="min-w-0">
                <h3 class="text-sm font-semibold">Texto de referência</h3>
                <p class="mt-2 max-h-64 overflow-auto whitespace-pre-wrap break-words rounded-lg bg-stone-100 p-3 text-sm">{{ baseline || 'Campo vazio no rascunho original.' }}</p>
            </div>
            <div class="min-w-0">
                <h3 class="text-sm font-semibold">Sugestão gerada por IA</h3>
                <p class="mt-2 max-h-64 overflow-auto whitespace-pre-wrap break-words rounded-lg bg-stone-100 p-3 text-sm">{{ item.suggestion }}</p>
            </div>
        </div>
        <form v-if="item.state === 'pending'" class="mt-4 space-y-3" @submit.prevent>
            <label class="grid gap-1 text-sm font-semibold">
                Sua versão revisada
                <textarea v-model="form.review_text" rows="5" maxlength="48000" class="rounded-lg border border-slate-400 p-2 font-normal" />
            </label>
            <p v-if="stale" class="text-sm text-slate-700">O rascunho mudou desde a geração. A aplicação direta está indisponível.</p>
            <p v-else-if="form.field" class="text-sm text-slate-700">O campo {{ item.fields[form.field]?.label }} aceita até {{ item.fields[form.field]?.max }} caracteres. Verifique os fatos antes de aplicar.</p>
            <ul v-if="form.hasErrors" role="alert" class="text-sm text-red-800">
                <li v-for="(error,key) in form.errors" :key="key">{{ error }}</li>
            </ul>
            <div class="flex flex-wrap gap-3">
                <button v-if="form.field && !stale" type="button" :disabled="form.processing || !form.review_text.trim()" class="rounded-lg bg-teal-800 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60" @click="decide('apply')">Aprovar e aplicar ao rascunho</button>
                <button type="button" :disabled="form.processing || !form.review_text.trim()" class="rounded-lg border border-teal-800 px-3 py-2 text-sm font-semibold text-teal-900 disabled:opacity-60" @click="decide('approve')">Aprovar para uso manual</button>
                <button type="button" :disabled="form.processing" class="px-2 py-2 text-sm font-semibold text-red-800 underline" @click="decide('reject')">Descartar</button>
            </div>
        </form>
        <div v-else-if="item.review_text" class="mt-4">
            <h3 class="text-sm font-semibold">Texto aprovado</h3>
            <p class="mt-2 whitespace-pre-wrap break-words text-sm">{{ item.review_text }}</p>
        </div>
    </details>
</template>
