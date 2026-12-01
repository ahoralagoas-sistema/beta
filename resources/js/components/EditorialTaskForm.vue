<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';

type Task = { id: number; title: string; description: string | null; completed: boolean; due_at: string | null; assignee_id: number | null };
const props = defineProps<{ members: { id: number; name: string }[]; task?: Task }>();
const form = useForm({
    title: props.task?.title ?? '',
    description: props.task?.description ?? '',
    completed: props.task?.completed ?? false,
    due_at: props.task?.due_at ?? '',
    assignee_id: props.task?.assignee_id ?? null,
});

function submit() {
    if (props.task) form.patch('/admin/pautas/' + props.task.id, { preserveScroll: true });
    else form.post('/admin/pautas', { preserveScroll: true, onSuccess: () => form.reset() });
}
</script>

<template>
    <form class="mt-3 grid gap-3 sm:grid-cols-2" @submit.prevent="submit">
        <label class="grid gap-1 text-sm font-semibold sm:col-span-2">
            Título
            <input v-model="form.title" class="rounded-lg border border-slate-400 p-2 font-normal" required maxlength="180">
        </label>
        <label class="grid gap-1 text-sm font-semibold sm:col-span-2">
            Descrição
            <textarea v-model="form.description" class="rounded-lg border border-slate-400 p-2 font-normal" rows="3" maxlength="4000" />
        </label>
        <div class="grid gap-1 text-sm font-semibold">
            <label :for="'assignee-' + (task?.id ?? 'new')">Responsável</label>
            <select :id="'assignee-' + (task?.id ?? 'new')" v-model="form.assignee_id" class="min-w-0 rounded-lg border border-slate-400 p-2 font-normal">
                <option :value="null">Sem responsável</option>
                <option v-for="member in members" :key="member.id" :value="member.id">{{ member.name }}</option>
            </select>
        </div>
        <label class="grid gap-1 text-sm font-semibold">
            Prazo (Maceió)
            <input v-model="form.due_at" type="datetime-local" class="min-w-0 rounded-lg border border-slate-400 p-2 font-normal">
        </label>
        <label v-if="task" class="flex items-center gap-2 text-sm sm:col-span-2">
            <input v-model="form.completed" type="checkbox"> Pauta concluída
        </label>
        <ul v-if="form.hasErrors" role="alert" class="text-sm text-red-800 sm:col-span-2">
            <li v-for="(error, key) in form.errors" :key="key">{{ error }}</li>
        </ul>
        <button :disabled="form.processing" class="justify-self-start rounded-lg bg-teal-800 px-4 py-2 font-semibold text-white disabled:opacity-60">{{ task ? 'Salvar pauta' : 'Criar pauta' }}</button>
    </form>
</template>
