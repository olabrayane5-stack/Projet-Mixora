@props(['type' => 'success', 'message' => ''])

@php
    $styles = [
        'success' => ['border-[#bfe3d6]', 'bg-[#e2f3ec]', 'text-emerald-brand', 'check'],
        'error' => ['border-[#ecc9c1]', 'bg-[#f6e7e4]', 'text-[#a4462f]', 'close'],
        'info' => ['border-[#c5d8ec]', 'bg-[#e3ecf6]', 'text-[#2f5d8a]', 'clock'],
    ];
    [$border, $bg, $text, $icon] = $styles[$type] ?? $styles['success'];
@endphp

<div
    x-data="{ show: true }"
    x-init="setTimeout(() => show = false, 5000)"
    x-show="show"
    x-transition:enter="transition ease-out duration.200ms"
    x-transition:enter-start="-translate-y-2 opacity-0"
    x-transition:enter-end="translate-y-0 opacity-100"
    x-transition:leave="transition ease-in duration.150ms"
    x-transition:leave-start="translate-y-0 opacity-100"
    x-transition:leave-end="-translate-y-2 opacity-0"
    class="pointer-events-auto flex items-start gap-3 rounded-[12px] border {{ $border }} {{ $bg }} px-4 py-3 text-sm shadow-soft"
    role="{{ $type === 'error' ? 'alert' : 'status' }}"
>
    <span class="mt-0.5 flex h-6 w-6 flex-none items-center justify-center rounded-full bg-white/70 {{ $text }}">
        <x-icon :name="$icon" class="h-3.5 w-3.5" />
    </span>

    <p class="flex-1 {{ $text }}">{{ $message }}</p>

    <button type="button" class="flex-none rounded-[6px] p-1 {{ $text }} hover:bg-white/60" x-on:click="show = false" aria-label="Fermer la notification">
        <x-icon name="close" class="h-3.5 w-3.5" />
    </button>
</div>
