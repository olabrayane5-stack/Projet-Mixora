@props(['type' => 'info'])

@php
    $styles = [
        'success' => 'border-[#bfe3d6] bg-[#e2f3ec] text-emerald-brand',
        'error' => 'border-[#ecc9c1] bg-[#f6e7e4] text-[#a4462f]',
        'info' => 'border-[#c5d8ec] bg-[#e3ecf6] text-[#2f5d8a]',
        'warning' => 'border-[#e6d39a] bg-gold-soft text-[#7a6114]',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-[10px] border px-4 py-3 text-sm '.($styles[$type] ?? $styles['info'])]) }} role="{{ $type === 'error' ? 'alert' : 'status' }}">
    {{ $slot }}
</div>
