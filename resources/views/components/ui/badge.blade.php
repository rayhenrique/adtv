@props([
    'color' => 'slate',
])

@php
    $colors = [
        'gray' => 'bg-[#F1F5F9] text-[#475569] border-[#CBD5E1]',
        'slate' => 'bg-[#F8FAFC] text-[#64748B] border-[#E2E8F0]',
        'amber' => 'bg-[#FFFBEB] text-[#B45309] border-[#FDE68A]',
        'emerald' => 'bg-[#ECFDF5] text-[#047857] border-[#A7F3D0]',
        'rose' => 'bg-[#FEF2F2] text-[#B91C1C] border-[#FECACA]',
        'blue' => 'bg-brand-50 text-brand-900 border-brand-900/15',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-semibold '.($colors[$color] ?? $colors['slate'])]) }}>
    {{ $slot }}
</span>
