@props([
    'featuredNews' => null,
    'secondaryNews',
    'featuredVideo' => null,
    'sidebarBanner' => null,
    'fallbackArticle' => null,
])

@if ($featuredNews || $featuredVideo || $sidebarBanner)
    <section data-reveal class="grid grid-cols-1 gap-7 lg:grid-cols-12">
        {{-- Coluna Esquerda (8 cols): Últimas Notícias Assimétricas (1 grande + 4 secundárias) --}}
        <div class="lg:col-span-8">
            <x-portal.section-heading title="Últimas Notícias" :href="route('portal.news.index')" accent="gold" />

            @if ($featuredNews)
                <div data-stagger-group class="grid grid-cols-1 gap-4 md:grid-cols-12">
                    {{-- Destaque 1 (Vertical fotográfico) --}}
                    <article data-stagger-item class="md:col-span-5 group relative overflow-hidden rounded-lg bg-brand-950 aspect-[4/5] md:aspect-auto md:h-full md:min-h-[380px]">
                        <a href="{{ route('portal.news.show', $featuredNews->slug) }}" class="block h-full w-full">
                            @if ($featuredNews->cover_image_path)
                                <img
                                    src="{{ asset('storage/'.$featuredNews->cover_image_path) }}"
                                    alt="{{ $featuredNews->title }}"
                                    class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
                                >
                            @else
                                <div class="h-full w-full bg-brand-900"></div>
                            @endif

                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/45 to-transparent"></div>

                            <div class="absolute inset-x-0 bottom-0 p-4 sm:p-5 text-white">
                                <h3 class="font-display text-lg font-bold leading-snug tracking-[-0.01em] group-hover:underline decoration-gold-500/80 underline-offset-4">
                                    {{ $featuredNews->title }}
                                </h3>
                                <p class="mt-2 text-[11px] font-medium text-slate-300">
                                    {{ $featuredNews->published_at?->format('d/m/Y') }}
                                    @if ($featuredNews->congregation)
                                        &middot; {{ $featuredNews->congregation->name }}
                                    @elseif ($featuredNews->category)
                                        &middot; {{ $featuredNews->category->name }}
                                    @endif
                                </p>
                            </div>
                        </a>
                    </article>

                    {{-- 4 Notícias Secundárias (Grade 2x2) --}}
                    <div class="md:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach ($secondaryNews as $newsItem)
                            <article data-stagger-item class="group flex flex-row sm:flex-col gap-3 sm:gap-0">
                                <a href="{{ route('portal.news.show', $newsItem->slug) }}" class="block w-28 sm:w-full shrink-0 aspect-[16/10] overflow-hidden rounded-md bg-surface-subtle">
                                    @if ($newsItem->cover_image_path)
                                        <img
                                            src="{{ asset('storage/'.$newsItem->cover_image_path) }}"
                                            alt="{{ $newsItem->title }}"
                                            loading="lazy"
                                            class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
                                        >
                                    @else
                                        <div class="flex h-full w-full items-center justify-center bg-brand-900/5 font-display text-[11px] font-bold text-brand-900/60">
                                            ADTV
                                        </div>
                                    @endif
                                </a>

                                <div class="min-w-0 flex-1 sm:pt-2">
                                    <h3 class="font-display text-sm sm:text-[14.5px] font-bold leading-snug text-ink-900 group-hover:text-brand-800 transition-colors line-clamp-3">
                                        <a href="{{ route('portal.news.show', $newsItem->slug) }}">
                                            {{ $newsItem->title }}
                                        </a>
                                    </h3>
                                    <time class="mt-1 block text-[11px] font-medium text-ink-400" datetime="{{ $newsItem->published_at?->toIso8601String() }}">
                                        {{ $newsItem->published_at?->format('d/m/Y') }}
                                    </time>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Coluna Direita (4 cols): TV AD + Palavra do Pastor / Campanha Lateral --}}
        <aside class="lg:col-span-4 flex flex-col gap-5">
            @if ($featuredVideo)
                @php
                    $featuredVideoUrl = $featuredVideo->youtube_id
                        ? route('portal.videos.show', $featuredVideo)
                        : route('portal.videos.index');
                @endphp
                <div class="overflow-hidden rounded-lg border border-slate-200 bg-brand-950">
                    <a href="{{ $featuredVideoUrl }}" class="group relative block aspect-video overflow-hidden bg-slate-900">
                        <img
                            src="{{ $featuredVideo->thumbnailUrl() }}"
                            alt="{{ $featuredVideo->title }}"
                            loading="lazy"
                            class="h-full w-full object-cover opacity-80 transition-transform duration-500 group-hover:scale-[1.03]"
                        >
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-slate-950/25 to-transparent flex flex-col items-center justify-center p-4 text-center">
                            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-white/95 text-brand-900 shadow-sm transition-transform duration-300 group-hover:scale-105">
                                <x-ui.icon name="play" class="h-5 w-5 fill-current ml-0.5" />
                            </span>
                            <span class="mt-2.5 rounded-md bg-brand-900 px-3.5 py-1 font-display text-[11px] font-bold uppercase tracking-wider text-white border border-white/15">
                                Assistir
                            </span>
                        </div>
                    </a>
                    <div class="px-4 py-3 text-white flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="flex items-center gap-1.5 text-[11px] font-extrabold uppercase tracking-[0.08em] text-gold-500">
                                <x-ui.icon name="play" class="h-3 w-3 fill-current" />
                                <span>TV AD Teotônio Vilela</span>
                            </p>
                            <a href="{{ $featuredVideoUrl }}" class="mt-0.5 block truncate text-xs font-medium text-slate-200 hover:text-white transition-colors">
                                {{ $featuredVideo->title }}
                            </a>
                        </div>
                        <a href="{{ route('portal.videos.index') }}" class="shrink-0 text-[11px] font-semibold text-slate-300 hover:text-white transition-colors">
                            Todos
                        </a>
                    </div>
                </div>
            @endif

            @if ($sidebarBanner)
                <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
                    @if ($sidebarBanner->link_url)
                        <a href="{{ $sidebarBanner->link_url }}" @if($sidebarBanner->open_in_new_tab) target="_blank" rel="noopener noreferrer" @endif class="group block aspect-[16/10] overflow-hidden bg-surface-subtle">
                            <img src="{{ asset('storage/'.$sidebarBanner->image_path) }}" alt="{{ $sidebarBanner->title }}" loading="lazy" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
                        </a>
                    @else
                        <div class="aspect-[16/10] overflow-hidden bg-surface-subtle">
                            <img src="{{ asset('storage/'.$sidebarBanner->image_path) }}" alt="{{ $sidebarBanner->title }}" loading="lazy" class="h-full w-full object-cover">
                        </div>
                    @endif
                    <div class="border-t border-slate-200 px-4 py-2.5 flex items-center justify-between gap-2 text-xs">
                        <span class="font-display font-bold uppercase tracking-wide text-ink-900 truncate">{{ $sidebarBanner->title }}</span>
                        @if ($sidebarBanner->link_url)
                            <a href="{{ $sidebarBanner->link_url }}" @if($sidebarBanner->open_in_new_tab) target="_blank" rel="noopener noreferrer" @endif class="inline-flex shrink-0 items-center gap-1 font-semibold text-brand-900 hover:text-brand-600 transition-colors">
                                <span>{{ $sidebarBanner->button_label ?: 'Leia mais' }}</span>
                                <x-ui.icon name="arrow-right" class="h-3.5 w-3.5" />
                            </a>
                        @endif
                    </div>
                </div>
            @elseif ($fallbackArticle)
                <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
                    <a href="{{ route('portal.articles.show', $fallbackArticle->slug) }}" class="group block aspect-[16/10] overflow-hidden bg-brand-950 relative">
                        @if ($fallbackArticle->cover_image_path)
                            <img src="{{ asset('storage/'.$fallbackArticle->cover_image_path) }}" alt="{{ $fallbackArticle->title }}" loading="lazy" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
                        @endif
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/30 to-transparent flex items-end p-4">
                            <p class="font-display text-sm font-bold text-white leading-snug line-clamp-2">{{ $fallbackArticle->title }}</p>
                        </div>
                    </a>
                    <div class="border-t border-slate-200 px-4 py-2.5 flex items-center justify-between gap-2 text-xs">
                        <span class="font-display font-bold uppercase tracking-wide text-ink-900">Palavra do Pastor</span>
                        <a href="{{ route('portal.articles.show', $fallbackArticle->slug) }}" class="inline-flex shrink-0 items-center gap-1 font-semibold text-brand-900 hover:text-brand-600">
                            <span>Leia mais</span>
                            <x-ui.icon name="arrow-right" class="h-3.5 w-3.5" />
                        </a>
                    </div>
                </div>
            @endif
        </aside>
    </section>
@endif
