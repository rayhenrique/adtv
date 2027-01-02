@props([
    'name',
    'label' => 'Conteúdo',
    'value' => '',
    'required' => false,
    'placeholder' => 'Escreva o conteúdo aqui... Você pode usar os botões acima ou colar do Word, Google Docs e ChatGPT.',
    'id' => null,
    'rows' => 12,
    'minHeight' => 'min-h-[260px]',
    'helper' => 'Não é preciso saber código: digite normalmente, use os botões acima ou cole textos do Word, Google Docs e ChatGPT.',
])

@pushOnce('scripts')
    @vite(['resources/js/admin-editor.js'])
@endPushOnce

@php
    $inputId = $id ?: $name;
    $instanceId = 'rich-editor-'.\Illuminate\Support\Str::slug($name, '-').'-'.substr(md5(uniqid($name, true)), 0, 8);
    $initialContent = (string) old($name, $value ?? '');
@endphp

<div
    data-rich-editor
    data-rich-editor-managed="alpine"
    data-rich-editor-field="{{ $name }}"
    data-rich-editor-placeholder="{{ $placeholder }}"
    data-rich-editor-aria-label="{{ $label }}"
    data-rich-editor-min-height="{{ $minHeight }}"
    data-rich-editor-required="{{ $required ? 'true' : 'false' }}"
    x-data="{
        content: @js($initialContent),
        htmlMode: false,
        editorReady: false,
        markdownModalOpen: false,
        markdownInput: '',
        linkBarOpen: false,
        linkUrlInput: '',
        linkError: '',
        active: {
            bold: false,
            italic: false,
            h2: false,
            h3: false,
            blockquote: false,
            bulletList: false,
            orderedList: false,
            link: false,
        },
        canUndo: false,
        canRedo: false,
        init() {
            const boot = () => {
                const api = window.AdminRichEditor || window.PostRichEditor;
                if (this._editor || !api || !this.$refs.visualEditor) return;

                if (this.$refs.markdownDialog && typeof api.enableDialogLightDismiss === 'function') {
                    api.enableDialogLightDismiss(this.$refs.markdownDialog);
                }

                this._editor = api.mount(this.$refs.visualEditor, {
                    initialContent: this.content,
                    placeholder: @js($placeholder),
                    ariaLabel: @js($label),
                    minHeight: @js($minHeight),
                    required: @js((bool) $required),
                    onUpdate: (html) => {
                        this.content = html;
                    },
                    onStateChange: (editor) => {
                        this.active = {
                            bold: editor.isActive('bold'),
                            italic: editor.isActive('italic'),
                            h2: editor.isActive('heading', { level: 2 }),
                            h3: editor.isActive('heading', { level: 3 }),
                            blockquote: editor.isActive('blockquote'),
                            bulletList: editor.isActive('bulletList'),
                            orderedList: editor.isActive('orderedList'),
                            link: editor.isActive('link'),
                        };
                        this.canUndo = editor.can().undo();
                        this.canRedo = editor.can().redo();
                    },
                });
                this.editorReady = true;
            };

            if (window.AdminRichEditor || window.PostRichEditor) {
                boot();
            } else {
                window.addEventListener('admin-rich-editor:ready', boot, { once: true });
            }
        },
        focusEditor() {
            this._editor?.chain().focus().run();
        },
        run(command) {
            if (!this._editor) return;
            const chain = this._editor.chain().focus();
            if (command === 'bold') chain.toggleBold().run();
            if (command === 'italic') chain.toggleItalic().run();
            if (command === 'h2') chain.toggleHeading({ level: 2 }).run();
            if (command === 'h3') chain.toggleHeading({ level: 3 }).run();
            if (command === 'blockquote') chain.toggleBlockquote().run();
            if (command === 'bulletList') chain.toggleBulletList().run();
            if (command === 'orderedList') chain.toggleOrderedList().run();
            if (command === 'undo') chain.undo().run();
            if (command === 'redo') chain.redo().run();
        },
        openLinkBar() {
            if (!this._editor) return;
            this.linkError = '';
            this.linkUrlInput = this._editor.getAttributes('link')?.href || '';
            this.linkBarOpen = !this.linkBarOpen;
            if (this.linkBarOpen) {
                this.$nextTick(() => this.$refs.linkInput?.focus());
            }
        },
        applyLink() {
            const api = window.AdminRichEditor || window.PostRichEditor;
            if (!this._editor || !api) return;
            const raw = this.linkUrlInput.trim();
            if (raw === '') {
                this.removeLink();
                return;
            }
            if (!api.isSafeLinkUrl(raw)) {
                this.linkError = 'Informe um endereço válido (começando com https://, http://, mailto: ou /).';
                return;
            }
            const normalized = api.normalizeLinkUrl(raw);
            this._editor.chain().focus().extendMarkRange('link').setLink({ href: normalized }).run();
            this.linkError = '';
            this.linkBarOpen = false;
        },
        removeLink() {
            if (!this._editor) return;
            this._editor.chain().focus().extendMarkRange('link').unsetLink().run();
            this.linkUrlInput = '';
            this.linkError = '';
            this.linkBarOpen = false;
        },
        openMarkdownModal() {
            this.markdownInput = '';
            this.markdownModalOpen = true;
            const dialog = this.$refs.markdownDialog;
            if (dialog && typeof dialog.showModal === 'function' && !dialog.open) {
                dialog.showModal();
            }
            this.$nextTick(() => this.$refs.markdownTextarea?.focus());
        },
        closeMarkdownModal() {
            this.markdownModalOpen = false;
            const dialog = this.$refs.markdownDialog;
            if (dialog && dialog.open) {
                dialog.close();
            }
        },
        importMarkdown(replaceAll = false) {
            const raw = this.markdownInput.trim();
            if (raw === '') {
                this.closeMarkdownModal();
                return;
            }
            const api = window.AdminRichEditor || window.PostRichEditor;
            const html = api ? api.markdownToCleanHtml(raw) : raw;

            if (this._editor) {
                if (replaceAll) {
                    this._editor.commands.setContent(html, { emitUpdate: true });
                } else {
                    this._editor.chain().focus().insertContent(html).run();
                }
                this.content = this._editor.isEmpty ? '' : this._editor.getHTML();
            } else {
                this.content = replaceAll ? html : (this.content ? `${this.content}\n${html}` : html);
            }

            this.markdownInput = '';
            this.closeMarkdownModal();
        },
        toggleHtmlMode() {
            this.htmlMode = !this.htmlMode;
            this.linkBarOpen = false;
            const api = window.AdminRichEditor || window.PostRichEditor;
            if (!this.htmlMode && this._editor) {
                const cleaned = api ? api.cleanHtml(this.content) : this.content;
                this._editor.commands.setContent(cleaned, { emitUpdate: false });
                this.content = this._editor.isEmpty ? '' : this._editor.getHTML();
            }
        }
    }"
    {{ $attributes->merge(['class' => 'space-y-2']) }}
>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <label
            for="{{ $inputId }}"
            @click="if (!htmlMode) { $event.preventDefault(); focusEditor(); }"
            class="block text-xs font-semibold text-ink-600"
        >
            {{ $label }}
            @if ($required)
                <span class="text-rose-600">*</span>
            @endif
        </label>
        <button
            type="button"
            @click="openMarkdownModal()"
            class="inline-flex h-7 items-center gap-1.5 rounded-md border border-slate-200 bg-surface-subtle px-2.5 text-xs font-semibold text-brand-900 hover:border-brand-600/40 hover:bg-brand-50 transition-colors cursor-pointer"
        >
            <x-ui.icon name="file-text" class="h-3.5 w-3.5" />
            <span>Colar Markdown / Texto</span>
        </button>
    </div>

    {{-- Container do Editor Visual --}}
    <div x-show="!htmlMode" class="tiptap-editor overflow-hidden rounded-md border border-slate-300 bg-white focus-within:border-brand-600 focus-within:ring-2 focus-within:ring-brand-600/15">
        {{-- Barra de Ferramentas --}}
        <div role="toolbar" aria-label="Formatação do texto" class="flex flex-wrap items-center gap-1 border-b border-slate-200 bg-surface-subtle px-2.5 py-2">
            <button
                type="button"
                @click="run('bold')"
                :aria-pressed="active.bold.toString()"
                :class="active.bold ? 'bg-brand-900 text-white border-brand-900' : 'bg-white text-ink-900 border-slate-200 hover:bg-slate-100'"
                title="Negrito (Ctrl+B)"
                class="inline-flex h-8 min-w-8 items-center justify-center rounded border px-2 text-xs font-bold transition-colors cursor-pointer"
            >N</button>

            <button
                type="button"
                @click="run('italic')"
                :aria-pressed="active.italic.toString()"
                :class="active.italic ? 'bg-brand-900 text-white border-brand-900' : 'bg-white text-ink-900 border-slate-200 hover:bg-slate-100'"
                title="Itálico (Ctrl+I)"
                class="inline-flex h-8 min-w-8 items-center justify-center rounded border px-2 text-xs italic font-serif transition-colors cursor-pointer"
            >I</button>

            <span class="mx-1 h-5 w-px bg-slate-200" aria-hidden="true"></span>

            <button
                type="button"
                @click="run('h2')"
                :aria-pressed="active.h2.toString()"
                :class="active.h2 ? 'bg-brand-900 text-white border-brand-900' : 'bg-white text-ink-900 border-slate-200 hover:bg-slate-100'"
                title="Subtítulo principal (H2)"
                class="inline-flex h-8 items-center justify-center rounded border px-2 text-xs font-bold transition-colors cursor-pointer"
            >H2</button>

            <button
                type="button"
                @click="run('h3')"
                :aria-pressed="active.h3.toString()"
                :class="active.h3 ? 'bg-brand-900 text-white border-brand-900' : 'bg-white text-ink-900 border-slate-200 hover:bg-slate-100'"
                title="Subtítulo menor (H3)"
                class="inline-flex h-8 items-center justify-center rounded border px-2 text-xs font-semibold transition-colors cursor-pointer"
            >H3</button>

            <button
                type="button"
                @click="run('blockquote')"
                :aria-pressed="active.blockquote.toString()"
                :class="active.blockquote ? 'bg-brand-900 text-white border-brand-900' : 'bg-white text-ink-900 border-slate-200 hover:bg-slate-100'"
                title="Citação em bloco"
                class="inline-flex h-8 items-center justify-center gap-1 rounded border px-2 text-xs font-medium transition-colors cursor-pointer"
            >
                <span>&ldquo;Citação&rdquo;</span>
            </button>

            <span class="mx-1 h-5 w-px bg-slate-200" aria-hidden="true"></span>

            <button
                type="button"
                @click="run('bulletList')"
                :aria-pressed="active.bulletList.toString()"
                :class="active.bulletList ? 'bg-brand-900 text-white border-brand-900' : 'bg-white text-ink-900 border-slate-200 hover:bg-slate-100'"
                title="Lista com marcadores"
                class="inline-flex h-8 items-center justify-center rounded border px-2 text-xs font-medium transition-colors cursor-pointer"
            >&bull; Lista</button>

            <button
                type="button"
                @click="run('orderedList')"
                :aria-pressed="active.orderedList.toString()"
                :class="active.orderedList ? 'bg-brand-900 text-white border-brand-900' : 'bg-white text-ink-900 border-slate-200 hover:bg-slate-100'"
                title="Lista numerada"
                class="inline-flex h-8 items-center justify-center rounded border px-2 text-xs font-medium transition-colors cursor-pointer"
            >1. Lista</button>

            <span class="mx-1 h-5 w-px bg-slate-200" aria-hidden="true"></span>

            <button
                type="button"
                @click="openLinkBar()"
                :aria-pressed="(active.link || linkBarOpen).toString()"
                :class="(active.link || linkBarOpen) ? 'bg-brand-900 text-white border-brand-900' : 'bg-white text-ink-900 border-slate-200 hover:bg-slate-100'"
                title="Inserir ou editar link"
                class="inline-flex h-8 items-center justify-center gap-1 rounded border px-2 text-xs font-medium transition-colors cursor-pointer"
            >
                <x-ui.icon name="external-link" class="h-3.5 w-3.5" />
                <span>Link</span>
            </button>

            <div class="ml-auto flex items-center gap-1">
                <button
                    type="button"
                    @click="run('undo')"
                    :disabled="!canUndo"
                    title="Desfazer (Ctrl+Z)"
                    class="inline-flex h-8 items-center justify-center rounded border border-slate-200 bg-white px-2 text-xs font-medium text-ink-600 hover:bg-slate-100 hover:text-ink-900 disabled:opacity-40 disabled:cursor-not-allowed transition-colors cursor-pointer"
                >Desfazer</button>

                <button
                    type="button"
                    @click="run('redo')"
                    :disabled="!canRedo"
                    title="Refazer (Ctrl+Y)"
                    class="inline-flex h-8 items-center justify-center rounded border border-slate-200 bg-white px-2 text-xs font-medium text-ink-600 hover:bg-slate-100 hover:text-ink-900 disabled:opacity-40 disabled:cursor-not-allowed transition-colors cursor-pointer"
                >Refazer</button>
            </div>
        </div>

        {{-- Barra inline para inserir/editar Link --}}
        <div
            x-cloak
            x-show="linkBarOpen"
            x-transition.opacity.duration.150ms
            class="border-b border-slate-200 bg-brand-50/50 px-3 py-2.5 space-y-1.5"
        >
            <div class="flex flex-wrap items-center gap-2">
                <input
                    x-ref="linkInput"
                    type="url"
                    x-model="linkUrlInput"
                    @keydown.enter.prevent="applyLink()"
                    @keydown.escape.prevent="linkBarOpen = false"
                    placeholder="https://exemplo.com.br"
                    aria-label="Endereço do link"
                    class="h-8 flex-1 min-w-[200px] rounded-md border border-slate-300 bg-white px-2.5 text-xs text-ink-900 placeholder:text-ink-400 focus:border-brand-600 focus:outline-none"
                >
                <button
                    type="button"
                    @click="applyLink()"
                    class="inline-flex h-8 items-center rounded-md bg-brand-900 px-3 text-xs font-semibold text-white hover:bg-brand-800 cursor-pointer"
                >Aplicar link</button>
                <button
                    type="button"
                    x-show="active.link"
                    @click="removeLink()"
                    class="inline-flex h-8 items-center rounded-md border border-rose-200 bg-white px-2.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer"
                >Remover</button>
                <button
                    type="button"
                    @click="linkBarOpen = false"
                    class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-ink-600 hover:bg-slate-50 cursor-pointer"
                >Fechar</button>
            </div>
            <p x-cloak x-show="linkError !== ''" class="text-xs font-medium text-rose-600" x-text="linkError"></p>
        </div>

        {{-- Área Editável Tiptap --}}
        <div x-ref="visualEditor" data-rich-editor-surface class="bg-white"></div>
    </div>

    {{-- Campo sincronizado / Modo HTML Bruto (avançado, oculto por padrão) --}}
    <div x-cloak x-show="htmlMode" class="space-y-1.5">
        <div class="rounded-md border border-amber-200 bg-[#FFFBEB] px-3 py-2 text-xs text-[#B45309]">
            <strong>Modo HTML avançado:</strong> use apenas se quiser editar o código diretamente. Ao voltar para o editor visual, o conteúdo é sincronizado automaticamente.
        </div>
        <textarea
            x-ref="editor"
            x-model="content"
            data-rich-editor-input
            id="{{ $inputId }}"
            name="{{ $name }}"
            rows="{{ $rows }}"
            class="block w-full rounded-md border border-slate-300 bg-white px-3 py-2.5 font-mono text-xs sm:text-sm text-ink-900 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/15"
        >{{ $initialContent }}</textarea>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
        <p class="text-xs text-ink-400">
            {{ $helper }}
        </p>
        <button
            type="button"
            @click="toggleHtmlMode()"
            class="text-xs font-semibold text-ink-600 hover:text-brand-900 underline underline-offset-4 cursor-pointer"
            x-text="htmlMode ? 'Voltar ao editor visual' : 'Modo HTML (avançado)'"
        >Modo HTML (avançado)</button>
    </div>

    @error($name)
        <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
    @enderror

    {{-- Modal nativo <dialog>: Colar Markdown / Texto --}}
    <dialog
        x-ref="markdownDialog"
        closedby="any"
        aria-labelledby="{{ $instanceId }}-markdown-title"
        @close="markdownModalOpen = false"
        class="m-auto w-[calc(100%-2rem)] max-w-xl overflow-hidden rounded-lg border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-900/60"
    >
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <div>
                <h2 id="{{ $instanceId }}-markdown-title" class="font-display text-sm font-bold text-ink-900">Colar Markdown / Texto</h2>
                <p class="mt-0.5 text-xs text-ink-600">Cole textos com <code class="rounded bg-slate-100 px-1">#</code>, <code class="rounded bg-slate-100 px-1">**negrito**</code>, <code class="rounded bg-slate-100 px-1">*itálico*</code> ou <code class="rounded bg-slate-100 px-1">&gt; citação</code> para inserir já formatado.</p>
            </div>
            <button type="button" @click="closeMarkdownModal()" aria-label="Fechar janela" class="flex h-8 w-8 items-center justify-center rounded-md text-ink-400 hover:bg-slate-100 hover:text-ink-900 cursor-pointer">
                <x-ui.icon name="close" class="h-4 w-4" />
            </button>
        </div>

        <div class="p-5 space-y-3">
            <textarea
                x-ref="markdownTextarea"
                x-model="markdownInput"
                rows="8"
                autofocus
                placeholder="Exemplo:&#10;## Subtítulo da Mensagem&#10;&#10;Texto com **destaque em negrito** e *itálico*.&#10;&#10;> Citação bíblica ou frase de destaque."
                class="block w-full rounded-md border border-slate-300 bg-white px-3 py-2.5 text-sm text-ink-900 placeholder:text-ink-400 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/15"
            ></textarea>

            <div class="flex flex-wrap items-center justify-end gap-2 pt-1">
                <button
                    type="button"
                    @click="closeMarkdownModal()"
                    class="inline-flex h-9 items-center rounded-md border border-slate-300 bg-white px-3.5 text-xs font-semibold text-ink-600 hover:bg-surface-subtle cursor-pointer"
                >Cancelar</button>
                <button
                    type="button"
                    @click="importMarkdown(true)"
                    class="inline-flex h-9 items-center rounded-md border border-brand-900/25 bg-brand-50 px-3.5 text-xs font-semibold text-brand-900 hover:bg-brand-100/70 cursor-pointer"
                >Substituir conteúdo</button>
                <button
                    type="button"
                    @click="importMarkdown(false)"
                    class="inline-flex h-9 items-center rounded-md bg-brand-900 px-3.5 text-xs font-semibold text-white hover:bg-brand-800 cursor-pointer"
                >Inserir formatado</button>
            </div>
        </div>
    </dialog>
</div>
