<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

type Mode = 'login' | 'forgot' | 'reset' | 'challenge' | 'confirm';
const props = defineProps<{
    mode: Mode;
    portal: string;
    status?: string;
    email?: string;
    token?: string;
    passwordReset?: boolean;
}>();
const recovery = ref(false);
const form = useForm({
    email: props.email ?? '',
    password: '',
    password_confirmation: '',
    token: props.token ?? '',
    code: '',
    recovery_code: '',
});

const screens = {
    login: { title: 'Entrar', action: '/admin/login', label: 'Entrar' },
    forgot: { title: 'Recuperar senha', action: '/admin/forgot-password', label: 'Enviar link' },
    reset: { title: 'Definir nova senha', action: '/admin/reset-password', label: 'Salvar senha' },
    challenge: { title: 'Verificação em duas etapas', action: '/admin/two-factor-challenge', label: 'Verificar' },
    confirm: { title: 'Confirme sua senha', action: '/admin/user/confirm-password', label: 'Confirmar' },
};
const screen = computed(() => screens[props.mode]);

function submit() {
    form.transform(data => {
        switch (props.mode) {
            case 'login': return { email: data.email, password: data.password };
            case 'forgot': return { email: data.email };
            case 'reset': return { email: data.email, token: data.token, password: data.password, password_confirmation: data.password_confirmation };
            case 'challenge': return recovery.value ? { recovery_code: data.recovery_code } : { code: data.code };
            case 'confirm': return { password: data.password };
        }
    }).post(screen.value.action, {
        onFinish: () => form.reset('password', 'password_confirmation', 'code', 'recovery_code'),
    });
}
</script>

<template>
    <main class="mx-auto flex min-h-screen max-w-lg items-center px-6 py-12">
        <section class="w-full rounded-2xl border border-stone-200 bg-white p-6 shadow-sm sm:p-9">
            <p class="font-semibold text-teal-800">{{ portal }}</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">{{ screen.title }}</h1>
            <p v-if="status" role="status" class="mt-4 rounded-lg bg-teal-50 p-3 text-sm text-teal-950">{{ status }}</p>
            <form class="mt-6 space-y-4" @submit.prevent="submit">
                <label v-if="mode === 'login' || mode === 'forgot' || mode === 'reset'" class="grid gap-1 text-sm font-semibold">
                    E-mail
                    <input v-model="form.email" type="email" autocomplete="email" maxlength="254" required class="rounded-lg border border-slate-400 p-2.5 font-normal">
                </label>
                <label v-if="mode === 'login' || mode === 'reset' || mode === 'confirm'" class="grid gap-1 text-sm font-semibold">
                    {{ mode === 'reset' ? 'Nova senha' : 'Senha' }}
                    <input v-model="form.password" type="password" :autocomplete="mode === 'reset' ? 'new-password' : 'current-password'" required class="rounded-lg border border-slate-400 p-2.5 font-normal">
                </label>
                <label v-if="mode === 'reset'" class="grid gap-1 text-sm font-semibold">
                    Confirme a nova senha
                    <input v-model="form.password_confirmation" type="password" autocomplete="new-password" required class="rounded-lg border border-slate-400 p-2.5 font-normal">
                </label>
                <label v-if="mode === 'challenge' && !recovery" class="grid gap-1 text-sm font-semibold">
                    Código do autenticador
                    <input v-model="form.code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required class="rounded-lg border border-slate-400 p-2.5 font-normal">
                </label>
                <label v-if="mode === 'challenge' && recovery" class="grid gap-1 text-sm font-semibold">
                    Código de recuperação
                    <input v-model="form.recovery_code" autocomplete="off" required class="rounded-lg border border-slate-400 p-2.5 font-normal">
                </label>
                <ul v-if="form.hasErrors" role="alert" class="space-y-1 text-sm text-red-800">
                    <li v-for="(error, field) in form.errors" :key="field">{{ error }}</li>
                </ul>
                <button type="submit" :disabled="form.processing" class="w-full rounded-lg bg-teal-800 px-4 py-2.5 font-semibold text-white hover:bg-teal-900 disabled:opacity-60">{{ screen.label }}</button>
            </form>
            <button v-if="mode === 'challenge'" type="button" class="mt-4 text-sm font-semibold text-teal-800 underline" @click="recovery = !recovery; form.clearErrors()">
                {{ recovery ? 'Usar o aplicativo autenticador' : 'Usar um código de recuperação' }}
            </button>
            <Link v-if="mode === 'login' && passwordReset" href="/admin/forgot-password" class="mt-4 inline-block text-sm font-semibold text-teal-800 underline">Esqueci minha senha</Link>
            <Link v-if="mode === 'forgot' || mode === 'reset' || mode === 'challenge'" href="/admin/login" class="mt-4 block text-sm text-teal-800 underline">Voltar para entrar</Link>
        </section>
    </main>
</template>
