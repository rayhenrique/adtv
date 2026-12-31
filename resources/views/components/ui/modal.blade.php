@props([
    'title' => 'Confirmar ação',
])

<div
    x-cloak
    x-show="open"
    x-transition.opacity
    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"
    role="dialog"
    aria-modal="true"
>
    <div @click.away="open = false" class="w-full max-w-md rounded-lg border border-slate-200 bg-white p-6 shadow-lg">
        <h3 class="font-display text-base font-bold text-ink-900">{{ $title }}</h3>
        <div class="mt-2 text-sm text-ink-600">
            {{ $slot }}
        </div>
    </div>
</div>
