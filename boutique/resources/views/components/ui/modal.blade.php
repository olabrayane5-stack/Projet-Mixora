@props(['name', 'title' => null, 'maxWidth' => 'max-w-md'])

{{--
    Modale réutilisable, pilotée par événements Alpine :
    - ouvrir : $dispatch('open-modal', 'nom-de-la-modale')
    - fermer : Échap, clic sur le fond, bouton croix, ou $dispatch('close-modal', 'nom-de-la-modale')
--}}
<div
    x-data="{ open: false }"
    x-on:open-modal.window="if ($event.detail === '{{ $name }}') open = true"
    x-on:close-modal.window="if ($event.detail === '{{ $name }}') open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center"
    role="dialog"
    aria-modal="true"
    @if ($title) aria-label="{{ $title }}" @endif
>
    <div
        x-show="open"
        x-transition.opacity.duration.150ms
        class="absolute inset-0 bg-ink/50"
        x-on:click="open = false"
    ></div>

    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="translate-y-2 opacity-0 sm:scale-95"
        x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="translate-y-0 opacity-100 sm:scale-100"
        x-transition:leave-end="translate-y-2 opacity-0 sm:scale-95"
        class="relative w-full {{ $maxWidth }} rounded-card border border-line bg-white p-5 shadow-soft"
    >
        <div class="flex items-start justify-between gap-4">
            @if ($title)
                <h2 class="font-serif text-lg text-ink">{{ $title }}</h2>
            @else
                <span></span>
            @endif

            <button
                type="button"
                class="inline-flex h-11 w-11 flex-none items-center justify-center rounded-[8px] text-muted hover:bg-cream hover:text-ink"
                x-on:click="open = false"
                aria-label="Fermer"
            >
                <x-icon name="close" class="h-4 w-4" />
            </button>
        </div>

        <div class="mt-3 text-sm text-muted">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="mt-5 flex flex-wrap justify-end gap-2">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
