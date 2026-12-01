<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import AdminShell from '../../components/AdminShell.vue';
import AiProviderSettings, { type AiProviderSettings as Provider } from '../../components/AiProviderSettings.vue';
import PaginationLinks from '../../components/PaginationLinks.vue';

type Prompt = { task: string; version: number; instruction: string };
type Usage = {
    id: number; engine: string; model: string; task: string; day: string; state: string;
    input_tokens: number | null; output_tokens: number | null; cost_usd: string | null;
};
const props = defineProps<{
    portal: string; providers: Provider[]; tasks: Record<string, string>; prompts: Prompt[];
    usage: { data: Usage[]; prev_page_url: string | null; next_page_url: string | null };
    status?: string; aiReply?: string;
}>();
const form = useForm({ task: '', instruction: '' });
const current = computed(() => props.prompts.find(item => item.task === form.task));
watch(() => form.task, () => {
    form.instruction = current.value?.instruction ?? '';
    form.clearErrors();
});
const states: Record<string, string> = { reserved: 'Registrada', succeeded: 'Concluída', failed: 'Falhou' };
const providers = computed(() => Object.fromEntries(props.providers.map(provider => [provider.engine, provider.label])));
const number = new Intl.NumberFormat('pt-BR');
const currency = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'USD', maximumFractionDigits: 8 });
</script>

<template>
    <AdminShell :portal="portal" can-manage>
        <h1 class="text-3xl font-bold text-slate-950">Inteligência artificial</h1>
        <p v-if="status" role="status" class="mt-3 text-teal-900">{{ status }}</p>
        <p v-if="aiReply" class="mt-2 break-words text-sm text-slate-700">{{ aiReply }}</p>
        <div class="mt-6 grid gap-7 lg:grid-cols-2">
            <section class="min-w-0 space-y-4">
                <h2 class="text-xl font-semibold">Provedores</h2>
                <AiProviderSettings v-for="provider in props.providers" :key="provider.engine" :provider="provider" />
            </section>
            <section class="min-w-0">
                <h2 class="text-xl font-semibold">Prompts por tarefa</h2>
                <form class="mt-4 space-y-4 rounded-xl border border-stone-200 bg-white p-5" @submit.prevent="form.post('/admin/ia/prompts', { preserveScroll: true })">
                    <div class="grid gap-1 text-sm font-semibold">
                        <label for="ai-task">Tarefa editorial</label>
                        <select id="ai-task" v-model="form.task" required class="rounded-lg border border-slate-400 p-2 font-normal">
                            <option value="">Selecione uma opção</option>
                            <option v-for="(label, task) in tasks" :key="task" :value="task">{{ label }}</option>
                        </select>
                    </div>
                    <template v-if="form.task">
                        <p v-if="current" class="text-sm text-slate-700">Versão atual {{ current.version }}.</p>
                        <p v-else class="text-sm text-slate-700">Esta tarefa ainda não tem um prompt.</p>
                        <label class="grid gap-1 text-sm font-semibold">
                            Instruções
                            <textarea v-model="form.instruction" required maxlength="4000" rows="7" class="rounded-lg border border-slate-400 p-2 font-normal" />
                        </label>
                        <ul v-if="form.hasErrors" role="alert" class="text-sm text-red-800"><li v-for="(error, key) in form.errors" :key="key">{{ error }}</li></ul>
                        <button :disabled="form.processing || form.instruction === current?.instruction" class="rounded-lg bg-teal-800 px-4 py-2 font-semibold text-white disabled:opacity-60">Salvar nova versão</button>
                    </template>
                </form>
            </section>
        </div>
        <section class="mt-8">
            <h2 class="text-xl font-semibold">Consumo registrado</h2>
            <p v-if="usage.data.length === 0" class="mt-3 text-sm text-slate-700">Nenhuma solicitação enviada a provedores.</p>
            <ul v-else class="mt-3 divide-y divide-stone-200 rounded-xl border border-stone-200 bg-white">
                <li v-for="item in usage.data" :key="item.id" class="space-y-1 p-4 text-sm">
                    <p class="break-words font-semibold">{{ providers[item.engine] }} · {{ item.model }}</p>
                    <p>{{ tasks[item.task] ?? 'Teste da conexão' }} · {{ item.day.split('-').reverse().join('/') }} · {{ states[item.state] }}</p>
                    <p>Tokens de entrada {{ item.input_tokens === null ? 'indisponíveis' : number.format(item.input_tokens) }} · Tokens de saída {{ item.output_tokens === null ? 'indisponíveis' : number.format(item.output_tokens) }}</p>
                    <p>{{ item.cost_usd === null ? 'Custo não informado pelo provedor' : 'Custo informado pelo provedor ' + currency.format(Number(item.cost_usd)) }}</p>
                </li>
            </ul>
            <PaginationLinks :previous="usage.prev_page_url" :next="usage.next_page_url" />
        </section>
    </AdminShell>
</template>
