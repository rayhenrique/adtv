@props([
    'icon' => 'folder',
    'title',
    'description' => null,
    'actionLabel' => null,
    'actionHref' => null,
])

<div class="flex flex-col items-center justify-center px-6 py-12 text-center">
    <span class="flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-500">
        <x-ui.icon :name="$icon" class="h-5 w-5" />
    </span>
    <p class="mt-3 text-sm font-semibold text-ink-900">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-sm text-xs text-ink-600">{{ $description }}</p>
    @endif
    @if ($actionLabel && $actionHref)
        <div class="mt-4">
            <x-ui.button size="sm" :href="$actionHref">
                <x-ui.icon name="plus" class="h-3.5 w-3.5" />
                <span>{{ $actionLabel }}</span>
            </x-ui.button>
        </div>
    @endif
</div>
