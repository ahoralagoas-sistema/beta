<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';

export type AiProviderSettings = {
    engine: string;
    label: string;
    model: string | null;
    enabled: boolean;
    hasKey: boolean;
    dailyLimit: number;
    outputLimit: number;
    usedToday: number;
};

const props = defineProps<{ provider: AiProviderSettings }>();
const form = useForm({
    model: props.provider.model ?? '',
    api_key: '',
    enabled: props.provider.enabled,
    remove_key: false,
    daily_limit: props.provider.dailyLimit,
    output_limit: props.provider.outputLimit,
});
const check = useForm({ provider: '' });
const endpoint = '/admin/ia/provedores/' + props.provider.engine;

function save() {
    form.patch(endpoint, {
        preserveScroll: true,
        onSuccess: () => {
            form.api_key = '';
            form.remove_key = false;
        },
        onFinish: () => { form.api_key = ''; },
    });
}
</script>

<template>
    <details class="rounded-xl border border-stone-200 bg-white p-5">
        <summary class="cursor-pointer font-semibold">
            {{ provider.label }}
            <span class="ml-2 text-sm font-normal text-slate-600">{{ provider.enabled ? 'Ativo' : 'Desativado' }}</span>
        </summary>
        <p class="mt-2 text-sm text-slate-700">{{ provider.usedToday }} de {{ provider.dailyLimit }} solicitações usadas hoje.</p>
        <form class="mt-4 grid gap-4 sm:grid-cols-2" @submit.prevent="save">
            <label class="grid gap-1 text-sm font-semibold">
                ID do modelo
                <input v-model="form.model" maxlength="151" required spellcheck="false" class="min-w-0 rounded-lg border border-slate-400 p-2 font-normal">
            </label>
            <label class="grid gap-1 text-sm font-semibold">
                {{ provider.hasKey ? 'Nova chave de API' : 'Chave de API' }}
                <input v-model="form.api_key" type="password" maxlength="512" autocomplete="new-password" :disabled="form.remove_key" class="min-w-0 rounded-lg border border-slate-400 p-2 font-normal">
            </label>
            <label class="grid gap-1 text-sm font-semibold">
                Limite de solicitações por dia
                <input v-model.number="form.daily_limit" type="number" min="1" max="1000" required class="min-w-0 rounded-lg border border-slate-400 p-2 font-normal">
            </label>
            <label class="grid gap-1 text-sm font-semibold">
                Limite de tokens na resposta
                <input v-model.number="form.output_limit" type="number" min="32" max="8192" required class="min-w-0 rounded-lg border border-slate-400 p-2 font-normal">
            </label>
            <label class="flex gap-2 text-sm font-semibold">
                <input v-model="form.enabled" :disabled="form.remove_key" type="checkbox"> Ativar provedor
            </label>
            <label v-if="provider.hasKey" class="flex gap-2 text-sm font-semibold">
                <input v-model="form.remove_key" type="checkbox" @change="form.enabled = false; form.api_key = ''"> Remover chave registrada
            </label>
            <ul v-if="form.hasErrors" role="alert" class="text-sm text-red-800 sm:col-span-2">
                <li v-for="(error, key) in form.errors" :key="key">{{ error }}</li>
            </ul>
            <button :disabled="form.processing || check.processing" class="justify-self-start rounded-lg bg-teal-800 px-4 py-2 font-semibold text-white disabled:opacity-60">Salvar provedor</button>
        </form>
        <form v-if="provider.enabled" class="mt-4 border-t border-stone-200 pt-4" @submit.prevent="check.post(endpoint + '/testar', { preserveScroll: true })">
            <p class="mb-2 text-sm text-slate-700">O teste envia uma frase ao provedor e pode consumir créditos.</p>
            <button :disabled="check.processing || form.processing || provider.usedToday >= provider.dailyLimit" class="rounded-lg border border-teal-800 px-3 py-2 text-sm font-semibold text-teal-900 disabled:opacity-60">
                {{ check.processing ? 'Testando…' : 'Testar conexão' }}
            </button>
            <p v-if="check.errors.provider" role="alert" class="mt-2 text-sm text-red-800">{{ check.errors.provider }}</p>
        </form>
    </details>
</template>
