@props([
    'title',
    'href' => null,
    'linkLabel' => 'Ver mais',
    'accent' => 'brand',
])

<div class="mb-4 flex items-end justify-between border-b border-slate-200 pb-2.5">
    <div class="relative pb-0.5">
        <h2 class="font-display text-base sm:text-lg font-extrabold uppercase tracking-[0.04em] text-ink-900">
            {{ $title }}
        </h2>
        <span class="absolute -bottom-[11px] left-0 h-[2px] w-12 {{ $accent === 'gold' ? 'bg-gold-500' : 'bg-brand-900' }}" aria-hidden="true"></span>
    </div>
    @if ($href)
        <a href="{{ $href }}" class="inline-flex items-center gap-0.5 text-xs font-semibold text-ink-600 hover:text-brand-900 transition-colors">
            <span>{{ $linkLabel }}</span>
            <x-ui.icon name="chevron-right" class="h-3.5 w-3.5" />
        </a>
    @endif
</div>
