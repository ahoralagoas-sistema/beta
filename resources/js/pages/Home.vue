<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{ name: string; tagline?: string | null; portalAvailable?: boolean }>();
</script>

<template>
    <main class="mx-auto flex min-h-screen max-w-3xl items-center px-6 py-16 sm:px-12">
        <div class="border-l-4 border-teal-700 pl-6 sm:pl-10">
            <h1 class="text-5xl font-bold tracking-tight text-slate-950 sm:text-7xl">{{ name }}</h1>
            <p class="mt-5 max-w-md text-lg leading-relaxed text-slate-700">
                {{ tagline || 'O portal editorial ainda não está disponível.' }}
            </p>
            <Link v-if="portalAvailable" href="/admin/login" class="mt-6 inline-block font-semibold text-teal-800 underline">Acesso à administração</Link>
        </div>
    </main>
</template>
