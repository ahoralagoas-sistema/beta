<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import AdminShell from '../../components/AdminShell.vue';
import EditorialTaskForm from '../../components/EditorialTaskForm.vue';
import PaginationLinks from '../../components/PaginationLinks.vue';

type Task = { id: number; title: string; description: string | null; assignee: string | null; assignee_id: number | null; completed: boolean; due_at: string | null };
defineProps<{
    portal: string; canManage: boolean; status?: string;
    members: { id: number; name: string }[];
    tasks: { data: Task[]; prev_page_url: string | null; next_page_url: string | null };
}>();
const pending = ref<number | null>(null);
function toggle(task: Task) {
    pending.value = task.id;
    router.patch('/admin/pautas/' + task.id, { completed: !task.completed }, { preserveScroll: true, onFinish: () => { pending.value = null; } });
}
</script>

<template>
    <AdminShell :portal="portal" :can-manage="canManage">
        <h1 class="text-3xl font-bold text-slate-950">Pautas</h1>
        <p v-if="status" role="status" class="mt-4 text-teal-900">{{ status }}</p>
        <details v-if="canManage" class="mt-5 rounded-xl border border-stone-200 bg-white p-5">
            <summary class="cursor-pointer font-semibold">Nova pauta</summary>
            <EditorialTaskForm :members="members" />
        </details>
        <p v-if="!tasks.data.length" class="mt-5 text-slate-700">Nenhuma pauta disponível.</p>
        <ul v-else class="mt-6 space-y-3">
            <li v-for="task in tasks.data" :key="task.id" class="rounded-xl border border-stone-200 bg-white p-5">
                <h2 class="break-words font-semibold">{{ task.title }}</h2>
                <p v-if="task.description" class="mt-2 whitespace-pre-wrap break-words text-sm text-slate-700">{{ task.description }}</p>
                <p class="mt-2 text-sm text-slate-700">{{ task.completed ? 'Concluída' : 'Aberta' }} · {{ task.assignee ?? 'Sem responsável' }}</p>
                <p v-if="task.due_at" class="text-sm text-slate-700">Prazo: {{ task.due_at.replace('T', ' ') }}</p>
                <details v-if="canManage" class="mt-4">
                    <summary class="cursor-pointer text-sm font-semibold text-teal-900">Editar pauta</summary>
                    <EditorialTaskForm :members="members" :task="task" />
                </details>
                <button v-else :disabled="pending !== null" type="button" class="mt-4 text-sm font-semibold text-teal-900 underline disabled:opacity-60" @click="toggle(task)">{{ task.completed ? 'Reabrir pauta' : 'Concluir pauta' }}</button>
            </li>
        </ul>
        <PaginationLinks :previous="tasks.prev_page_url" :next="tasks.next_page_url" />
    </AdminShell>
</template>
