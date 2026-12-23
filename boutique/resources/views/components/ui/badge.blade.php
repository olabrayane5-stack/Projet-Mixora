@props(['color' => 'gold'])

@php
    $colors = [
        'gold' => 'bg-gold-soft text-[#7a6114]',
        'emerald' => 'bg-[#e2f3ec] text-emerald-brand',
        'red' => 'bg-[#f6e7e4] text-[#a4462f]',
        'blue' => 'bg-[#e3ecf6] text-[#2f5d8a]',
        'gray' => 'bg-[#efece3] text-muted',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-bold whitespace-nowrap '.($colors[$color] ?? $colors['gold'])]) }}>
    {{ $slot }}
</span>
