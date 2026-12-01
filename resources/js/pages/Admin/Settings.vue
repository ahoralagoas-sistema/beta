<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import AdminShell from '../../components/AdminShell.vue';

const props = defineProps<{ portal: string; name: string; tagline: string | null; theme: string; newsletterUrl: string | null; themes: Record<string, string>; status?: string; canManagePlatform: boolean }>();
const form = useForm({ name: props.name, tagline: props.tagline ?? '', portal_theme: props.theme, newsletter_url: props.newsletterUrl ?? '' });
</script>

<template>
    <AdminShell :portal="portal" can-manage :can-manage-platform="canManagePlatform">
        <h1 class="text-3xl font-bold tracking-tight text-slate-950">Configurações do portal</h1>
        <p v-if="status" role="status" class="mt-4 text-teal-900">{{ status }}</p>
        <form class="mt-6 max-w-xl space-y-5 rounded-xl border border-stone-200 bg-white p-6" @submit.prevent="form.patch('/admin/configuracoes')">
            <label class="grid gap-1 text-sm font-semibold">
                Nome do portal
                <input v-model="form.name" class="rounded-lg border border-slate-400 p-2.5 font-normal" required maxlength="120">
                <span v-if="form.errors.name" role="alert" class="text-red-800">{{ form.errors.name }}</span>
            </label>
            <label class="grid gap-1 text-sm font-semibold">
                Descrição
                <textarea v-model="form.tagline" class="rounded-lg border border-slate-400 p-2.5 font-normal" rows="3" maxlength="180" />
                <span v-if="form.errors.tagline" role="alert" class="text-red-800">{{ form.errors.tagline }}</span>
            </label>
            <div class="grid gap-1 text-sm font-semibold">
                <label for="the-theme">Tema do portal</label>
                <select id="the-theme" v-model="form.portal_theme" class="rounded-lg border border-slate-400 p-2 font-normal">
                    <option v-for="(label, key) in themes" :key="key" :value="key">{{ label }}</option>
                </select>
                <span v-if="form.errors.portal_theme" role="alert" class="text-red-800">{{ form.errors.portal_theme }}</span>
            </div>
            <label class="grid gap-1 text-sm font-semibold">
                Endereço de inscrição na newsletter (opcional)
                <input v-model="form.newsletter_url" type="url" maxlength="500" placeholder="https://" class="rounded-lg border border-slate-400 p-2.5 font-normal">
                <span v-if="form.errors.newsletter_url" role="alert" class="text-red-800">{{ form.errors.newsletter_url }}</span>
            </label>
            <button :disabled="form.processing" class="rounded-lg bg-teal-800 px-4 py-2 font-semibold text-white disabled:opacity-60">Salvar</button>
        </form>
    </AdminShell>
</template>
