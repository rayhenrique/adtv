@extends('layouts.portal')

@php
    $renderedDescription = $congregation->renderedDescription();
@endphp

@section('title', $congregation->name.' — '.($siteSettings['site_name'] ?? 'AD Teotônio Vilela'))

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 py-8 space-y-10">
    <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 rounded-lg border border-slate-200 bg-white p-6">
        <div class="lg:col-span-5">
            @if ($congregation->photo_path)
                <img src="{{ asset('storage/'.$congregation->photo_path) }}" alt="{{ $congregation->name }}" class="w-full rounded-lg object-cover aspect-[16/10]">
            @else
                <div class="flex aspect-[16/10] w-full items-center justify-center rounded-lg bg-brand-900 text-white font-display font-extrabold text-base">
                    {{ $congregation->is_headquarters ? 'TEMPLO SEDE' : 'AD TEOTÔNIO VILELA' }}
                </div>
            @endif
        </div>

        <div class="lg:col-span-7 space-y-4">
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge color="blue">{{ $congregation->neighborhood }}</x-ui.badge>
                @if ($congregation->is_headquarters)
                    <x-ui.badge color="emerald">Templo Sede</x-ui.badge>
                @endif
            </div>

            <h1 class="font-display text-2xl sm:text-3xl font-extrabold text-ink-900">{{ $congregation->name }}</h1>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Endereço</dt>
                    <dd class="mt-0.5 text-ink-900">{{ $congregation->address }}</dd>
                </div>
                @if ($congregation->pastor_name)
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Pastor / Dirigente</dt>
                        <dd class="mt-0.5 text-ink-900">{{ $congregation->pastor_name }}</dd>
                    </div>
                @endif
                @if ($congregation->phone)
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Telefone / WhatsApp</dt>
                        <dd class="mt-0.5 text-ink-900">{{ $congregation->phone }}</dd>
                    </div>
                @endif
            </dl>

            @if ($congregation->service_schedule)
                <div class="rounded-md bg-surface-subtle p-4 border border-slate-200">
                    <h2 class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-brand-900">
                        <x-ui.icon name="clock" class="h-3.5 w-3.5 text-gold-500" />
                        <span>Horários de Cultos</span>
                    </h2>
                    <ul class="mt-2 space-y-1 text-sm text-ink-600">
                        @foreach (array_filter(array_map('trim', explode("\n", $congregation->service_schedule))) as $line)
                            <li>{{ $line }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($renderedDescription !== '')
                <div class="prose-editorial">
                    {!! $renderedDescription !!}
                </div>
            @endif

            <div class="flex flex-wrap gap-2.5 pt-2">
                @if ($congregation->maps_url)
                    <x-ui.button :href="$congregation->maps_url" target="_blank" rel="noopener noreferrer">
                        <x-ui.icon name="map-pin" class="h-4 w-4" />
                        <span>Como chegar</span>
                    </x-ui.button>
                @endif
                <x-ui.button variant="secondary" :href="route('portal.congregations.index')">
                    <x-ui.icon name="arrow-left" class="h-4 w-4" />
                    <span>Todas as congregações</span>
                </x-ui.button>
            </div>
        </div>
    </div>

    @if ($upcomingEvents->isNotEmpty())
        <section>
            <x-portal.section-heading title="Próximos Eventos desta Congregação" :href="route('portal.events.index', ['congregacao' => $congregation->slug])" />
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($upcomingEvents as $event)
                    <a href="{{ route('portal.events.show', $event->slug) }}" class="rounded-lg border border-slate-200 bg-white p-4 hover:border-brand-900/40 transition-colors">
                        <p class="text-xs font-bold text-brand-900">{{ $event->starts_at->format('d/m/Y \à\s H:i') }}</p>
                        <h3 class="mt-1 font-display font-bold text-ink-900">{{ $event->title }}</h3>
                        @if ($event->excerpt)
                            <p class="mt-1 text-xs text-ink-600 line-clamp-2">{{ $event->excerpt }}</p>
                        @endif
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if ($latestPosts->isNotEmpty())
        <section>
            <x-portal.section-heading title="Notícias desta Congregação" :href="route('portal.news.index')" />
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($latestPosts as $post)
                    <x-portal.post-card :post="$post" />
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
