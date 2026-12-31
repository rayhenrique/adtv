@extends('layouts.portal')

@section('title', 'Busca: '.$query.' — '.($siteSettings['site_name'] ?? 'AD Teotônio Vilela'))

@section('content')
<div class="mx-auto max-w-5xl px-4 sm:px-6 py-8 space-y-8">
    <div class="rounded-lg border border-slate-200 bg-surface-subtle p-5">
        <h1 class="font-display text-xl font-extrabold text-ink-900">Busca no Portal</h1>
        <form action="{{ route('portal.search') }}" method="GET" class="mt-3 flex gap-2">
            <input
                type="search"
                name="q"
                value="{{ $query }}"
                placeholder="Digite o que deseja procurar..."
                class="h-10 flex-1 rounded-md border border-slate-300 bg-white px-3.5 text-sm text-ink-900 focus:border-brand-600 focus:outline-none"
            >
            <x-ui.button type="submit" size="lg">
                <x-ui.icon name="search" class="h-4 w-4" />
                <span>Pesquisar</span>
            </x-ui.button>
        </form>
    </div>

    @if (mb_strlen($query) < 2)
        <p class="text-sm text-ink-600">Digite pelo menos 2 caracteres para realizar a busca.</p>
    @else
        @php($total = $posts->count() + $congregations->count() + $events->count() + $pages->count())
        <p class="text-sm text-ink-600">
            Encontrado(s) <strong class="text-ink-900">{{ $total }}</strong> resultado(s) para <strong class="text-ink-900">"{{ $query }}"</strong>.
        </p>

        @if ($posts->isNotEmpty())
            <section>
                <x-portal.section-heading :title="'Publicações ('.$posts->count().')'" />
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                    @foreach ($posts as $post)
                        @php($r = match($post->type->value) { 'article' => 'portal.articles.show', 'mission' => 'portal.missions.show', 'bible_lesson' => 'portal.bible-lessons.show', default => 'portal.news.show' })
                        <x-portal.post-card :post="$post" :route-name="$r" />
                    @endforeach
                </div>
            </section>
        @endif

        @if ($congregations->isNotEmpty())
            <section>
                <x-portal.section-heading :title="'Congregações ('.$congregations->count().')'" />
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach ($congregations as $cong)
                        <a href="{{ route('portal.congregations.show', $cong->slug) }}" class="rounded-lg border border-slate-200 bg-white p-4 hover:border-brand-900/40 transition-colors">
                            <p class="text-xs font-semibold text-brand-800">{{ $cong->neighborhood }}</p>
                            <h3 class="font-display font-bold text-ink-900">{{ $cong->name }}</h3>
                            <p class="text-xs text-ink-600">{{ $cong->address }}</p>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($events->isNotEmpty())
            <section>
                <x-portal.section-heading :title="'Eventos ('.$events->count().')'" />
                <div class="space-y-3">
                    @foreach ($events as $event)
                        <a href="{{ route('portal.events.show', $event->slug) }}" class="block rounded-lg border border-slate-200 bg-white p-4 hover:border-brand-900/40 transition-colors">
                            <p class="text-xs font-bold text-brand-900">{{ $event->starts_at->format('d/m/Y H:i') }}</p>
                            <h3 class="font-display font-bold text-ink-900">{{ $event->title }}</h3>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($pages->isNotEmpty())
            <section>
                <x-portal.section-heading :title="'Páginas Institucionais ('.$pages->count().')'" />
                <div class="space-y-3">
                    @foreach ($pages as $p)
                        <a href="{{ route('portal.pages.show', $p->slug) }}" class="block rounded-lg border border-slate-200 bg-white p-4 hover:border-brand-900/40 transition-colors">
                            <h3 class="font-display font-bold text-ink-900">{{ $p->title }}</h3>
                            @if ($p->subtitle)
                                <p class="text-xs text-ink-600">{{ $p->subtitle }}</p>
                            @endif
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    @endif
</div>
@endsection
