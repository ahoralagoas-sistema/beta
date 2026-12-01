<script setup lang="ts">
import { Node, type JSONContent } from '@tiptap/core';
import { TableKit } from '@tiptap/extension-table';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import { ref, watch } from 'vue';

const props = defineProps<{ content: JSONContent; disabled: boolean }>();
const emit = defineEmits<{ change: [content: JSONContent] }>();
const blockTypes = {
    media: 'Imagem da biblioteca',
    image: 'Imagem por URL',
    pdf: 'Documento PDF',
    video: 'Vídeo do YouTube',
    sponsor: 'Publicidade',
    box: 'Box de texto',
} as const;
type BlockKind = keyof typeof blockTypes;
const kind = ref<BlockKind>('media');
const mediaSearch = ref('');
const mediaOptions = ref<{ id: number; name: string; alt: string }[]>([]);
const mediaId = ref<number | null>(null);
const searching = ref(false);
const searched = ref(false);
const source = ref('');
const caption = ref('');
const link = ref('');
const error = ref('');
const HTTPS = /^https:\/\/[^\s]+$/;

const PublisherBlock = Node.create({
    name: 'publisherBlock',
    group: 'block',
    atom: true,
    selectable: true,
    addAttributes: () => ({
        kind: { default: 'box' },
        url: { default: null },
        id: { default: null },
        caption: { default: '' },
    }),
    renderHTML({ node }) {
        const label = blockTypes[node.attrs.kind as BlockKind] ?? 'Bloco';
        return ['aside', { class: 'article-editor-block' }, label + (node.attrs.caption ? ' · ' + node.attrs.caption : '')];
    },
});

const editor = useEditor({
    content: props.content,
    extensions: [
        StarterKit.configure({
            code: false,
            codeBlock: false,
            heading: { levels: [2, 3] },
            link: { openOnClick: false, autolink: false, linkOnPaste: false, defaultProtocol: 'https' },
        }),
        TableKit,
        PublisherBlock,
    ],
    editorProps: { attributes: {
        class: 'article-editor-content',
        role: 'textbox',
        'aria-label': 'Conteúdo da matéria',
        'aria-multiline': 'true',
    } },
    onUpdate: ({ editor: instance }) => emit('change', instance.getJSON()),
});

watch(() => props.disabled, value => editor.value?.setEditable(!value));

function attachLink() {
    if (!HTTPS.test(link.value)) {
        error.value = 'Informe um link que comece com https://.';
        return;
    }
    if (!editor.value || editor.value.state.selection.empty) {
        error.value = 'Selecione o texto que receberá o link.';
        return;
    }
    editor.value.chain().focus().setLink({ href: link.value }).run();
    error.value = '';
    link.value = '';
}

async function searchMedia() {
    searching.value = true;
    error.value = '';
    try {
        const response = await fetch('/admin/midia-opcoes?' + new URLSearchParams({ q: mediaSearch.value }), { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error();
        mediaOptions.value = await response.json();
        mediaId.value = null;
        searched.value = true;
    } catch {
        error.value = 'Não foi possível pesquisar a biblioteca.';
    } finally {
        searching.value = false;
    }
}

function insertBlock() {
    if (kind.value === 'media') {
        if (mediaId.value === null) {
            error.value = 'Selecione uma imagem da biblioteca.';
            return;
        }
        editor.value?.chain().focus().insertContent({
            type: 'publisherBlock', attrs: { kind: 'media', id: mediaId.value, caption: caption.value.trim() },
        }).run();
        caption.value = '';
        mediaId.value = null;
        error.value = '';
        return;
    }

    const text = caption.value.trim();
    const url = source.value.trim();
    const validSource = kind.value === 'box' || (kind.value === 'video' ? /^[a-zA-Z0-9_-]{11}$/.test(url) : HTTPS.test(url));
    if (!text || !validSource) {
        error.value = 'Informe o texto do bloco e, quando aplicável, um endereço HTTPS ou um ID de vídeo válido.';
        return;
    }
    editor.value?.chain().focus().insertContent({
        type: 'publisherBlock', attrs: { kind: kind.value, caption: text, url: kind.value === 'box' ? null : url },
    }).run();
    error.value = '';
    caption.value = '';
    source.value = '';
}
</script>

<template>
    <fieldset class="min-w-0 space-y-3 border-t border-stone-200 pt-4" :disabled="disabled">
        <legend class="pr-2 font-semibold">Conteúdo da matéria</legend>
        <template v-if="editor">
            <div class="flex flex-wrap gap-2" role="group" aria-label="Formatação">
                <button type="button" class="article-editor-action" :aria-pressed="editor.isActive('bold')" @mousedown.prevent @click="editor.chain().focus().toggleBold().run()">Negrito</button>
                <button type="button" class="article-editor-action" :aria-pressed="editor.isActive('italic')" @mousedown.prevent @click="editor.chain().focus().toggleItalic().run()">Itálico</button>
                <button type="button" class="article-editor-action" :aria-pressed="editor.isActive('heading', {level:2})" @mousedown.prevent @click="editor.chain().focus().toggleHeading({level:2}).run()">Intertítulo</button>
                <button type="button" class="article-editor-action" :aria-pressed="editor.isActive('bulletList')" @mousedown.prevent @click="editor.chain().focus().toggleBulletList().run()">Lista</button>
                <button type="button" class="article-editor-action" :aria-pressed="editor.isActive('orderedList')" @mousedown.prevent @click="editor.chain().focus().toggleOrderedList().run()">Lista numerada</button>
                <button type="button" class="article-editor-action" :aria-pressed="editor.isActive('blockquote')" @mousedown.prevent @click="editor.chain().focus().toggleBlockquote().run()">Citação</button>
                <button type="button" class="article-editor-action" @mousedown.prevent @click="editor.chain().focus().insertTable({rows: 3, cols: 3, withHeaderRow: true}).run()">Inserir tabela</button>
                <template v-if="editor.isActive('table')">
                    <button type="button" class="article-editor-action" @mousedown.prevent @click="editor.chain().focus().addRowAfter().run()">Adicionar linha</button>
                    <button type="button" class="article-editor-action" @mousedown.prevent @click="editor.chain().focus().deleteTable().run()">Excluir tabela</button>
                </template>
            </div>
            <EditorContent :editor="editor" class="min-w-0 rounded-lg border border-slate-400" />
            <details class="rounded-lg border border-stone-200 p-3">
                <summary class="cursor-pointer text-sm font-semibold">Adicionar link</summary>
                <div class="mt-3 flex flex-wrap items-end gap-2">
                    <label class="grid min-w-0 gap-1 text-sm font-semibold">
                        Endereço HTTPS
                        <input v-model="link" inputmode="url" class="rounded-lg border border-slate-400 p-2 font-normal">
                    </label>
                    <button type="button" class="article-editor-action" @click="attachLink">Vincular seleção</button>
                    <button v-if="editor.isActive('link')" type="button" class="article-editor-action" @click="editor.chain().focus().unsetLink().run()">Remover link</button>
                </div>
            </details>
            <details class="rounded-lg border border-stone-200 p-3">
                <summary class="cursor-pointer text-sm font-semibold">Adicionar mídia ou box</summary>
                <div class="mt-3 grid gap-2 text-sm">
                    <label class="grid gap-1 font-semibold">
                        Tipo
                        <select v-model="kind" class="rounded-lg border border-slate-400 p-2 font-normal">
                            <option v-for="(label, key) in blockTypes" :key="key" :value="key">{{ label }}</option>
                        </select>
                    </label>
                    <template v-if="kind === 'media'">
                        <div class="flex flex-wrap items-end gap-2">
                            <label class="grid min-w-0 gap-1 font-semibold">Pesquisar na biblioteca <input v-model="mediaSearch" maxlength="120" class="rounded-lg border border-slate-400 p-2 font-normal"></label>
                            <button type="button" :disabled="searching" class="article-editor-action" @click="searchMedia">Pesquisar</button>
                        </div>
                        <p v-if="searched && !mediaOptions.length">Nenhuma imagem encontrada.</p>
                        <div v-if="mediaOptions.length" class="grid gap-1">
                            <label for="select-library-image" class="font-semibold">Imagem</label>
                            <select id="select-library-image" v-model="mediaId" class="min-w-0 rounded-lg border border-slate-400 p-2">
                                <option :value="null">Escolher imagem</option>
                                <option v-for="item in mediaOptions" :key="item.id" :value="item.id">{{ item.name }} · {{ item.alt }}</option>
                            </select>
                        </div>
                    </template>
                    <label v-else-if="kind !== 'box'" class="grid gap-1 font-semibold">
                        {{ kind === 'video' ? 'ID do vídeo (11 caracteres)' : 'Endereço HTTPS autorizado' }}
                        <input v-model="source" class="rounded-lg border border-slate-400 p-2 font-normal">
                    </label>
                    <label class="grid gap-1 font-semibold">
                        {{ kind === 'box' ? 'Texto do box' : kind === 'media' ? 'Legenda (opcional)' : 'Texto que descreve o bloco' }}
                        <textarea v-model="caption" rows="2" maxlength="500" class="rounded-lg border border-slate-400 p-2 font-normal" />
                    </label>
                    <button type="button" class="article-editor-action justify-self-start" @click="insertBlock">Inserir bloco</button>
                </div>
            </details>
            <p v-if="error" role="alert" class="text-sm text-red-800">{{ error }}</p>
        </template>
    </fieldset>
</template>
