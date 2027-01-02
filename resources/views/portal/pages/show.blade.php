@extends('layouts.portal')

@php
    $renderedContent = $page->renderedContent();
@endphp

@section('title', $page->title.' — '.($siteSettings['site_name'] ?? 'AD Teotônio Vilela'))
@section('meta_description', $page->subtitle ?: \Illuminate\Support\Str::limit(strip_tags($renderedContent), 155))

@section('content')
<article class="mx-auto max-w-3xl px-4 sm:px-6 py-8 space-y-6">
    <header class="border-b border-slate-200 pb-5">
        <h1 class="font-display text-2xl sm:text-4xl font-extrabold tracking-tight text-ink-900">{{ $page->title }}</h1>
        @if ($page->subtitle)
            <p class="mt-2 text-base text-ink-600">{{ $page->subtitle }}</p>
        @endif
    </header>

    @if ($page->cover_image_path)
        <img src="{{ asset('storage/'.$page->cover_image_path) }}" alt="{{ $page->title }}" class="w-full rounded-lg object-cover aspect-[16/9]">
    @endif

    <div class="prose-editorial prose-article">
        {!! $renderedContent !!}
    </div>
</article>
@endsection
