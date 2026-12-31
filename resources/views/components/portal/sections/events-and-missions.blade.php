@props([
    'upcomingEvents',
    'missions',
])

@if ($upcomingEvents->isNotEmpty() || $missions->isNotEmpty())
    <section data-reveal class="grid grid-cols-1 gap-8 lg:grid-cols-12">
        {{-- Esquerda (5 cols): Próximos Eventos com badge quadrado DIA/MÊS --}}
        @if ($upcomingEvents->isNotEmpty())
            <div class="{{ $missions->isNotEmpty() ? 'lg:col-span-5' : 'lg:col-span-12' }}">
                <x-portal.section-heading title="Próximos Eventos" :href="route('portal.events.index')" />

                <div data-stagger-group class="divide-y divide-slate-200 border-b border-slate-200">
                    @foreach ($upcomingEvents as $event)
                        @php
                            $months = [1=>'JAN',2=>'FEV',3=>'MAR',4=>'ABR',5=>'MAI',6=>'JUN',7=>'JUL',8=>'AGO',9=>'SET',10=>'OUT',11=>'NOV',12=>'DEZ'];
                            $monthAbbr = $months[(int) $event->starts_at->format('n')] ?? '';
                        @endphp
                        <a data-stagger-item href="{{ route('portal.events.show', $event->slug) }}" class="group flex items-start gap-3.5 py-3.5 first:pt-1 hover:bg-surface-subtle/70 transition-colors rounded-md px-1 -mx-1">
                            <div class="flex h-[52px] w-[52px] shrink-0 flex-col items-center justify-center rounded-md bg-brand-900 text-white">
                                <span class="font-display text-lg font-extrabold leading-none">{{ $event->starts_at->format('d') }}</span>
                                <span class="mt-0.5 text-[10px] font-bold uppercase tracking-wider text-gold-500">{{ $monthAbbr }}</span>
                            </div>

                            <div class="min-w-0 flex-1">
                                <h3 class="font-display text-sm font-bold leading-snug text-ink-900 group-hover:text-brand-800 transition-colors line-clamp-1">
                                    {{ $event->title }}
                                </h3>
                                <p class="mt-0.5 text-xs font-medium text-brand-800">
                                    {{ $event->starts_at->format('H:i') }}
                                    @if ($event->congregation)
                                        &middot; {{ $event->congregation->name }}
                                    @elseif ($event->location_name)
                                        &middot; {{ $event->location_name }}
                                    @endif
                                </p>
                                @if ($event->excerpt)
                                    <p class="mt-1 text-xs text-ink-600 line-clamp-2">{{ $event->excerpt }}</p>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Direita (7 cols): Missões (2 cards editoriais) --}}
        @if ($missions->isNotEmpty())
            <div class="{{ $upcomingEvents->isNotEmpty() ? 'lg:col-span-7' : 'lg:col-span-12' }}">
                <x-portal.section-heading title="Missões" :href="route('portal.missions.index')" />

                <div data-stagger-group class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    @foreach ($missions as $mission)
                        <article data-stagger-item class="group flex flex-col overflow-hidden rounded-lg border border-slate-200 bg-white">
                            <a href="{{ route('portal.missions.show', $mission->slug) }}" class="block aspect-[16/10] w-full overflow-hidden bg-surface-subtle">
                                @if ($mission->cover_image_path)
                                    <img
                                        src="{{ asset('storage/'.$mission->cover_image_path) }}"
                                        alt="{{ $mission->title }}"
                                        loading="lazy"
                                        class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
                                    >
                                @else
                                    <div class="flex h-full w-full items-center justify-center bg-brand-900/5 font-display text-xs font-bold uppercase text-brand-900/60">
                                        Missões
                                    </div>
                                @endif
                            </a>
                            <div class="flex flex-1 flex-col justify-between p-4">
                                <div>
                                    <h3 class="font-display text-[15px] font-bold leading-snug text-ink-900 group-hover:text-brand-800 line-clamp-2">
                                        <a href="{{ route('portal.missions.show', $mission->slug) }}">{{ $mission->title }}</a>
                                    </h3>
                                    @if ($mission->excerpt)
                                        <p class="mt-2 text-[13px] leading-relaxed text-ink-600 line-clamp-3">{{ $mission->excerpt }}</p>
                                    @endif
                                </div>
                                <div class="mt-4">
                                    <a href="{{ route('portal.missions.show', $mission->slug) }}" class="inline-flex h-8 items-center rounded-md bg-brand-900 px-3.5 text-xs font-semibold text-white hover:bg-brand-800 transition-colors">
                                        Saiba mais
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        @endif
    </section>
@endif
