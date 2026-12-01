<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AdminShell from '../../components/AdminShell.vue';

defineProps<{ portal: string; enabled: boolean; pending: boolean; confirmedPassword: boolean; canManage: boolean; canManagePlatform: boolean }>();
const secretKey = ref('');
const recoveryCodes = ref<string[]>([]);
const error = ref('');
const loading = ref(false);
const action = useForm({});
const confirm = useForm({ code: '' });

async function getSecret(kind: 'key' | 'codes') {
    loading.value = true;
    error.value = '';
    try {
        const endpoint = kind === 'key' ? 'two-factor-secret-key' : 'two-factor-recovery-codes';
        const response = await fetch('/admin/user/' + endpoint, {
            headers: { Accept: 'application/json' },
            cache: 'no-store',
        });
        if (!response.ok) throw new Error(String(response.status));
        const data = await response.json();
        if (kind === 'key') secretKey.value = data.secretKey;
        else recoveryCodes.value = data;
    } catch {
        error.value = 'Não foi possível carregar os códigos. Confirme a senha novamente e tente outra vez.';
    } finally {
        loading.value = false;
    }
}

function removeFactor() {
    action.delete('/admin/user/two-factor-authentication', {
        onSuccess: () => {
            secretKey.value = '';
            recoveryCodes.value = [];
        },
    });
}
</script>

<template>
    <AdminShell :portal="portal" :can-manage="canManage" :can-manage-platform="canManagePlatform">
        <h1 class="text-3xl font-bold tracking-tight text-slate-950">Segurança da conta</h1>
        <section class="mt-6 max-w-xl space-y-4 rounded-xl border border-stone-200 bg-white p-6">
            <h2 class="text-xl font-semibold">Verificação em duas etapas</h2>
            <p role="status" class="text-sm text-slate-700">
                {{ enabled ? 'Ativa.' : pending ? 'Aguardando confirmação pelo aplicativo autenticador.' : 'Desativada.' }}
            </p>
            <Link v-if="!confirmedPassword" href="/admin/user/confirm-password" class="font-semibold text-teal-800 underline">Confirmar senha para alterar a configuração</Link>
            <template v-else>
                <button v-if="!enabled && !pending" :disabled="action.processing" class="rounded-lg bg-teal-800 px-4 py-2 text-white disabled:opacity-60" @click="action.post('/admin/user/two-factor-authentication')">Configurar</button>
                <template v-if="pending">
                    <p class="text-sm">Adicione a chave a um aplicativo autenticador e informe o código de seis dígitos que ele gerar.</p>
                    <button :disabled="loading" class="text-sm font-semibold text-teal-800 underline" @click="getSecret('key')">Mostrar chave de configuração</button>
                    <code v-if="secretKey" class="block break-all rounded bg-stone-100 p-2">{{ secretKey }}</code>
                    <form class="flex flex-wrap items-end gap-3" @submit.prevent="confirm.post('/admin/user/confirmed-two-factor-authentication', { onSuccess: () => { secretKey = ''; confirm.reset(); } })">
                        <label class="grid gap-1 text-sm font-semibold">
                            Código do autenticador
                            <input v-model="confirm.code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required class="rounded-lg border border-slate-400 p-2">
                        </label>
                        <button :disabled="confirm.processing" class="rounded-lg bg-teal-800 px-4 py-2 text-white disabled:opacity-60">Ativar</button>
                    </form>
                </template>
                <template v-if="enabled">
                    <button :disabled="loading" class="text-sm font-semibold text-teal-800 underline" @click="getSecret('codes')">Mostrar códigos de recuperação</button>
                    <div v-if="recoveryCodes.length" class="space-y-2 rounded bg-stone-100 p-3 text-sm">
                        <p>Guarde em local seguro. Cada código pode ser usado uma vez.</p>
                        <ul class="grid gap-1 sm:grid-cols-2">
                            <li v-for="code in recoveryCodes" :key="code"><code>{{ code }}</code></li>
                        </ul>
                    </div>
                </template>
                <button v-if="enabled || pending" :disabled="action.processing" class="block text-sm font-semibold text-red-800 underline" @click="removeFactor">{{ enabled ? 'Desativar verificação' : 'Cancelar configuração' }}</button>
            </template>
            <p v-if="error || confirm.errors.code" role="alert" class="text-sm text-red-800">{{ error || confirm.errors.code }}</p>
        </section>
    </AdminShell>
</template>
