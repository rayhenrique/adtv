@props([
    'heroBanners',
    'heroPosts',
])

@php
    $heroSlides = collect();

    foreach ($heroBanners as $banner) {
        $heroSlides->push([
            'tag' => 'Destaque',
            'title' => $banner->title,
            'subtitle' => $banner->subtitle,
            'image' => asset('storage/'.$banner->image_path),
            'url' => $banner->link_url,
            'new_tab' => (bool) $banner->open_in_new_tab,
        ]);
    }

    foreach ($heroPosts as $heroPost) {
        $routeName = match ($heroPost->type->value) {
            'article' => 'portal.articles.show',
            'mission' => 'portal.missions.show',
            'bible_lesson' => 'portal.bible-lessons.show',
            default => 'portal.news.show',
        };
        $heroSlides->push([
            'tag' => $heroPost->category?->name ?? $heroPost->type->label(),
            'title' => $heroPost->title,
            'subtitle' => $heroPost->excerpt,
            'image' => $heroPost->cover_image_path ? asset('storage/'.$heroPost->cover_image_path) : null,
            'url' => route($routeName, $heroPost->slug),
            'new_tab' => false,
        ]);
    }
@endphp

@if ($heroSlides->isNotEmpty())
    <section
        data-gsap="hero"
        x-data="{
            active: 0,
            total: {{ $heroSlides->count() }},
            timer: null,
            touchStartX: 0,
            go(index) {
                this.active = (index + this.total) % this.total;
                this.$el.dispatchEvent(new CustomEvent('hero:slide-changed', { detail: { index: this.active } }));
            },
            next() { this.go(this.active + 1); },
            prev() { this.go(this.active - 1); },
            start() { if (this.total > 1) { this.timer = setInterval(() => this.next(), 6500); } },
            stop() { if (this.timer) { clearInterval(this.timer); this.timer = null; } },
            onTouchStart(e) { this.touchStartX = e.changedTouches[0].screenX; },
            onTouchEnd(e) {
                const diff = e.changedTouches[0].screenX - this.touchStartX;
                if (Math.abs(diff) > 40) { diff < 0 ? this.next() : this.prev(); }
            }
        }"
        x-init="start()"
        @mouseenter="stop()"
        @mouseleave="start()"
        @touchstart.passive="onTouchStart($event)"
        @touchend.passive="onTouchEnd($event)"
        aria-label="Destaques principais"
        class="relative overflow-hidden rounded-lg bg-brand-950 aspect-[16/10] sm:aspect-[16/9] lg:aspect-[21/9] lg:max-h-[460px] w-full"
    >
        @foreach ($heroSlides as $index => $slide)
            <div
                data-hero-slide="{{ $index }}"
                x-show="active === {{ $index }}"
                x-transition.opacity.duration.400ms
                class="absolute inset-0"
            >
                @if ($slide['image'])
                    <img
                        data-hero-media
                        src="{{ $slide['image'] }}"
                        alt="{{ $slide['title'] }}"
                        @if ($index > 0) loading="lazy" @endif
                        class="h-full w-full object-cover"
                    >
                @else
                    <div data-hero-media class="h-full w-full bg-brand-900"></div>
                @endif

                {{-- Degradê restrito ao terço inferior --}}
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/40 to-transparent"></div>

                <div data-hero-copy class="absolute inset-x-0 bottom-0 p-4 sm:p-7 lg:p-9 text-white">
                    <div class="max-w-3xl">
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.1em] text-slate-200">
                            <span class="h-1.5 w-1.5 rounded-full bg-gold-500"></span>
                            <span>{{ $slide['tag'] }}</span>
                        </span>

                        @if ($slide['url'])
                            <a href="{{ $slide['url'] }}" @if($slide['new_tab']) target="_blank" rel="noopener noreferrer" @endif class="block mt-1.5 hover:underline decoration-gold-500/80 underline-offset-4">
                                <h1 class="font-display text-xl sm:text-3xl lg:text-[2rem] font-bold leading-tight tracking-[-0.02em]">
                                    {{ $slide['title'] }}
                                </h1>
                            </a>
                        @else
                            <h1 class="mt-1.5 font-display text-xl sm:text-3xl lg:text-[2rem] font-bold leading-tight tracking-[-0.02em]">
                                {{ $slide['title'] }}
                            </h1>
                        @endif

                        @if ($slide['subtitle'])
                            <p class="mt-1.5 hidden sm:block text-sm text-slate-200/95 line-clamp-2 max-w-2xl">
                                {{ $slide['subtitle'] }}
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach

        @if ($heroSlides->count() > 1)
            <button
                type="button"
                @click="prev()"
                aria-label="Slide anterior"
                class="hidden sm:flex absolute left-3 top-1/2 -translate-y-1/2 h-9 w-9 items-center justify-center rounded-full bg-slate-950/45 text-white hover:bg-slate-950/75 transition-colors cursor-pointer"
            >
                <x-ui.icon name="chevron-left" class="h-5 w-5" />
            </button>
            <button
                type="button"
                @click="next()"
                aria-label="Próximo slide"
                class="hidden sm:flex absolute right-3 top-1/2 -translate-y-1/2 h-9 w-9 items-center justify-center rounded-full bg-slate-950/45 text-white hover:bg-slate-950/75 transition-colors cursor-pointer"
            >
                <x-ui.icon name="chevron-right" class="h-5 w-5" />
            </button>

            <div class="absolute bottom-3 right-4 sm:inset-x-0 sm:right-auto flex justify-center gap-1.5">
                @foreach ($heroSlides as $index => $slide)
                    <button
                        type="button"
                        @click="go({{ $index }})"
                        :class="active === {{ $index }} ? 'w-6 bg-gold-500' : 'w-2 bg-white/55 hover:bg-white/80'"
                        aria-label="Ir para destaque {{ $index + 1 }}"
                        class="h-1.5 rounded-full transition-all cursor-pointer"
                    ></button>
                @endforeach
            </div>
        @endif
    </section>
@endif
