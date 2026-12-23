@props(['title', 'text' => null, 'icon' => 'box'])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-card border border-dashed border-line bg-white px-6 py-10 text-center']) }}>
    <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-gold-soft text-emerald-brand">
        <x-icon :name="$icon" class="h-6 w-6" />
    </div>

    <p class="font-serif text-lg text-ink">{{ $title }}</p>

    @if ($text)
        <p class="mt-1 max-w-sm text-sm text-muted">{{ $text }}</p>
    @endif

    @if ($slot->isNotEmpty())
        <div class="mt-4 flex flex-wrap justify-center gap-2">{{ $slot }}</div>
    @endif
</div>
