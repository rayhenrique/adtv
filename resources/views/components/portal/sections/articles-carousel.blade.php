@props([
    'articles',
])

@if ($articles->isNotEmpty())
    <section
        data-reveal
        x-data="{
            step() {
                const track = $refs.track;
                const card = track?.firstElementChild;
                if (!card) return 360;
                const gap = parseFloat(getComputedStyle(track).columnGap || getComputedStyle(track).gap || '20');
                return card.getBoundingClientRect().width + gap;
            },
            scrollLeft() { $refs.track.scrollBy({ left: -this.step(), behavior: 'smooth' }); },
            scrollRight() { $refs.track.scrollBy({ left: this.step(), behavior: 'smooth' }); }
        }"
    >
        <div class="mb-5 flex items-center justify-between border-b border-slate-200 pb-3">
            <h2 class="font-display text-2xl sm:text-[1.75rem] font-extrabold tracking-tight text-ink-900">
                Artigos<span class="text-gold-500">.</span>
            </h2>

            <div class="flex items-center gap-3">
                <a href="{{ route('portal.articles.index') }}" class="inline-flex items-center gap-0.5 text-xs font-semibold text-ink-600 hover:text-brand-900 transition-colors">
                    <span>Ver todos</span>
                    <x-ui.icon name="chevron-right" class="h-3.5 w-3.5" />
                </a>

                <div class="hidden sm:flex items-center gap-1.5">
                    <button type="button" @click="scrollLeft()" aria-label="Artigos anteriores" class="flex h-8 w-8 items-center justify-center rounded-full border border-slate-200 bg-white text-ink-600 hover:border-brand-900 hover:text-brand-900 transition-colors cursor-pointer">
                        <x-ui.icon name="chevron-left" class="h-4 w-4" />
                    </button>
                    <button type="button" @click="scrollRight()" aria-label="Próximos artigos" class="flex h-8 w-8 items-center justify-center rounded-full border border-slate-200 bg-white text-ink-600 hover:border-brand-900 hover:text-brand-900 transition-colors cursor-pointer">
                        <x-ui.icon name="chevron-right" class="h-4 w-4" />
                    </button>
                </div>
            </div>
        </div>

        <div x-ref="track" data-stagger-group class="no-scrollbar flex gap-5 overflow-x-auto pb-1 snap-x snap-mandatory">
            @foreach ($articles as $article)
                <a
                    data-stagger-item
                    href="{{ route('portal.articles.show', $article->slug) }}"
                    class="group snap-start shrink-0 w-[85%] sm:w-[calc((100%-1.25rem)/2)] lg:w-[calc((100%-2.5rem)/3)] rounded-lg border border-slate-200/90 bg-white p-5 hover:border-brand-900/35 transition-colors"
                >
                    <div class="flex items-center gap-3">
                        @if ($article->author?->photo_path)
                            <img
                                src="{{ asset('storage/'.$article->author->photo_path) }}"
                                alt="{{ $article->author->name }}"
                                loading="lazy"
                                class="h-12 w-12 shrink-0 rounded-full object-cover ring-2 ring-white shadow-xs"
                            >
                        @else
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-brand-900/10 font-display text-xs font-extrabold uppercase text-brand-900">
                                {{ mb_substr($article->author?->name ?? 'AD', 0, 2) }}
                            </span>
                        @endif
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold uppercase tracking-wide text-ink-600 truncate">
                                {{ $article->author?->name ?? 'AD Teotônio Vilela' }}
                            </p>
                            @if ($article->author?->role_title)
                                <p class="text-[11px] text-ink-400 truncate">{{ $article->author->role_title }}</p>
                            @endif
                        </div>
                    </div>

                    <h3 class="mt-3.5 font-display text-[15px] font-bold leading-snug text-ink-900 group-hover:text-brand-800 transition-colors line-clamp-2">
                        {{ $article->title }}
                    </h3>

                    <time class="mt-2.5 block text-[11px] font-medium text-ink-400" datetime="{{ $article->published_at?->toIso8601String() }}">
                        {{ $article->published_at?->format('d/m/Y') }}
                    </time>
                </a>
            @endforeach
        </div>
    </section>
@endif
