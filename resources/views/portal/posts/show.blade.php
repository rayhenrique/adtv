@extends('layouts.portal')

@php
    $routeName = match ($postType->value) {
        'article' => 'portal.articles.show',
        'mission' => 'portal.missions.show',
        'bible_lesson' => 'portal.bible-lessons.show',
        default => 'portal.news.show',
    };
    $indexRoute = match ($postType->value) {
        'article' => 'portal.articles.index',
        'mission' => 'portal.missions.index',
        'bible_lesson' => 'portal.bible-lessons.index',
        default => 'portal.news.index',
    };
    $isEditorialRead = in_array($postType->value, ['article', 'bible_lesson'], true);
    $renderedContent = $post->renderedContent();
    $galleryItems = $post->images->map(fn ($img) => [
        'url' => asset('storage/'.$img->image_path),
        'caption' => $img->caption ?? $post->title,
    ])->values();
@endphp

@section('title', $post->title.' — '.($siteSettings['site_name'] ?? 'AD Teotônio Vilela'))
@section('meta_description', $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($renderedContent), 155))
@section('og_type', 'article')
@section('og_title', $post->title)
@section('og_description', $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($renderedContent), 155))
@if ($post->cover_image_path)
    @section('og_image', asset('storage/'.$post->cover_image_path))
@endif

@section('content')
<article class="mx-auto max-w-3xl px-4 sm:px-6 py-8">
    <nav aria-label="Breadcrumb" class="mb-5 flex flex-wrap items-center gap-1.5 text-xs text-ink-400">
        <a href="{{ route('portal.home') }}" class="hover:text-brand-900 transition-colors">Início</a>
        <x-ui.icon name="chevron-right" class="h-3 w-3" />
        <a href="{{ route($indexRoute) }}" class="hover:text-brand-900 transition-colors">{{ $postType->pluralLabel() }}</a>
        @if ($post->category)
            @if ($post->category->slug === 'missoes')
                @if ($postType->value !== 'mission')
                    <x-ui.icon name="chevron-right" class="h-3 w-3" />
                    <a href="{{ route('portal.missions.index') }}" class="hover:text-brand-900 transition-colors">{{ $post->category->name }}</a>
                @endif
            @else
                <x-ui.icon name="chevron-right" class="h-3 w-3" />
                <a href="{{ route('portal.news.category', $post->category->slug) }}" class="hover:text-brand-900 transition-colors">{{ $post->category->name }}</a>
            @endif
        @endif
    </nav>

    <header class="space-y-4">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            @if ($post->category)
                <span class="inline-flex items-center gap-1.5 rounded-md bg-brand-900 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-white">
                    <span class="h-1.5 w-1.5 rounded-full bg-gold-500"></span>
                    {{ $post->category->name }}
                </span>
            @endif
            @if ($post->congregation)
                <a href="{{ route('portal.congregations.show', $post->congregation->slug) }}" class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-surface-subtle px-2.5 py-0.5 text-[11px] font-semibold text-brand-900 hover:border-brand-900/40">
                    <x-ui.icon name="map-pin" class="h-3 w-3 text-gold-500" />
                    {{ $post->congregation->name }}
                </a>
            @endif
            <time class="text-ink-400" datetime="{{ $post->published_at?->toIso8601String() }}">
                {{ $post->published_at?->format('d/m/Y \à\s H:i') }}
            </time>
        </div>

        <h1 class="font-display text-2xl sm:text-[2.15rem] font-extrabold leading-tight tracking-[-0.02em] text-ink-900">
            {{ $post->title }}
        </h1>

        @if ($post->excerpt)
            <p class="text-base sm:text-lg leading-relaxed text-ink-600">{{ $post->excerpt }}</p>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-4 border-y border-slate-200 py-3.5">
            @if ($post->author)
                <div class="flex items-center gap-3">
                    @if ($post->author->photo_path)
                        <img src="{{ asset('storage/'.$post->author->photo_path) }}" alt="{{ $post->author->name }}" class="h-11 w-11 rounded-full object-cover ring-2 ring-white shadow-xs">
                    @else
                        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-brand-900/10 font-display text-xs font-extrabold text-brand-900">
                            {{ mb_substr($post->author->name, 0, 2) }}
                        </span>
                    @endif
                    <div class="text-xs">
                        <p class="font-bold text-ink-900">{{ $post->author->name }}</p>
                        @if ($post->author->role_title)
                            <p class="text-ink-600">{{ $post->author->role_title }}</p>
                        @endif
                    </div>
                </div>
            @else
                <p class="text-xs font-medium text-ink-600">Redação &middot; AD Teotônio Vilela</p>
            @endif

            <a
                href="https://wa.me/?text={{ urlencode($post->title.' — '.url()->current()) }}"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex h-8 items-center gap-1.5 rounded-md bg-emerald-600 px-3 text-xs font-semibold text-white hover:bg-emerald-700 transition-colors"
            >
                <x-ui.icon name="whatsapp" class="h-3.5 w-3.5" />
                <span>Compartilhar no WhatsApp</span>
            </a>
        </div>
    </header>

    @if ($post->cover_image_path)
        <figure class="my-6">
            <img
                src="{{ asset('storage/'.$post->cover_image_path) }}"
                alt="{{ $post->title }}"
                class="w-full rounded-lg object-cover aspect-[16/10]"
            >
            @if ($post->cover_caption)
                <figcaption class="mt-2 text-xs text-ink-400">{{ $post->cover_caption }}</figcaption>
            @endif
        </figure>
    @endif

    {{-- Corpo HTML Sanitizado (tipografia Lora para artigos/lições) --}}
    <div class="prose-editorial {{ $isEditorialRead ? 'prose-article' : '' }} mt-6">
        {!! $renderedContent !!}
    </div>

    {{-- Galeria de Fotos com Lightbox Alpine.js --}}
    @if ($galleryItems->isNotEmpty())
        <section
            x-data="{
                open: false,
                current: 0,
                images: @js($galleryItems),
                show(index) { this.current = index; this.open = true; },
                next() { this.current = (this.current + 1) % this.images.length; },
                prev() { this.current = (this.current - 1 + this.images.length) % this.images.length; }
            }"
            @keydown.escape.window="open = false"
            @keydown.arrow-right.window="if (open) next()"
            @keydown.arrow-left.window="if (open) prev()"
            class="mt-10 border-t border-slate-200 pt-7"
        >
            <x-portal.section-heading :title="'Galeria de Fotos ('.$galleryItems->count().')'" accent="gold" />

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                @foreach ($galleryItems as $index => $item)
                    <button
                        type="button"
                        @click="show({{ $index }})"
                        class="group overflow-hidden rounded-md border border-slate-200 bg-surface-subtle aspect-square cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-600"
                    >
                        <img src="{{ $item['url'] }}" alt="{{ $item['caption'] }}" loading="lazy" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.04]">
                    </button>
                @endforeach
            </div>

            {{-- Lightbox --}}
            <div x-cloak x-show="open" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/92 p-4">
                <button type="button" @click="open = false" aria-label="Fechar galeria" class="absolute right-4 top-4 flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-white hover:bg-white/20 cursor-pointer">
                    <x-ui.icon name="close" class="h-5 w-5" />
                </button>

                <button type="button" @click="prev()" aria-label="Foto anterior" class="absolute left-4 top-1/2 -translate-y-1/2 flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-white hover:bg-white/20 cursor-pointer">
                    <x-ui.icon name="chevron-left" class="h-5 w-5" />
                </button>

                <div class="max-w-4xl max-h-[85vh] text-center px-8">
                    <img :src="images[current]?.url" :alt="images[current]?.caption" class="mx-auto max-h-[75vh] rounded-lg object-contain">
                    <p x-text="images[current]?.caption" class="mt-3 text-sm text-slate-200"></p>
                    <p class="mt-1 text-xs text-slate-400" x-text="`${current + 1} / ${images.length}`"></p>
                </div>

                <button type="button" @click="next()" aria-label="Próxima foto" class="absolute right-4 top-1/2 -translate-y-1/2 flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-white hover:bg-white/20 cursor-pointer">
                    <x-ui.icon name="chevron-right" class="h-5 w-5" />
                </button>
            </div>
        </section>
    @endif

    @if ($relatedPosts->isNotEmpty())
        <section class="mt-12 border-t border-slate-200 pt-8">
            <x-portal.section-heading title="Leia Também" :href="route($indexRoute)" />
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                @foreach ($relatedPosts as $related)
                    <x-portal.post-card :post="$related" :route-name="$routeName" />
                @endforeach
            </div>
        </section>
    @endif
</article>
@endsection
