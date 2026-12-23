@props(['step' => 1])

@php
    $steps = [
        1 => '1. Infos',
        2 => '2. Paiement',
        3 => '3. Fin',
    ];
@endphp

<ol {{ $attributes->merge(['class' => 'flex gap-1.5']) }} aria-label="Étapes de la commande">
    @foreach ($steps as $number => $label)
        @php
            $state = $number === $step ? 'current' : ($number < $step ? 'done' : 'todo');
        @endphp
        <li
            class="flex-1 rounded-[8px] px-2 py-1.5 text-center text-[11px] font-semibold sm:text-xs {{ $state === 'current' ? 'bg-emerald-brand text-white' : ($state === 'done' ? 'bg-[#cfe6dd] text-emerald-deep' : 'bg-[#efece3] text-muted') }}"
            @if ($state === 'current') aria-current="step" @endif
        >
            {{ $label }}
        </li>
    @endforeach
</ol>
