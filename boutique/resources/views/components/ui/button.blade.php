@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'button'])

@php
    $variants = [
        'primary' => 'bg-emerald-brand text-white hover:bg-emerald-deep',
        'gold' => 'bg-gold text-[#2b2408] hover:bg-[#b18f20]',
        'outline' => 'border border-emerald-brand text-emerald-brand bg-white hover:bg-[#e2f3ec]',
        'whatsapp' => 'bg-[#e2f3ec] text-emerald-brand hover:bg-[#d2eade]',
        'ghost' => 'border border-line text-ink bg-white hover:bg-cream',
        'danger' => 'border border-[#c65b45] text-[#c65b45] bg-white hover:bg-[#f6e7e4]',
        'white' => 'bg-white text-emerald-brand hover:bg-cream',
        'white-outline' => 'border border-white/50 text-white hover:bg-white/10',
    ];

    $sizes = [
        'sm' => 'px-3 py-1.5 text-xs min-h-[44px] sm:min-h-[36px]',
        'md' => 'px-4 py-2.5 text-sm min-h-[44px]',
        'lg' => 'px-5 py-3 text-[15px] min-h-[48px]',
    ];

    $classes = 'inline-flex items-center justify-center gap-2 rounded-[10px] font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-brand/50 disabled:cursor-not-allowed disabled:opacity-50 '
        .($variants[$variant] ?? $variants['primary']).' '
        .($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
