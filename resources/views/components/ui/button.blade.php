@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
])

@php
    $base = 'inline-flex items-center justify-center gap-1.5 rounded-md font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-1 cursor-pointer disabled:opacity-50 whitespace-nowrap';
    $variants = [
        'primary' => 'bg-brand-900 text-white hover:bg-brand-800 focus-visible:ring-brand-600',
        'secondary' => 'bg-white text-ink-900 border border-slate-300 hover:bg-slate-50 focus-visible:ring-slate-400',
        'danger' => 'bg-rose-600 text-white hover:bg-rose-700 focus-visible:ring-rose-500',
        'success' => 'bg-emerald-600 text-white hover:bg-emerald-700 focus-visible:ring-emerald-500',
        'ghost' => 'text-ink-600 hover:bg-slate-100 hover:text-ink-900 focus-visible:ring-slate-300',
    ];
    $sizes = [
        'xs' => 'h-7 px-2.5 text-xs',
        'sm' => 'h-8 px-3 text-xs',
        'md' => 'h-9 px-3.5 text-sm',
        'lg' => 'h-10 px-5 text-sm font-semibold',
    ];
    $classes = $base.' '.($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
