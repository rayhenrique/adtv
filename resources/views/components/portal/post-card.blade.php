@props([
    'post',
    'routeName' => 'portal.news.show',
])

<article data-stagger-item class="group flex flex-col border-b border-slate-200/80 pb-4 sm:border sm:border-slate-200 sm:rounded-lg sm:p-0 sm:overflow-hidden bg-surface">
    <a href="{{ route($routeName, $post->slug) }}" class="block aspect-[16/10] w-full overflow-hidden rounded-md sm:rounded-none bg-surface-subtle">
        @if ($post->cover_image_path)
            <img
                src="{{ asset('storage/'.$post->cover_image_path) }}"
                alt="{{ $post->title }}"
                loading="lazy"
                class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
            >
        @else
            <div class="flex h-full w-full items-center justify-center bg-brand-900/5 font-display text-xs font-bold uppercase tracking-wider text-brand-900/60">
                AD Teotônio Vilela
            </div>
        @endif
    </a>

    <div class="flex flex-1 flex-col pt-3 sm:p-4">
        <div class="flex items-center gap-2 text-[11px] text-ink-400">
            @if ($post->category)
                <span class="font-semibold uppercase tracking-wide text-brand-800">{{ $post->category->name }}</span>
                <span aria-hidden="true">&middot;</span>
            @endif
            <time datetime="{{ $post->published_at?->toIso8601String() }}">
                {{ $post->published_at?->format('d/m/Y') }}
            </time>
        </div>

        <h3 class="mt-1.5 font-display text-[15px] font-bold leading-snug text-ink-900 group-hover:text-brand-800 transition-colors line-clamp-2">
            <a href="{{ route($routeName, $post->slug) }}">
                {{ $post->title }}
            </a>
        </h3>

        @if ($post->excerpt)
            <p class="mt-1.5 text-[13px] leading-relaxed text-ink-600 line-clamp-2">{{ $post->excerpt }}</p>
        @endif
    </div>
</article>
