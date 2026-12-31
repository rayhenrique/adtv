@extends('layouts.portal')

@section('title', 'Congregações — '.($siteSettings['site_name'] ?? 'AD Teotônio Vilela'))

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 py-8">
    <div class="mb-6 flex flex-col md:flex-row md:items-end md:justify-between gap-4 border-b border-slate-200 pb-5">
        <div>
            <h1 class="font-display text-2xl sm:text-3xl font-extrabold tracking-tight text-ink-900">Congregações em Teotônio Vilela</h1>
            <p class="mt-1 text-sm text-ink-600">Localize o templo mais próximo do seu bairro ou povoado.</p>
        </div>

        <form method="GET" action="{{ route('portal.congregations.index') }}" class="flex flex-wrap gap-2">
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Buscar congregação ou endereço..."
                class="h-9 rounded-md border border-slate-300 bg-white px-3 text-sm text-ink-900 focus:border-brand-600 focus:outline-none"
            >
            <select name="bairro" class="form-select-clean h-9 rounded-md border border-slate-300 bg-white px-3 text-sm text-ink-900">
                <option value="">Todos os bairros</option>
                @foreach ($neighborhoods as $nb)
                    <option value="{{ $nb }}" @selected($selectedNeighborhood === $nb)>{{ $nb }}</option>
                @endforeach
            </select>
            <x-ui.button type="submit">Filtrar</x-ui.button>
        </form>
    </div>

    @if ($congregations->isNotEmpty())
        <div data-stagger-group class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($congregations as $congregation)
                <article data-stagger-item class="group flex flex-col overflow-hidden rounded-lg border border-slate-200 bg-white">
                    <a href="{{ route('portal.congregations.show', $congregation->slug) }}" class="block aspect-[16/10] bg-surface-subtle overflow-hidden">
                        @if ($congregation->photo_path)
                            <img src="{{ asset('storage/'.$congregation->photo_path) }}" alt="{{ $congregation->name }}" loading="lazy" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
                        @else
                            <div class="flex h-full w-full items-center justify-center bg-brand-900/5 font-display text-xs font-bold uppercase text-brand-900/60">
                                {{ $congregation->is_headquarters ? 'Templo Sede' : 'Congregação' }}
                            </div>
                        @endif
                    </a>
                    <div class="p-4 flex-1 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-semibold text-brand-800">{{ $congregation->neighborhood }}</span>
                                @if ($congregation->is_headquarters)
                                    <x-ui.badge color="blue">Sede</x-ui.badge>
                                @endif
                            </div>
                            <h2 class="mt-1 font-display text-base font-bold text-ink-900">
                                <a href="{{ route('portal.congregations.show', $congregation->slug) }}" class="hover:text-brand-800">
                                    {{ $congregation->name }}
                                </a>
                            </h2>
                            <p class="mt-1 text-xs text-ink-600">{{ $congregation->address }}</p>
                            @if ($congregation->pastor_name)
                                <p class="mt-2 text-xs font-medium text-ink-900">Dirigente: {{ $congregation->pastor_name }}</p>
                            @endif
                        </div>

                        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                            <a href="{{ route('portal.congregations.show', $congregation->slug) }}" class="inline-flex items-center gap-1 font-semibold text-brand-900 hover:text-brand-600">
                                <span>Ver detalhes</span>
                                <x-ui.icon name="arrow-right" class="h-3.5 w-3.5" />
                            </a>
                            @if ($congregation->maps_url)
                                <a href="{{ $congregation->maps_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-ink-600 hover:text-brand-900">
                                    <x-ui.icon name="map-pin" class="h-3.5 w-3.5" />
                                    <span>Mapa</span>
                                </a>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-8">{{ $congregations->links() }}</div>
    @else
        <div class="rounded-lg border border-slate-200 bg-surface-subtle p-10 text-center text-sm text-ink-600">
            Nenhuma congregação encontrada para o filtro informado.
        </div>
    @endif
</div>
@endsection
