<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import AdminShell from '../../components/AdminShell.vue';
import PaginationLinks from '../../components/PaginationLinks.vue';

const props = defineProps<{
    portal: string; canManage: boolean; month: string; previousMonth: string; nextMonth: string;
    previousPage: string | null; nextPage: string | null;
    events: { title: string; event_at: string; id: number; kind: 'artigo' | 'pauta' | 'publicacao' }[];
}>();
const eventTypes = { artigo: 'Data prevista de artigo', pauta: 'Prazo de pauta', publicacao: 'Publicação agendada' };
const monthInput = ref(props.month);
watch(() => props.month, month => { monthInput.value = month; });
</script>

<template>
    <AdminShell :portal="portal" :can-manage="canManage">
        <h1 class="text-3xl font-bold text-slate-950">Calendário editorial</h1>
        <div class="mt-5 flex flex-wrap items-end gap-4">
            <Link :href="'/admin/calendario?month=' + previousMonth" class="py-2 text-sm font-semibold text-teal-900 underline">Mês anterior</Link>
            <form class="flex flex-wrap items-end gap-2" @submit.prevent="router.get('/admin/calendario', { month: monthInput })">
                <label class="grid gap-1 text-sm font-semibold">
                    Mês
                    <input v-model="monthInput" type="month" required pattern="[0-9]{4}-[0-9]{2}" class="rounded-lg border border-slate-400 p-2 font-normal">
                </label>
                <button class="rounded-lg bg-teal-800 px-4 py-2 text-sm font-semibold text-white">Ver mês</button>
            </form>
            <Link :href="'/admin/calendario?month=' + nextMonth" class="py-2 text-sm font-semibold text-teal-900 underline">Próximo mês</Link>
        </div>
        <p v-if="!events.length" class="mt-6 text-slate-700">Nenhum artigo ou pauta com data neste mês.</p>
        <ul v-else class="mt-6 divide-y divide-stone-200 rounded-xl border border-stone-200 bg-white">
            <li v-for="item in events" :key="item.kind + item.id" class="p-4">
                <p class="text-sm font-semibold text-slate-700">{{ item.event_at }} · {{ eventTypes[item.kind] }}</p>
                <Link :href="item.kind === 'pauta' ? '/admin/pautas' : '/admin/artigos/' + item.id" class="break-words font-semibold text-teal-900 underline">{{ item.title }}</Link>
            </li>
        </ul>
        <PaginationLinks :previous="previousPage" :next="nextPage" />
    </AdminShell>
</template>
