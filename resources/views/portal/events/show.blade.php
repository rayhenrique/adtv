@extends('layouts.portal')

@php
    $renderedDescription = $event->renderedDescription();
@endphp

@section('title', $event->title.' — Eventos — '.($siteSettings['site_name'] ?? 'AD Teotônio Vilela'))
@if ($event->excerpt || $renderedDescription !== '')
    @section('meta_description', $event->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($renderedDescription), 155))
@endif

@section('content')
<article class="mx-auto max-w-3xl px-4 sm:px-6 py-8 space-y-6">
    <a href="{{ route('portal.events.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-900 hover:text-brand-600">
        <x-ui.icon name="arrow-left" class="h-3.5 w-3.5" />
        <span>Voltar para Agenda de Eventos</span>
    </a>

    <div class="space-y-6">
        <header class="space-y-3 border-b border-slate-200 pb-5">
            <x-ui.badge color="blue">{{ $event->starts_at->format('d/m/Y \à\s H:i') }}</x-ui.badge>
            <h1 class="font-display text-2xl sm:text-3xl font-extrabold text-ink-900">{{ $event->title }}</h1>
            @if ($event->excerpt)
                <p class="text-base text-ink-600">{{ $event->excerpt }}</p>
            @endif
        </header>

        @if ($event->cover_image_path)
            <img src="{{ asset('storage/'.$event->cover_image_path) }}" alt="{{ $event->title }}" class="w-full rounded-lg object-cover aspect-[16/10]">
        @endif

        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-lg bg-surface-subtle p-4 border border-slate-200 text-sm">
            <div>
                <dt class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Início</dt>
                <dd class="font-semibold text-ink-900">{{ $event->starts_at->format('d/m/Y \à\s H:i') }}</dd>
            </div>
            @if ($event->ends_at)
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Término</dt>
                    <dd class="font-semibold text-ink-900">{{ $event->ends_at->format('d/m/Y \à\s H:i') }}</dd>
                </div>
            @endif
            <div>
                <dt class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Local</dt>
                <dd class="font-semibold text-ink-900">
                    @if ($event->congregation)
                        <a href="{{ route('portal.congregations.show', $event->congregation->slug) }}" class="text-brand-900 hover:underline">
                            {{ $event->congregation->name }}
                        </a>
                    @else
                        {{ $event->location_name ?? 'Templo Sede' }}
                    @endif
                </dd>
            </div>
        </dl>

        @if ($renderedDescription !== '')
            <div class="prose-editorial">
                {!! $renderedDescription !!}
            </div>
        @endif

        @if ($event->external_url)
            <div>
                <x-ui.button :href="$event->external_url" target="_blank" rel="noopener noreferrer">
                    <x-ui.icon name="external-link" class="h-4 w-4" />
                    <span>Acessar link do evento</span>
                </x-ui.button>
            </div>
        @endif
    </div>
</article>
@endsection
