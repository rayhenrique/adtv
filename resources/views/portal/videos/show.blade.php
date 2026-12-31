@extends('layouts.portal')

@php
    $siteName = $siteSettings['site_name'] ?? 'AD Teotônio Vilela';
    $shareUrl = route('portal.videos.show', $video);
    $metaDescription = $video->description
        ? \Illuminate\Support\Str::limit(trim(strip_tags($video->description)), 155)
        : "Assista a {$video->title} na TV AD — {$siteName}.";
@endphp

@section('title', $video->title.' — TV AD — '.$siteName)
@section('meta_description', $metaDescription)
@section('og_type', 'video.other')
@section('og_title', $video->title)
@section('og_description', $metaDescription)
@section('og_image', $video->thumbnailUrl())

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 py-8">
    {{-- Breadcrumb --}}
    <nav aria-label="Breadcrumb" class="mb-4 flex flex-wrap items-center gap-1.5 text-xs text-ink-400">
        <a href="{{ route('portal.home') }}" class="hover:text-brand-900 transition-colors">Início</a>
        <x-ui.icon name="chevron-right" class="h-3 w-3" />
        <a href="{{ route('portal.videos.index') }}" class="hover:text-brand-900 transition-colors">TV AD / Vídeos</a>
        <x-ui.icon name="chevron-right" class="h-3 w-3" />
        <span class="text-ink-600 line-clamp-1">{{ \Illuminate\Support\Str::limit($video->title, 65) }}</span>
    </nav>

    <x-portal.section-heading title="TV AD / Vídeos" accent="gold" />

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
        {{-- Coluna Principal (8 cols) --}}
        <div class="lg:col-span-8 space-y-8">
            {{-- Card Escuro Institucional com Player Incorporado --}}
            <article class="overflow-hidden rounded-lg border border-slate-800 bg-ink-900 text-white">
                <header class="px-5 pt-5 pb-4 sm:px-6 sm:pt-6">
                    <div class="flex flex-wrap items-center gap-2.5 text-xs text-slate-400">
                        @if ($video->published_at)
                            <time datetime="{{ $video->published_at->toIso8601String() }}" class="inline-flex items-center gap-1.5">
                                <x-ui.icon name="calendar" class="h-3.5 w-3.5 text-gold-500" />
                                <span>{{ $video->published_at->format('d/m/Y') }}</span>
                            </time>
                        @endif
                        @if ($video->is_featured)
                            <span class="inline-flex items-center gap-1 rounded-md border border-gold-500/35 bg-white/5 px-2 py-0.5 text-[11px] font-semibold text-gold-500">
                                Em Destaque
                            </span>
                        @endif
                    </div>

                    <h1 class="mt-2.5 font-display text-xl sm:text-2xl font-bold leading-snug tracking-[-0.015em] text-white">
                        {{ $video->title }}
                    </h1>
                </header>

                {{-- Player Responsivo 16:9 (youtube-nocookie) --}}
                <div class="aspect-video w-full bg-black">
                    <iframe
                        src="{{ $video->embedUrl() }}"
                        title="{{ $video->title }}"
                        loading="lazy"
                        class="h-full w-full border-0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                        referrerpolicy="strict-origin-when-cross-origin"
                        allowfullscreen
                    ></iframe>
                </div>

                {{-- Rodapé do Card: Compartilhamento + Abrir no YouTube --}}
                <div
                    x-data="{
                        copied: false,
                        copyLink() {
                            const url = @js($shareUrl);
                            if (navigator.clipboard && navigator.clipboard.writeText) {
                                navigator.clipboard.writeText(url).then(() => {
                                    this.copied = true;
                                    setTimeout(() => { this.copied = false; }, 2500);
                                });
                            } else {
                                const input = document.createElement('input');
                                input.value = url;
                                document.body.appendChild(input);
                                input.select();
                                document.execCommand('copy');
                                document.body.removeChild(input);
                                this.copied = true;
                                setTimeout(() => { this.copied = false; }, 2500);
                            }
                        }
                    }"
                    class="border-t border-white/10 px-5 py-4 sm:px-6 flex flex-wrap items-center justify-between gap-4"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="mr-1 text-xs font-semibold text-slate-300">Compartilhe este vídeo:</span>

                        <a
                            href="https://wa.me/?text={{ urlencode($video->title.' — '.$shareUrl) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="Compartilhar no WhatsApp"
                            class="inline-flex h-8 items-center gap-1.5 rounded-md bg-emerald-600 px-2.5 text-xs font-semibold text-white hover:bg-emerald-700 transition-colors"
                        >
                            <x-ui.icon name="whatsapp" class="h-3.5 w-3.5" />
                            <span>WhatsApp</span>
                        </a>

                        <a
                            href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($shareUrl) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="Compartilhar no Facebook"
                            class="inline-flex h-8 items-center gap-1.5 rounded-md border border-white/15 bg-white/5 px-2.5 text-xs font-semibold text-slate-100 hover:bg-white/10 transition-colors"
                        >
                            <x-ui.icon name="facebook" class="h-3.5 w-3.5" />
                            <span>Facebook</span>
                        </a>

                        <a
                            href="https://twitter.com/intent/tweet?text={{ urlencode($video->title) }}&url={{ urlencode($shareUrl) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="Compartilhar no X"
                            class="inline-flex h-8 items-center gap-1.5 rounded-md border border-white/15 bg-white/5 px-2.5 text-xs font-semibold text-slate-100 hover:bg-white/10 transition-colors"
                        >
                            <x-ui.icon name="x" class="h-3.5 w-3.5" />
                            <span>X</span>
                        </a>

                        <button
                            type="button"
                            @click="copyLink()"
                            class="inline-flex h-8 items-center gap-1.5 rounded-md border border-white/15 bg-white/5 px-2.5 text-xs font-semibold text-slate-100 hover:bg-white/10 transition-colors cursor-pointer"
                        >
                            <x-ui.icon name="copy" x-show="!copied" class="h-3.5 w-3.5" />
                            <x-ui.icon name="check" x-show="copied" x-cloak class="h-3.5 w-3.5 text-emerald-400" />
                            <span x-text="copied ? 'Link copiado!' : 'Copiar link'">Copiar link</span>
                        </button>
                    </div>

                    <a
                        href="{{ $video->watchUrl() }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-400 hover:text-white transition-colors"
                    >
                        <span>Abrir no YouTube</span>
                        <x-ui.icon name="external-link" class="h-3.5 w-3.5" />
                    </a>
                </div>
            </article>

            {{-- Descrição do Vídeo (quando disponível) --}}
            @if (filled($video->description))
                <section class="rounded-lg border border-slate-200 bg-surface-subtle p-5 sm:p-6">
                    <h2 class="font-display text-sm font-bold uppercase tracking-[0.04em] text-ink-900">
                        Sobre este vídeo
                    </h2>
                    <div class="mt-2.5 text-sm leading-relaxed text-ink-600 break-words">
                        {!! nl2br(e($video->description)) !!}
                    </div>
                </section>
            @endif

            {{-- Mais Vídeos --}}
            @if ($relatedVideos->isNotEmpty())
                <section>
                    <x-portal.section-heading
                        title="Mais vídeos"
                        :href="route('portal.videos.index')"
                        link-label="Ver todos"
                        accent="gold"
                    />

                    <div data-stagger-group class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-5">
                        @foreach ($relatedVideos as $related)
                            <article data-stagger-item class="group overflow-hidden rounded-lg border border-slate-200 bg-white">
                                <a href="{{ route('portal.videos.show', $related) }}" class="relative block aspect-video overflow-hidden bg-brand-950">
                                    <img
                                        src="{{ $related->thumbnailUrl() }}"
                                        alt="{{ $related->title }}"
                                        loading="lazy"
                                        class="h-full w-full object-cover opacity-90 transition-transform duration-500 group-hover:scale-[1.03]"
                                    >
                                    <span class="absolute inset-0 flex items-center justify-center bg-slate-950/20 group-hover:bg-slate-950/30 transition-colors">
                                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-white/95 text-brand-900 shadow-xs transition-transform duration-300 group-hover:scale-105">
                                            <x-ui.icon name="play" class="h-4 w-4 fill-current ml-0.5" />
                                        </span>
                                    </span>
                                </a>
                                <div class="p-3.5">
                                    <h3 class="font-display text-sm font-bold leading-snug text-ink-900 group-hover:text-brand-800 transition-colors line-clamp-2">
                                        <a href="{{ route('portal.videos.show', $related) }}">{{ $related->title }}</a>
                                    </h3>
                                    @if ($related->published_at)
                                        <time class="mt-1.5 block text-[11px] font-medium text-ink-400" datetime="{{ $related->published_at->toIso8601String() }}">
                                            {{ $related->published_at->format('d/m/Y') }}
                                        </time>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        {{-- Coluna Lateral (4 cols) --}}
        <aside class="lg:col-span-4 space-y-6">
            {{-- Card Institucional: Fale Conosco / Envie sua sugestão --}}
            <section class="rounded-lg border border-slate-200 bg-surface-subtle p-5">
                <div class="flex items-start gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-brand-900 text-white">
                        <x-ui.icon name="mail" class="h-4 w-4" />
                    </span>
                    <div>
                        <h2 class="font-display text-sm font-bold text-ink-900">Fale Conosco</h2>
                        <p class="mt-1 text-xs leading-relaxed text-ink-600">
                            Envie sua sugestão, pedido de oração ou fale diretamente com a equipe da {{ $siteName }}.
                        </p>
                    </div>
                </div>
                <div class="mt-4">
                    <a
                        href="{{ route('portal.contact') }}"
                        class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-md bg-brand-900 px-4 text-xs font-semibold text-white hover:bg-brand-800 transition-colors"
                    >
                        <span>Envie sua sugestão</span>
                        <x-ui.icon name="arrow-right" class="h-3.5 w-3.5" />
                    </a>
                </div>
            </section>

            {{-- Últimas Notícias (compacto) --}}
            @if ($latestNews->isNotEmpty())
                <section class="rounded-lg border border-slate-200 bg-white p-5">
                    <div class="mb-3 flex items-center justify-between border-b border-slate-200 pb-2.5">
                        <h2 class="font-display text-sm font-extrabold uppercase tracking-[0.04em] text-ink-900">
                            Últimas Notícias
                        </h2>
                        <a href="{{ route('portal.news.index') }}" class="inline-flex items-center gap-0.5 text-xs font-semibold text-ink-600 hover:text-brand-900 transition-colors">
                            <span>Ver todas</span>
                            <x-ui.icon name="chevron-right" class="h-3.5 w-3.5" />
                        </a>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @foreach ($latestNews as $newsItem)
                            <article class="group py-3 first:pt-1 last:pb-0">
                                <h3 class="font-display text-sm font-bold leading-snug text-ink-900 group-hover:text-brand-800 transition-colors line-clamp-2">
                                    <a href="{{ route('portal.news.show', $newsItem->slug) }}">
                                        {{ $newsItem->title }}
                                    </a>
                                </h3>
                                <p class="mt-1 text-[11px] font-medium text-ink-400">
                                    <time datetime="{{ $newsItem->published_at?->toIso8601String() }}">
                                        {{ $newsItem->published_at?->format('d/m/Y') }}
                                    </time>
                                    @if ($newsItem->category)
                                        &middot; {{ $newsItem->category->name }}
                                    @endif
                                </p>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Canal Oficial do YouTube (quando configurado em site_settings) --}}
            @if (! empty($siteSettings['social_youtube']))
                <section class="rounded-lg border border-slate-200 bg-white p-5">
                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-brand-50 text-brand-900">
                            <x-ui.icon name="youtube" class="h-4 w-4" />
                        </span>
                        <div>
                            <h2 class="font-display text-sm font-bold text-ink-900">Canal Oficial no YouTube</h2>
                            <p class="mt-1 text-xs leading-relaxed text-ink-600">
                                Inscreva-se para acompanhar transmissões ao vivo e cultos completos da TV AD.
                            </p>
                        </div>
                    </div>
                    <div class="mt-4">
                        <a
                            href="{{ $siteSettings['social_youtube'] }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-md border border-slate-200 bg-surface-subtle px-4 text-xs font-semibold text-ink-900 hover:border-brand-900/40 hover:text-brand-900 transition-colors"
                        >
                            <x-ui.icon name="youtube" class="h-4 w-4 text-brand-900" />
                            <span>Acessar canal oficial</span>
                            <x-ui.icon name="external-link" class="h-3.5 w-3.5 text-ink-400" />
                        </a>
                    </div>
                </section>
            @endif
        </aside>
    </div>
</div>
@endsection
