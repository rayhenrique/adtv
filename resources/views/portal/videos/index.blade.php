@extends('layouts.portal')

@section('title', 'TV AD — Vídeos — '.($siteSettings['site_name'] ?? 'AD Teotônio Vilela'))

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 py-8 space-y-10">
    <div class="border-b border-slate-200 pb-4">
        <h1 class="font-display text-2xl sm:text-3xl font-extrabold tracking-tight text-ink-900">TV AD Teotônio Vilela</h1>
        <p class="mt-1 text-sm text-ink-600">Cultos transmitidos ao vivo, ministrações e programações oficiais.</p>
    </div>

    @if ($featuredVideo)
        <section class="overflow-hidden rounded-lg border border-slate-200 bg-white">
            <div class="aspect-video w-full bg-brand-950">
                <iframe
                    src="{{ $featuredVideo->embedUrl() }}"
                    title="{{ $featuredVideo->title }}"
                    loading="lazy"
                    class="h-full w-full border-0"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                    referrerpolicy="strict-origin-when-cross-origin"
                    allowfullscreen
                ></iframe>
            </div>
            <div class="p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-ink-400">
                    <div class="flex items-center gap-2">
                        <x-ui.badge color="blue">Em Destaque</x-ui.badge>
                        <time>{{ $featuredVideo->published_at?->format('d/m/Y') }}</time>
                    </div>
                    <a href="{{ route('portal.videos.show', $featuredVideo) }}" class="inline-flex items-center gap-1 font-semibold text-brand-900 hover:text-brand-600 transition-colors">
                        <span>Abrir página do vídeo</span>
                        <x-ui.icon name="arrow-right" class="h-3.5 w-3.5" />
                    </a>
                </div>
                <h2 class="mt-2 font-display text-xl font-bold text-ink-900 hover:text-brand-800 transition-colors">
                    <a href="{{ route('portal.videos.show', $featuredVideo) }}">{{ $featuredVideo->title }}</a>
                </h2>
                @if ($featuredVideo->description)
                    <p class="mt-1.5 text-sm text-ink-600">{{ $featuredVideo->description }}</p>
                @endif
            </div>
        </section>
    @endif

    @if ($videos->isNotEmpty())
        <section>
            <x-portal.section-heading title="Vídeos Recentes" accent="gold" />
            <div data-stagger-group class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($videos as $video)
                    <article data-stagger-item class="group overflow-hidden rounded-lg border border-slate-200 bg-white">
                        <a href="{{ route('portal.videos.show', $video) }}" class="relative block aspect-video bg-brand-950 overflow-hidden">
                            <img src="{{ $video->thumbnailUrl() }}" alt="{{ $video->title }}" loading="lazy" class="h-full w-full object-cover opacity-85 transition-transform duration-500 group-hover:scale-[1.03]">
                            <span class="absolute inset-0 flex items-center justify-center">
                                <span class="flex h-11 w-11 items-center justify-center rounded-full bg-white/95 text-brand-900 shadow-sm">
                                    <x-ui.icon name="play" class="h-5 w-5 fill-current ml-0.5" />
                                </span>
                            </span>
                        </a>
                        <div class="p-4">
                            <h3 class="font-display text-sm font-bold text-ink-900 group-hover:text-brand-800 line-clamp-2">
                                <a href="{{ route('portal.videos.show', $video) }}">{{ $video->title }}</a>
                            </h3>
                            <time class="mt-1.5 block text-xs text-ink-400">{{ $video->published_at?->format('d/m/Y') }}</time>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-8">{{ $videos->links() }}</div>
        </section>
    @elseif (! $featuredVideo)
        <div class="rounded-lg border border-slate-200 bg-surface-subtle p-10 text-center text-sm text-ink-600">
            Nenhum vídeo publicado no momento.
        </div>
    @endif
</div>
@endsection
