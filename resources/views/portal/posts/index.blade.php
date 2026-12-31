@extends('layouts.portal')

@php
    $heading = $category ? $category->name : $postType->pluralLabel();
    $routeName = match ($postType->value) {
        'article' => 'portal.articles.show',
        'mission' => 'portal.missions.show',
        'bible_lesson' => 'portal.bible-lessons.show',
        default => 'portal.news.show',
    };
@endphp

@section('title', $heading.' — '.($siteSettings['site_name'] ?? 'AD Teotônio Vilela'))

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 py-8">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 border-b border-slate-200 pb-4">
        <div>
            <h1 class="font-display text-2xl sm:text-3xl font-extrabold tracking-tight text-ink-900">{{ $heading }}</h1>
            @if ($category?->description)
                <p class="mt-1 text-sm text-ink-600">{{ $category->description }}</p>
            @endif
        </div>
        @if ($category)
            <a href="{{ route('portal.news.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-900 hover:text-brand-600">
                <x-ui.icon name="arrow-left" class="h-3.5 w-3.5" />
                <span>Todas as notícias</span>
            </a>
        @endif
    </div>

    @if ($posts->isNotEmpty())
        <div data-stagger-group class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($posts as $post)
                <x-portal.post-card :post="$post" :route-name="$routeName" />
            @endforeach
        </div>

        <div class="mt-8">
            {{ $posts->links() }}
        </div>
    @else
        <div class="rounded-lg border border-slate-200 bg-surface-subtle p-10 text-center text-sm text-ink-600">
            Nenhuma publicação encontrada nesta seção no momento.
        </div>
    @endif
</div>
@endsection
