<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import MediaMetadata from './MediaMetadata.vue';

type Asset = {
    id: number; name: string; alt: string; credit: string; license: string; folder: string | null;
    tags: string[]; editable: boolean; width: number; height: number;
    crop: { x: number; y: number; width: number; height: number } | null; avif: boolean; stamp: number;
};
const props = defineProps<{ asset: Asset }>();
const path = computed(() => '/admin/midia/' + props.asset.id);
const assetUrl = (variant: string, format = 'webp') => path.value + '/arquivo/' + variant + '/' + format + '?v=' + props.asset.stamp;
const meta = useForm({
    alt: props.asset.alt, credit: props.asset.credit, license: props.asset.license,
    folder: props.asset.folder ?? '', tags: props.asset.tags,
});
const crop = useForm({ x: 0, y: 0, width: 100, height: 100, ...props.asset.crop });
const outline = computed(() => ({
    left: `${crop.x}%`, top: `${crop.y}%`, width: `${crop.width}%`, height: `${crop.height}%`,
}));
const cropLabels = { x: 'Esquerda', y: 'Topo', width: 'Largura', height: 'Altura' } as const;

function save() {
    meta.transform(data => ({ ...data, tags: data.tags.map(tag => tag.trim()).filter(Boolean) }))
        .patch(path.value, { preserveScroll: true });
}
</script>

<template>
    <article class="min-w-0 space-y-3 rounded-xl border border-stone-200 bg-white p-4">
        <picture>
            <source v-if="asset.avif" :srcset="assetUrl('s', 'avif')" type="image/avif">
            <img :src="assetUrl('s')" :alt="asset.alt" class="max-h-44 w-full rounded-lg bg-stone-100 object-contain" loading="lazy">
        </picture>
        <h2 class="break-all font-semibold">{{ asset.name }}</h2>
        <p class="break-words text-sm text-slate-700">{{ asset.width }} × {{ asset.height }} px · {{ asset.credit }} · {{ asset.license }}</p>
        <p v-if="asset.folder || asset.tags.length" class="break-words text-sm text-slate-700">{{ [asset.folder, ...asset.tags].filter(Boolean).join(' · ') }}</p>
        <a :href="assetUrl('l')" target="_blank" rel="noopener noreferrer" class="inline-block text-sm font-semibold text-teal-900 underline">Abrir imagem</a>
        <details v-if="asset.editable" class="border-t border-stone-200 pt-3">
            <summary class="cursor-pointer text-sm font-semibold">Editar metadados</summary>
            <form class="mt-3 space-y-3" @submit.prevent="save">
                <MediaMetadata v-model:alt="meta.alt" v-model:credit="meta.credit" v-model:license="meta.license" v-model:folder="meta.folder" v-model:tags="meta.tags" />
                <ul v-if="meta.hasErrors" role="alert" class="text-sm text-red-800"><li v-for="(error, key) in meta.errors" :key="key">{{ error }}</li></ul>
                <button :disabled="meta.processing" class="rounded-lg bg-teal-800 px-4 py-2 font-semibold text-white disabled:opacity-60">Salvar metadados</button>
            </form>
        </details>
        <details v-if="asset.editable" class="border-t border-stone-200 pt-3">
            <summary class="cursor-pointer text-sm font-semibold">Recortar imagem</summary>
            <div class="relative mt-3 w-full overflow-hidden rounded-lg">
                <img :src="assetUrl('recorte')" :alt="asset.alt" class="block h-auto w-full" loading="lazy">
                <div :style="outline" class="pointer-events-none absolute border-2 border-white ring-2 ring-teal-800" aria-hidden="true"></div>
            </div>
            <form class="mt-3 grid grid-cols-2 gap-3" @submit.prevent="crop.patch(path + '/recorte', { preserveScroll: true })">
                <label v-for="(label,key) in cropLabels" :key="key" class="grid gap-1 text-sm font-semibold">
                    {{ label }} (%)
                    <input v-model.number="crop[key]" type="number" :min="key === 'x' || key === 'y' ? 0 : 1" :max="key === 'x' || key === 'y' ? 99 : 100" step="0.1" required class="min-w-0 rounded-lg border border-slate-400 p-2 font-normal">
                </label>
                <ul v-if="crop.hasErrors" role="alert" class="col-span-2 text-sm text-red-800"><li v-for="(error, key) in crop.errors" :key="key">{{ error }}</li></ul>
                <button :disabled="crop.processing" class="col-span-2 justify-self-start rounded-lg bg-teal-800 px-4 py-2 font-semibold text-white disabled:opacity-60">Aplicar recorte</button>
            </form>
        </details>
    </article>
</template>
