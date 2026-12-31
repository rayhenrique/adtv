@props([
    'variant' => 'header',
    'logoClass' => null,
])

@php
    $hasLogoFile = file_exists(public_path('images/logo.png'));
@endphp

@if ($variant === 'footer')
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-3']) }}>
        @if ($hasLogoFile)
            <span class="inline-flex items-center justify-center bg-white/95 rounded-md px-2 py-1.5 shadow-xs shrink-0">
                <img
                    src="{{ asset('images/logo.png') }}"
                    alt="AD Teotônio Vilela"
                    class="{{ $logoClass ?? 'h-10 w-auto object-contain' }}"
                >
            </span>
        @else
            <span class="relative flex h-11 w-12 shrink-0 items-center justify-center rounded-md border border-white/25 bg-white/5 font-display text-sm font-extrabold tracking-tight text-white">
                ADTV
                <span class="absolute inset-x-1.5 bottom-0 h-[2px] rounded-full bg-gold-500"></span>
            </span>
        @endif
        <span class="h-9 w-px bg-gold-500/70 shrink-0" aria-hidden="true"></span>
        <span class="leading-tight">
            <span class="block text-[9.5px] font-semibold uppercase tracking-[0.14em] text-slate-300">Igreja Evangélica</span>
            <span class="block font-display text-sm font-extrabold tracking-tight text-white">ASSEMBLEIA DE DEUS</span>
            <span class="block text-[11px] font-medium text-slate-300">Teotônio Vilela &middot; AL</span>
        </span>
    </span>
@elseif ($variant === 'admin')
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
        @if ($hasLogoFile)
            <img
                src="{{ asset('images/logo.png') }}"
                alt="AD Teotônio Vilela"
                class="{{ $logoClass ?? 'h-9 w-auto object-contain shrink-0' }}"
            >
        @else
            <span class="relative flex h-8 w-11 shrink-0 items-center justify-center rounded-md border border-slate-300 bg-white font-display text-xs font-extrabold tracking-tight text-brand-900">
                ADTV
                <span class="absolute inset-x-1.5 bottom-0 h-[2px] rounded-full bg-gold-500"></span>
            </span>
        @endif
        <span class="h-5 w-px bg-gold-500/70 shrink-0" aria-hidden="true"></span>
        <span class="leading-none">
            <span class="block font-display text-xs font-bold text-ink-900">AD Teotônio Vilela</span>
            <span class="mt-0.5 block text-[10px] font-semibold uppercase tracking-wider text-ink-400">CMS Editorial</span>
        </span>
    </span>
@else
    {{-- Variante padrão: Header Público --}}
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-3']) }}>
        @if ($hasLogoFile)
            <img
                src="{{ asset('images/logo.png') }}"
                alt="AD Teotônio Vilela"
                class="{{ $logoClass ?? 'h-11 sm:h-12 w-auto object-contain shrink-0' }}"
            >
        @else
            <span class="relative flex h-11 w-12 shrink-0 items-center justify-center rounded-md border border-brand-900/20 bg-surface font-display text-sm font-extrabold tracking-tight text-brand-900">
                ADTV
                <span class="absolute inset-x-1.5 bottom-0 h-[2px] rounded-full bg-gold-500"></span>
            </span>
        @endif
        <span class="h-9 w-px bg-gold-500/75 shrink-0" aria-hidden="true"></span>
        <span class="leading-tight">
            <span class="block text-[10px] font-semibold uppercase tracking-[0.14em] text-ink-600">Igreja Evangélica</span>
            <span class="block font-display text-sm sm:text-base font-extrabold tracking-tight text-brand-900 leading-none mt-0.5">ASSEMBLEIA DE DEUS</span>
            <span class="block text-[11px] font-medium text-ink-600 mt-0.5">Teotônio Vilela &middot; AL</span>
        </span>
    </span>
@endif
