<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{ previous: string | null; next: string | null }>();
</script>

<template>
    <nav v-if="previous || next" aria-label="Paginação" class="mt-5 flex gap-5 text-sm font-semibold text-teal-800">
        <Link v-if="previous" :href="previous" class="underline">Anterior</Link>
        <Link v-if="next" :href="next" class="underline">Próxima</Link>
    </nav>
</template>
