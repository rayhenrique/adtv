@php
    $initialLinkUrl = old('link_url', $initialUrl ?? '');
    $linkOptionsEndpoint = route('admin.banners.link-options', [], false);
@endphp

<div
    data-endpoint="{{ $linkOptionsEndpoint }}"
    x-data="{
        endpoint: @js($linkOptionsEndpoint),
        linkUrl: @js($initialLinkUrl),
        query: '',
        items: [],
        open: false,
        loading: false,
        loaded: false,
        errorMessage: '',
        abortController: null,
        selectedItem: null,
        async fetchOptions() {
            if (this.abortController) {
                this.abortController.abort();
            }
            this.abortController = new AbortController();
            this.loading = true;
            this.errorMessage = '';

            try {
                const url = new URL(this.endpoint, window.location.origin);
                if (this.query.trim() !== '') {
                    url.searchParams.set('q', this.query.trim());
                }

                const response = await fetch(url.toString(), {
                    method: 'GET',
                    credentials: 'same-origin',
                    signal: this.abortController.signal,
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                const contentType = response.headers.get('content-type') || '';

                if (!response.ok) {
                    if (response.status === 401 || response.status === 419) {
                        this.errorMessage = 'Sua sessão expirou. Recarregue a página para continuar buscando.';
                    } else if (response.status === 403) {
                        this.errorMessage = 'Você não tem permissão para consultar os conteúdos do site.';
                    } else {
                        this.errorMessage = 'Não foi possível carregar os conteúdos do site agora. Tente novamente.';
                    }
                    this.items = [];
                    return;
                }

                if (!contentType.includes('application/json')) {
                    this.errorMessage = 'Resposta inesperada ao carregar os conteúdos do site. Recarregue a página e tente novamente.';
                    this.items = [];
                    return;
                }

                const data = await response.json();
                this.items = Array.isArray(data.items) ? data.items : [];
                this.loaded = true;
            } catch (error) {
                if (error && error.name === 'AbortError') {
                    return;
                }
                this.items = [];
                this.errorMessage = 'Erro de conexão ao buscar conteúdos do site. Verifique sua internet e tente novamente.';
            } finally {
                this.loading = false;
            }
        },
        openPicker() {
            this.open = true;
            if (!this.loaded || this.errorMessage !== '') {
                this.fetchOptions();
            }
        },
        selectItem(item) {
            this.linkUrl = item.url;
            this.selectedItem = item;
            this.query = '';
            this.open = false;
        },
        clearSelection() {
            this.linkUrl = '';
            this.selectedItem = null;
            this.query = '';
        },
        badgeClass(type) {
            return {
                news: 'bg-brand-50 text-brand-900 border-brand-600/20',
                article: 'bg-slate-100 text-ink-900 border-slate-200',
                mission: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                bible_lesson: 'bg-amber-50 text-[#B45309] border-[#FDE68A]',
                event: 'bg-amber-50 text-[#B45309] border-[#FDE68A]',
                page: 'bg-slate-100 text-ink-600 border-slate-200',
                congregation: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                shortcut: 'bg-brand-50 text-brand-800 border-brand-600/20',
            }[type] || 'bg-slate-100 text-ink-600 border-slate-200';
        }
    }"
    @click.outside="open = false"
    class="space-y-4 border-t border-slate-100 pt-4"
>
    {{-- Busca Rápida de Conteúdo Interno --}}
    <div class="rounded-md border border-slate-200 bg-surface-subtle p-3.5 space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <label for="banner_internal_search" class="block text-xs font-semibold text-ink-900">
                Ou escolher conteúdo do site
            </label>
            <span class="text-[11px] text-ink-400">Notícias, eventos, artigos, páginas, congregações e atalhos</span>
        </div>

        <div class="relative">
            <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-ink-400" />
            <input
                id="banner_internal_search"
                type="search"
                x-model="query"
                @focus="openPicker()"
                @input.debounce.250ms="open = true; fetchOptions()"
                @keydown.escape="open = false"
                placeholder="Digite parte do título para buscar no portal..."
                autocomplete="off"
                class="block h-9 w-full rounded-md border border-slate-300 bg-white pl-9 pr-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/15"
            >

            <div
                x-cloak
                x-show="open"
                x-transition.opacity.duration.150ms
                class="absolute left-0 right-0 top-full z-30 mt-1 max-h-64 overflow-y-auto rounded-md border border-slate-200 bg-white py-1 shadow-lg"
            >
                <template x-if="loading">
                    <p class="px-3 py-2.5 text-xs text-ink-400">Buscando conteúdos do portal...</p>
                </template>

                <template x-if="!loading && errorMessage !== ''">
                    <div class="flex items-center justify-between gap-3 px-3 py-2.5 text-xs text-[#B91C1C] bg-[#FEF2F2]">
                        <span x-text="errorMessage"></span>
                        <button
                            type="button"
                            @click="fetchOptions()"
                            class="shrink-0 font-semibold underline hover:opacity-80 cursor-pointer"
                        >
                            Tentar novamente
                        </button>
                    </div>
                </template>

                <template x-if="!loading && errorMessage === '' && items.length === 0">
                    <p class="px-3 py-2.5 text-xs text-ink-400">Nenhum conteúdo publicado encontrado para essa busca.</p>
                </template>

                <template x-if="!loading && errorMessage === '' && items.length > 0">
                    <ul class="divide-y divide-slate-100">
                        <template x-for="item in items" :key="item.type + ':' + item.url">
                            <li>
                                <button
                                    type="button"
                                    @click="selectItem(item)"
                                    class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left hover:bg-surface-subtle transition-colors cursor-pointer"
                                >
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-xs font-semibold text-ink-900" x-text="item.title"></p>
                                        <p class="truncate text-[11px] text-ink-400" x-text="item.url"></p>
                                    </div>
                                    <span
                                        class="shrink-0 rounded border px-1.5 py-0.5 text-[10px] font-semibold"
                                        :class="badgeClass(item.type)"
                                        x-text="item.label"
                                    ></span>
                                </button>
                            </li>
                        </template>
                    </ul>
                </template>
            </div>
        </div>

        <template x-if="selectedItem">
            <div class="flex items-center justify-between gap-2 rounded-md border border-brand-600/25 bg-brand-50/70 px-3 py-2 text-xs">
                <div class="flex min-w-0 items-center gap-2">
                    <span
                        class="shrink-0 rounded border px-1.5 py-0.5 text-[10px] font-semibold"
                        :class="badgeClass(selectedItem.type)"
                        x-text="selectedItem.label"
                    ></span>
                    <span class="truncate font-semibold text-brand-900" x-text="selectedItem.title"></span>
                </div>
                <button
                    type="button"
                    @click="clearSelection()"
                    class="shrink-0 text-[11px] font-semibold text-ink-600 hover:text-rose-600 cursor-pointer"
                >
                    Limpar seleção
                </button>
            </div>
        </template>
    </div>

    {{-- Link de Destino + Texto do Botão --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <div class="flex items-center justify-between gap-2">
                <label for="link_url" class="block text-xs font-semibold text-ink-600">Link de Destino</label>
                <button
                    x-cloak
                    x-show="linkUrl !== ''"
                    type="button"
                    @click="clearSelection()"
                    class="text-[11px] font-semibold text-ink-400 hover:text-rose-600 cursor-pointer"
                >
                    Limpar link
                </button>
            </div>
            <input
                id="link_url"
                name="link_url"
                type="url"
                x-model="linkUrl"
                @input="selectedItem = null"
                placeholder="https://... ou escolha um conteúdo acima"
                class="mt-1 block h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/15"
            >
            <p class="mt-1 text-xs text-ink-400">Você pode escolher um conteúdo interno acima ou colar qualquer link externo.</p>
            @error('link_url')
                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <x-ui.input label="Texto do Botão" name="button_label" :value="$initialButtonLabel ?? null" placeholder="Saiba mais" />
    </div>
</div>
