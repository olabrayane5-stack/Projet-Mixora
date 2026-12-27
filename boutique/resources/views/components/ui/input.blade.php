@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'required' => false,
])

@php
    $id = 'field-'.str_replace(['[', ']', '.'], '-', $name);
    $hasError = $errors->has($name);
    $isPassword = $type === 'password';
    $inputClass = 'form-input '.($isPassword ? 'pr-12 ' : '').($hasError ? 'border-[#c65b45]' : '');
@endphp

<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $id }}" class="form-label">
            {{ $label }}
            @if ($required)
                <span class="text-[#a4462f]" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    @if ($isPassword)
        <div class="relative" x-data="{ show: false }">
            <input
                id="{{ $id }}"
                name="{{ $name }}"
                type="password"
                value="{{ old($name, $value) }}"
                @if ($required) required @endif
                x-bind:type="show ? 'text' : 'password'"
                {{ $attributes->except('class')->merge(['class' => $inputClass]) }}
            >
            <button
                type="button"
                x-cloak
                x-on:click="show = !show"
                x-bind:aria-label="show ? 'Masquer le mot de passe' : 'Afficher le mot de passe'"
                x-bind:aria-pressed="show"
                aria-label="Afficher le mot de passe"
                aria-pressed="false"
                class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-[10px] text-muted transition-colors hover:text-emerald-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-brand/40"
            >
                <x-icon name="eye" class="h-5 w-5" x-show="!show" />
                <x-icon name="eye-off" class="h-5 w-5" x-show="show" x-cloak />
            </button>
        </div>
    @else
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ old($name, $value) }}"
            @if ($required) required @endif
            {{ $attributes->except('class')->merge(['class' => $inputClass]) }}
        >
    @endif

    @if ($hint)
        <p class="mt-1 text-xs text-muted">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="form-error">{{ $message }}</p>
    @enderror
</div>
