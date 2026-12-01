<script setup lang="ts">
import { computed } from 'vue';

const alt = defineModel<string>('alt', { required: true });
const credit = defineModel<string>('credit', { required: true });
const license = defineModel<string>('license', { required: true });
const folder = defineModel<string>('folder', { required: true });
const tags = defineModel<string[]>('tags', { required: true });
const tagText = computed({
    get: () => tags.value.join(', '),
    set: (value: string) => { tags.value = value.split(','); },
});
</script>

<template>
    <div class="grid gap-3 sm:grid-cols-2">
        <label class="grid gap-1 text-sm font-semibold sm:col-span-2">
            Texto alternativo
            <input v-model="alt" required maxlength="300" class="rounded-lg border border-slate-400 p-2 font-normal">
        </label>
        <label class="grid gap-1 text-sm font-semibold">
            Crédito
            <input v-model="credit" required maxlength="180" class="rounded-lg border border-slate-400 p-2 font-normal">
        </label>
        <label class="grid gap-1 text-sm font-semibold">
            Licença de uso
            <input v-model="license" required maxlength="180" class="rounded-lg border border-slate-400 p-2 font-normal">
        </label>
        <label class="grid gap-1 text-sm font-semibold">
            Pasta
            <input v-model="folder" maxlength="120" class="rounded-lg border border-slate-400 p-2 font-normal">
        </label>
        <label class="grid gap-1 text-sm font-semibold">
            Tags (separadas por vírgula)
            <input v-model.lazy="tagText" maxlength="1200" class="rounded-lg border border-slate-400 p-2 font-normal">
        </label>
    </div>
</template>
