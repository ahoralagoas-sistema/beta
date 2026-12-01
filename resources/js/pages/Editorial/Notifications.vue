<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import AdminShell from '../../components/AdminShell.vue';
import PaginationLinks from '../../components/PaginationLinks.vue';

type Notice = { id: number; articleId: number | null; title: string | null; event: string; read: boolean; date: string };
defineProps<{
    portal: string; canManage: boolean;
    notifications: { data: Notice[]; prev_page_url: string | null; next_page_url: string | null };
}>();
const loading = ref(false);
function markRead(id: number) {
    loading.value = true;
    router.patch('/admin/notificacoes/' + id, {}, {
        preserveScroll: true,
        onFinish: () => { loading.value = false; },
    });
}
</script>

<template>
    <AdminShell :portal="portal" :can-manage="canManage">
        <h1 class="text-3xl font-bold text-slate-950">Notificações</h1>
        <p v-if="!notifications.data.length" class="mt-5 text-slate-700">Você ainda não recebeu notificações.</p>
        <ul v-else class="mt-5 divide-y divide-stone-200 rounded-xl border border-stone-200 bg-white">
            <li v-for="item in notifications.data" :key="item.id" class="flex flex-wrap items-center justify-between gap-4 p-4">
                <div class="min-w-0">
                    <p class="font-semibold">{{ item.event }}</p>
                    <Link v-if="item.articleId" :href="'/admin/artigos/' + item.articleId + '/fluxo'" class="break-words text-sm text-teal-900 underline">{{ item.title }}</Link>
                    <p class="text-sm text-slate-600">{{ item.date }}</p>
                </div>
                <button v-if="!item.read" :disabled="loading" type="button" class="text-sm font-semibold text-teal-900 underline disabled:opacity-60" @click="markRead(item.id)">Marcar como lida</button>
                <span v-else class="text-sm text-slate-600">Lida</span>
            </li>
        </ul>
        <PaginationLinks :previous="notifications.prev_page_url" :next="notifications.next_page_url" />
    </AdminShell>
</template>
