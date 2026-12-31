@php
    $isEdit = isset($post);
    $user = auth()->user();
    $isReviewer = $user->canReviewPosts();
    $selectedType = old('type', $isEdit ? $post->type->value : 'news');
    $selectedStatus = old('status', $isEdit ? $post->status->value : 'draft');
    $selectedCongregation = old('congregation_id', $isEdit ? $post->congregation_id : ($defaultCongregationId ?? null));
    $initialCover = $isEdit && $post->cover_image_path ? asset('storage/'.$post->cover_image_path) : null;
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

            {{-- Editor Rich-Text Leve em Alpine.js --}}
            <div x-data="{
                wrap(tag, closeTag = null) {
                    const el = $refs.editor;
                    const start = el.selectionStart;
                    const end = el.selectionEnd;
                    const selected = el.value.substring(start, end) || 'texto';
                    const closing = closeTag ?? tag;
                    el.setRangeText(`<${tag}>${selected}</${closing}>`, start, end, 'end');
                    el.focus();
                }
            }">
                <div class="flex items-center justify-between">
                    <label for="content" class="block text-xs font-semibold text-ink-600">Conteúdo <span class="text-rose-600">*</span></label>
                    <div class="flex flex-wrap gap-1">
                        <button type="button" @click="wrap('strong')" class="h-7 rounded border border-slate-200 bg-slate-50 px-2 text-xs font-bold text-ink-900 hover:bg-slate-100 cursor-pointer">N</button>
                        <button type="button" @click="wrap('em')" class="h-7 rounded border border-slate-200 bg-slate-50 px-2 text-xs italic text-ink-900 hover:bg-slate-100 cursor-pointer">I</button>
                        <button type="button" @click="wrap('h2')" class="h-7 rounded border border-slate-200 bg-slate-50 px-2 text-xs font-semibold text-ink-900 hover:bg-slate-100 cursor-pointer">H2</button>
                        <button type="button" @click="wrap('p')" class="h-7 rounded border border-slate-200 bg-slate-50 px-2 text-xs text-ink-900 hover:bg-slate-100 cursor-pointer">P</button>
                        <button type="button" @click="wrap('blockquote')" class="h-7 rounded border border-slate-200 bg-slate-50 px-2 text-xs text-ink-900 hover:bg-slate-100 cursor-pointer">Citação</button>
                    </div>
                </div>
                <textarea
                    x-ref="editor"
                    id="content"
                    name="content"
                    rows="12"
                    required
                    class="mt-1.5 block w-full rounded-md border border-slate-300 px-3 py-2.5 font-mono text-xs sm:text-sm text-ink-900 focus:border-brand-600 focus:outline-none"
                >{{ old('content', $isEdit ? $post->content : '<p></p>') }}</textarea>
                <p class="mt-1 text-xs text-ink-400">HTML seguro é preservado e sanitizado automaticamente no servidor.</p>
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
