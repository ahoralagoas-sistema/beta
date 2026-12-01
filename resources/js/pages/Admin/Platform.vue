<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import AdminShell from '../../components/AdminShell.vue';

type Portal = { id: number; name: string; active: boolean; domains: string[]; canChange: boolean };
defineProps<{
    portal: string;
    canManage: boolean;
    portals: { data: Portal[]; prev_page_url: string | null; next_page_url: string | null };
}>();
const form = useForm({ active: false });

function toggle(portal: Portal) {
    if (portal.active && !window.confirm(`Suspender o acesso a ${portal.name}?`)) return;
    form.active = !portal.active;
    form.patch('/admin/plataforma/' + portal.id, { preserveScroll: true });
}
</script>

<template>
    <AdminShell :portal="portal" :can-manage="canManage" can-manage-platform>
        <h1 class="text-3xl font-bold tracking-tight text-slate-950">Administração da plataforma</h1>
        <ul class="mt-6 divide-y divide-stone-200 rounded-xl border border-stone-200 bg-white">
            <li v-for="item in portals.data" :key="item.id" class="flex flex-wrap items-center justify-between gap-4 p-5">
                <div>
                    <h2 class="font-bold">{{ item.name }}</h2>
                    <p class="break-all text-sm text-slate-700">{{ item.domains.join(', ') || 'Sem domínio cadastrado' }}</p>
                    <p class="mt-1 text-sm">{{ item.active ? 'Ativo' : 'Suspenso' }}</p>
                </div>
                <button v-if="item.canChange" :disabled="form.processing" class="rounded-lg border border-slate-400 px-3 py-2 text-sm font-semibold text-slate-900 disabled:opacity-60" @click="toggle(item)">
                    {{ item.active ? 'Suspender' : 'Reativar' }}
                </button>
            </li>
        </ul>
        <nav v-if="portals.prev_page_url || portals.next_page_url" aria-label="Páginas de portais" class="mt-5 flex gap-4 text-sm font-semibold text-teal-800">
            <Link v-if="portals.prev_page_url" :href="portals.prev_page_url">Anterior</Link>
            <Link v-if="portals.next_page_url" :href="portals.next_page_url">Próxima</Link>
        </nav>
        <p v-if="form.errors.active" role="alert" class="mt-4 text-red-800">{{ form.errors.active }}</p>
    </AdminShell>
</template>
