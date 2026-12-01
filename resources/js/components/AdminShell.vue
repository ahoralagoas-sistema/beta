<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';

defineProps<{ portal: string; canManage?: boolean; canManagePlatform?: boolean }>();
const logout = useForm({});
</script>

<template>
    <header class="border-b border-stone-200 bg-white">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center gap-x-6 gap-y-3 px-6 py-4">
            <span class="mr-auto font-bold text-slate-950">{{ portal }}</span>
            <nav aria-label="Administração" class="flex flex-wrap items-center gap-4 text-sm font-semibold text-teal-800">
                <Link href="/admin" class="hover:underline">Painel</Link>
                <Link href="/admin/artigos" class="hover:underline">Artigos</Link>
                <Link href="/admin/midia" class="hover:underline">Mídia</Link>
                <Link href="/admin/pautas" class="hover:underline">Pautas</Link>
                <Link href="/admin/calendario" class="hover:underline">Calendário</Link>
                <Link v-if="canManage" href="/admin/classificacao/editorias" class="hover:underline">Classificação</Link>
                <Link v-if="canManage" href="/admin/site" class="hover:underline">Portal</Link>
                <Link v-if="canManage" href="/admin/home" class="hover:underline">Home</Link>
                <Link v-if="canManage" href="/admin/configuracoes" class="hover:underline">Configurações</Link>
                <Link v-if="canManage" href="/admin/ia" class="hover:underline">IA</Link>
                <Link v-if="canManagePlatform" href="/admin/plataforma" class="hover:underline">Plataforma</Link>
                <Link href="/admin/notificacoes" class="hover:underline">Notificações</Link>
                <Link href="/admin/seguranca" class="hover:underline">Segurança</Link>
                <form @submit.prevent="logout.post('/admin/logout')">
                    <button :disabled="logout.processing" class="hover:underline">Sair</button>
                </form>
            </nav>
        </div>
    </header>
    <main class="mx-auto max-w-5xl px-6 py-10">
        <slot />
    </main>
</template>
