@props(['padding' => 'p-4 sm:p-5'])

<div {{ $attributes->merge(['class' => 'rounded-card border border-line bg-white '.$padding]) }}>
    {{ $slot }}
</div>
