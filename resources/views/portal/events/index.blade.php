@extends('layouts.portal')

@section('title', 'Agenda de Eventos — '.($siteSettings['site_name'] ?? 'AD Teotônio Vilela'))

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 py-8 space-y-10">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 border-b border-slate-200 pb-5">
        <div>
            <h1 class="font-display text-2xl sm:text-3xl font-extrabold tracking-tight text-ink-900">Eventos &amp; Programações</h1>
            <p class="mt-1 text-sm text-ink-600">Agenda oficial do Templo Sede e das congregações em Teotônio Vilela.</p>
        </div>

        <form method="GET" action="{{ route('portal.events.index') }}">
            <select name="congregacao" onchange="this.form.submit()" class="form-select-clean h-9 rounded-md border border-slate-300 bg-white px-3 text-sm text-ink-900">
                <option value="">Todas as congregações</option>
                @foreach ($congregations as $cong)
                    <option value="{{ $cong->slug }}" @selected($selectedCongregation?->id === $cong->id)>{{ $cong->name }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <section>
        <x-portal.section-heading title="Próximos Eventos" accent="gold" />
        @if ($upcomingEvents->isNotEmpty())
            <div data-stagger-group class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($upcomingEvents as $event)
                    @php
                        $months = [1=>'JAN',2=>'FEV',3=>'MAR',4=>'ABR',5=>'MAI',6=>'JUN',7=>'JUL',8=>'AGO',9=>'SET',10=>'OUT',11=>'NOV',12=>'DEZ'];
                        $monthAbbr = $months[(int) $event->starts_at->format('n')] ?? '';
                    @endphp
                    <a data-stagger-item href="{{ route('portal.events.show', $event->slug) }}" class="group flex items-start gap-4 rounded-lg border border-slate-200 bg-white p-4 hover:border-brand-900/40 transition-colors">
                        <div class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-md bg-brand-900 text-white">
                            <span class="font-display text-lg font-extrabold leading-none">{{ $event->starts_at->format('d') }}</span>
                            <span class="mt-0.5 text-[10px] font-bold uppercase tracking-wider text-gold-500">{{ $monthAbbr }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="font-display text-[15px] font-bold text-ink-900 group-hover:text-brand-800">{{ $event->title }}</h3>
                            <p class="mt-0.5 text-xs font-medium text-brand-800">
                                {{ $event->starts_at->format('d/m/Y \à\s H:i') }}
                                @if ($event->congregation) &middot; {{ $event->congregation->name }} @elseif ($event->location_name) &middot; {{ $event->location_name }} @endif
                            </p>
                            @if ($event->excerpt)
                                <p class="mt-1.5 text-xs text-ink-600 line-clamp-2">{{ $event->excerpt }}</p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
            <div class="mt-6">{{ $upcomingEvents->links() }}</div>
        @else
            <div class="rounded-lg border border-slate-200 bg-surface-subtle p-8 text-center text-sm text-ink-600">
                Nenhum evento futuro programado no momento.
            </div>
        @endif
    </section>

    @if ($pastEvents->isNotEmpty())
        <section>
            <x-portal.section-heading title="Eventos Realizados" />
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($pastEvents as $event)
                    <a href="{{ route('portal.events.show', $event->slug) }}" class="rounded-lg border border-slate-200 bg-white p-4 hover:border-slate-300 transition-colors">
                        <p class="text-xs font-semibold text-ink-400">{{ $event->starts_at->format('d/m/Y') }}</p>
                        <h3 class="mt-1 font-display text-sm font-bold text-ink-900">{{ $event->title }}</h3>
                        @if ($event->congregation)
                            <p class="mt-1 text-xs text-ink-600">{{ $event->congregation->name }}</p>
                        @endif
                    </a>
                @endforeach
            </div>
            <div class="mt-6">{{ $pastEvents->links() }}</div>
        </section>
    @endif
</div>
@endsection
