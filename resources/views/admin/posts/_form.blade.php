@pushOnce('scripts')
    @vite(['resources/js/admin-editor.js'])
@endPushOnce

@php
    $isEdit = isset($post);
    $user = auth()->user();
    $isReviewer = $user->canReviewPosts();
    $selectedType = old('type', $isEdit ? $post->type->value : 'news');
    $selectedStatus = old('status', $isEdit ? $post->status->value : 'draft');
    $selectedCongregation = old('congregation_id', $isEdit ? $post->congregation_id : ($defaultCongregationId ?? null));
    $initialCover = $isEdit && $post->cover_image_path ? asset('storage/'.$post->cover_image_path) : null;
    $initialContent = (string) old('content', $isEdit ? $post->content : '');
@endphp

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    {{-- Coluna Principal (8 cols) --}}
    <div class="lg:col-span-8 space-y-5">
        <div class="rounded-lg border border-slate-200 bg-white p-5 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="type" class="block text-xs font-semibold text-ink-600">Tipo Editorial <span class="text-rose-600">*</span></label>
                    <select id="type" name="type" required class="form-select-clean mt-1 block h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-ink-900">
                        @foreach ($allowedTypes as $typeOption)
                            <option value="{{ $typeOption->value }}" @selected($selectedType === $typeOption->value)>{{ $typeOption->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="category_id" class="block text-xs font-semibold text-ink-600">Categoria</label>
                    <select id="category_id" name="category_id" class="form-select-clean mt-1 block h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-ink-900">
                        <option value="">Sem categoria</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected((string) old('category_id', $isEdit ? $post->category_id : '') === (string) $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <x-ui.input label="Título" name="title" :value="$isEdit ? $post->title : null" required />

            @if ($isReviewer)
                <x-ui.input label="Slug (opcional — gerado automaticamente)" name="slug" :value="$isEdit ? $post->slug : null" />
            @endif

            <div>
                <label for="excerpt" class="block text-xs font-semibold text-ink-600">Resumo / Linha Fina</label>
                <textarea id="excerpt" name="excerpt" rows="2" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-ink-900 focus:border-brand-600 focus:outline-none">{{ old('excerpt', $isEdit ? $post->excerpt : '') }}</textarea>
            </div>

            {{-- Editor Visual Tiptap (com modal de Markdown e modo HTML avançado colapsado) --}}
            <div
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
                            if (this._editor || !window.PostRichEditor || !this.$refs.visualEditor) return;
                            this._editor = window.PostRichEditor.mount(this.$refs.visualEditor, {
                                initialContent: this.content,
                                placeholder: 'Escreva a publicação aqui... Você pode usar os botões acima ou colar do Word, Google Docs e ChatGPT.',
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

                        if (window.PostRichEditor) {
                            boot();
                        } else {
                            window.addEventListener('post-rich-editor:ready', boot, { once: true });
                        }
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
                        if (!this._editor) return;
                        const raw = this.linkUrlInput.trim();
                        if (raw === '') {
                            this.removeLink();
                            return;
                        }
                        if (!window.PostRichEditor.isSafeLinkUrl(raw)) {
                            this.linkError = 'Informe um endereço válido (começando com https://, http://, mailto: ou /).';
                            return;
                        }
                        const normalized = window.PostRichEditor.normalizeLinkUrl(raw);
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
                        this.$nextTick(() => this.$refs.markdownTextarea?.focus());
                    },
                    importMarkdown(replaceAll = false) {
                        const raw = this.markdownInput.trim();
                        if (raw === '') {
                            this.markdownModalOpen = false;
                            return;
                        }
                        const html = window.PostRichEditor
                            ? window.PostRichEditor.markdownToCleanHtml(raw)
                            : raw;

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
                        this.markdownModalOpen = false;
                    },
                    toggleHtmlMode() {
                        this.htmlMode = !this.htmlMode;
                        this.linkBarOpen = false;
                        if (!this.htmlMode && this._editor) {
                            const cleaned = window.PostRichEditor
                                ? window.PostRichEditor.cleanHtml(this.content)
                                : this.content;
                            this._editor.commands.setContent(cleaned, { emitUpdate: false });
                            this.content = this._editor.isEmpty ? '' : this._editor.getHTML();
                        }
                    }
                }"
                class="space-y-2"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="content" class="block text-xs font-semibold text-ink-600">
                        Conteúdo <span class="text-rose-600">*</span>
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
                    <div x-ref="visualEditor" class="bg-white"></div>
                </div>

                {{-- Campo sincronizado / Modo HTML Bruto (avançado, oculto por padrão) --}}
                <div x-cloak x-show="htmlMode" class="space-y-1.5">
                    <div class="rounded-md border border-amber-200 bg-[#FFFBEB] px-3 py-2 text-xs text-[#B45309]">
                        <strong>Modo HTML avançado:</strong> use apenas se quiser editar o código diretamente. Ao voltar para o editor visual, o conteúdo é sincronizado automaticamente.
                    </div>
                    <textarea
                        x-ref="editor"
                        x-model="content"
                        id="content"
                        name="content"
                        rows="12"
                        class="block w-full rounded-md border border-slate-300 bg-white px-3 py-2.5 font-mono text-xs sm:text-sm text-ink-900 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/15"
                    >{{ $initialContent }}</textarea>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                    <p class="text-xs text-ink-400">
                        Não é preciso saber código: digite normalmente, use os botões acima ou cole textos do Word, Google Docs e ChatGPT.
                    </p>
                    <button
                        type="button"
                        @click="toggleHtmlMode()"
                        class="text-xs font-semibold text-ink-600 hover:text-brand-900 underline underline-offset-4 cursor-pointer"
                        x-text="htmlMode ? 'Voltar ao editor visual' : 'Modo HTML (avançado)'"
                    >Modo HTML (avançado)</button>
                </div>

                @error('content')
                    <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror

                {{-- Modal: Colar Markdown / Texto --}}
                <template x-teleport="body">
                    <div
                        x-cloak
                        x-show="markdownModalOpen"
                        x-transition.opacity.duration.150ms
                        @keydown.escape.window="markdownModalOpen = false"
                        class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/60 p-4"
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="markdown-modal-title"
                    >
                        <div @click.outside="markdownModalOpen = false" class="w-full max-w-xl overflow-hidden rounded-lg border border-slate-200 bg-white shadow-2xl">
                            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                                <div>
                                    <h3 id="markdown-modal-title" class="font-display text-sm font-bold text-ink-900">Colar Markdown / Texto</h3>
                                    <p class="mt-0.5 text-xs text-ink-600">Cole textos com <code class="rounded bg-slate-100 px-1">#</code>, <code class="rounded bg-slate-100 px-1">**negrito**</code>, <code class="rounded bg-slate-100 px-1">*itálico*</code> ou <code class="rounded bg-slate-100 px-1">&gt; citação</code> para inserir já formatado.</p>
                                </div>
                                <button type="button" @click="markdownModalOpen = false" aria-label="Fechar janela" class="flex h-8 w-8 items-center justify-center rounded-md text-ink-400 hover:bg-slate-100 hover:text-ink-900 cursor-pointer">
                                    <x-ui.icon name="close" class="h-4 w-4" />
                                </button>
                            </div>

                            <div class="p-5 space-y-3">
                                <textarea
                                    x-ref="markdownTextarea"
                                    x-model="markdownInput"
                                    rows="8"
                                    placeholder="Exemplo:&#10;## Subtítulo da Mensagem&#10;&#10;Texto com **destaque em negrito** e *itálico*.&#10;&#10;> Citação bíblica ou frase de destaque."
                                    class="block w-full rounded-md border border-slate-300 bg-white px-3 py-2.5 text-sm text-ink-900 placeholder:text-ink-400 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/15"
                                ></textarea>

                                <div class="flex flex-wrap items-center justify-end gap-2 pt-1">
                                    <button
                                        type="button"
                                        @click="markdownModalOpen = false"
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
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Galeria de Fotos --}}
        @php
            $existingGalleryCount = $isEdit ? $post->images->count() : 0;
            $initialRemovedIds = array_values(array_map('strval', (array) old('remove_image_ids', [])));
        @endphp
        <div
            x-data="{
                maxPhotos: 10,
                existingCount: {{ $existingGalleryCount }},
                removedIds: @js($initialRemovedIds),
                selectedCount: 0,
                limitWarning: '',
                get keptExistingCount() {
                    return Math.max(0, this.existingCount - this.removedIds.length);
                },
                get availableSlots() {
                    return Math.max(0, this.maxPhotos - this.keptExistingCount);
                },
                get totalCount() {
                    return this.keptExistingCount + this.selectedCount;
                },
                syncSelectedFiles(input) {
                    if (!input || !input.files) return;
                    const files = Array.from(input.files);

                    if (files.length > this.availableSlots) {
                        const dt = new DataTransfer();
                        files.slice(0, this.availableSlots).forEach((file) => dt.items.add(file));
                        input.files = dt.files;
                        this.selectedCount = dt.files.length;

                        if (this.availableSlots === 0) {
                            this.limitWarning = 'Limite de 10 fotos atingido. Marque alguma foto existente para remover antes de adicionar novas.';
                        } else {
                            this.limitWarning = `Você selecionou ${files.length} fotos, mas só restam ${this.availableSlots} vaga(s). Apenas as primeiras ${this.availableSlots} foram mantidas.`;
                        }
                    } else {
                        this.selectedCount = files.length;
                        this.limitWarning = '';
                    }
                }
            }"
            x-init="$watch('removedIds', () => syncSelectedFiles($refs.galleryInput))"
            class="rounded-lg border border-slate-200 bg-white p-5 space-y-4"
        >
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h3 class="font-display text-sm font-bold text-ink-900">Galeria de Fotos</h3>
                    <p class="text-xs text-ink-400">Envie múltiplas fotos; o portal ajusta automaticamente o tamanho para abrir rápido no celular.</p>
                </div>
                <span
                    class="inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-semibold"
                    :class="totalCount >= maxPhotos ? 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]' : 'border-slate-200 bg-surface-subtle text-ink-600'"
                    x-text="`${totalCount} de ${maxPhotos} fotos`"
                >{{ $existingGalleryCount }} de 10 fotos</span>
            </div>

            <div class="space-y-2">
                <input
                    x-ref="galleryInput"
                    id="gallery_images"
                    name="gallery_images[]"
                    type="file"
                    multiple
                    accept="image/*"
                    :disabled="availableSlots === 0"
                    @change="syncSelectedFiles($event.target)"
                    class="block w-full text-xs text-ink-600 file:mr-3 file:h-8 file:rounded-md file:border file:border-slate-300 file:bg-slate-50 file:px-3 file:text-xs file:font-semibold file:text-ink-900 hover:file:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-60"
                >

                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-ink-600">
                    <span><strong class="text-ink-900">Máximo de 10 fotos por postagem</strong> (até 5 MB por imagem).</span>
                    @if ($isEdit)
                        <span class="font-medium text-brand-900" x-text="availableSlots > 0 ? `Restam ${availableSlots} vaga(s) disponível(is)` : 'Limite de 10 fotos atingido'"></span>
                    @else
                        <span x-cloak x-show="selectedCount > 0" class="font-medium text-brand-900" x-text="`${selectedCount} foto(s) selecionada(s)`"></span>
                    @endif
                </div>

                <div
                    x-cloak
                    x-show="limitWarning !== ''"
                    role="alert"
                    class="rounded-md border border-[#FDE68A] bg-[#FFFBEB] px-3 py-2 text-xs font-medium text-[#B45309]"
                    x-text="limitWarning"
                ></div>

                @error('gallery_images')
                    <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
                @error('gallery_images.*')
                    <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            @if ($isEdit && $post->images->isNotEmpty())
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2">
                    @foreach ($post->images as $img)
                        <label
                            class="block rounded-md border p-1.5 text-xs cursor-pointer transition-colors"
                            :class="removedIds.includes('{{ $img->id }}') ? 'border-rose-300 bg-rose-50/40 opacity-70' : 'border-slate-200 hover:border-rose-300'"
                        >
                            <img src="{{ asset('storage/'.$img->image_path) }}" alt="" class="aspect-square w-full rounded object-cover">
                            <span class="mt-1.5 flex items-center gap-1.5 text-[#B91C1C] font-medium">
                                <input type="checkbox" name="remove_image_ids[]" value="{{ $img->id }}" x-model="removedIds" class="rounded border-slate-300">
                                Remover
                            </span>
                        </label>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Painel Lateral (4 cols): Publicação, Capa com Preview Alpine.js e Vínculos --}}
    <div class="lg:col-span-4 space-y-5">
        <div class="rounded-lg border border-slate-200 bg-white p-5 space-y-4">
            <h3 class="font-display text-sm font-bold text-ink-900">Publicação &amp; Vínculos</h3>

            <div>
                <label for="congregation_id" class="block text-xs font-semibold text-ink-600">Congregação</label>
                <select id="congregation_id" name="congregation_id" class="form-select-clean mt-1 block h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-ink-900">
                    <option value="">Geral / Templo Sede</option>
                    @foreach ($congregations as $cong)
                        <option value="{{ $cong->id }}" @selected((string) $selectedCongregation === (string) $cong->id)>{{ $cong->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="author_id" class="block text-xs font-semibold text-ink-600">Colunista / Autor (Artigos)</label>
                <select id="author_id" name="author_id" class="form-select-clean mt-1 block h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-ink-900">
                    <option value="">Nenhum</option>
                    @foreach ($authors as $author)
                        <option value="{{ $author->id }}" @selected((string) old('author_id', $isEdit ? $post->author_id : '') === (string) $author->id)>{{ $author->name }}</option>
                    @endforeach
                </select>
            </div>

            @if ($isReviewer)
                <div>
                    <label for="status" class="block text-xs font-semibold text-ink-600">Status</label>
                    <select id="status" name="status" class="form-select-clean mt-1 block h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-ink-900">
                        @foreach (\App\Enums\PostStatus::cases() as $st)
                            <option value="{{ $st->value }}" @selected($selectedStatus === $st->value)>{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <x-ui.input
                    label="Data de Publicação"
                    name="published_at"
                    type="datetime-local"
                    :value="$isEdit && $post->published_at ? $post->published_at->format('Y-m-d\TH:i') : null"
                />

                <div class="space-y-2 pt-1 border-t border-slate-100">
                    <label class="flex items-center gap-2 text-xs font-medium text-ink-900 cursor-pointer">
                        <input type="checkbox" name="is_hero" value="1" @checked(old('is_hero', $isEdit ? $post->is_hero : false)) class="rounded border-slate-300">
                        Destacar no Hero Slider
                    </label>
                    <label class="flex items-center gap-2 text-xs font-medium text-ink-900 cursor-pointer">
                        <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $isEdit ? $post->is_featured : false)) class="rounded border-slate-300">
                        Destaque principal (Últimas Notícias)
                    </label>
                </div>
            @else
                <label class="flex items-center gap-2 rounded-md border border-brand-900/15 bg-brand-50 p-3 text-xs font-semibold text-brand-900 cursor-pointer">
                    <input type="checkbox" name="submit_for_review" value="1" @checked(old('submit_for_review')) class="rounded border-slate-300">
                    Enviar imediatamente para Fila de Revisão ao salvar
                </label>
            @endif
        </div>

        {{-- Imagem de Capa com Preview Instantâneo Alpine.js --}}
        <div
            x-data="{
                preview: @js($initialCover),
                updatePreview(event) {
                    const file = event.target.files?.[0];
                    if (file) { this.preview = URL.createObjectURL(file); }
                }
            }"
            class="rounded-lg border border-slate-200 bg-white p-5 space-y-3"
        >
            <h3 class="font-display text-sm font-bold text-ink-900">Imagem de Capa</h3>
            <template x-if="preview">
                <img :src="preview" alt="Pré-visualização da capa" class="w-full rounded-md object-cover aspect-[16/10] border border-slate-200">
            </template>
            <input name="cover_image" type="file" accept="image/*" @change="updatePreview($event)" class="block w-full text-xs text-ink-600 file:mr-3 file:h-8 file:rounded-md file:border file:border-slate-300 file:bg-slate-50 file:px-3 file:text-xs file:font-semibold file:text-ink-900">
            <x-ui.input label="Legenda / Crédito da Capa" name="cover_caption" :value="$isEdit ? $post->cover_caption : null" />
        </div>

        <div class="flex gap-2">
            <x-ui.button type="submit" class="flex-1">{{ $isEdit ? 'Salvar Alterações' : 'Criar Publicação' }}</x-ui.button>
            <x-ui.button variant="secondary" :href="route('admin.posts.index')">Cancelar</x-ui.button>
        </div>
    </div>
</div>
