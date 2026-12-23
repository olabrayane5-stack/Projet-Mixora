@extends('layouts.client')

@section('title', 'Mon compte | '.$store['name'])
@section('meta_description', 'Votre espace MIXORA : commandes, adresses et informations personnelles.')

@php
    $firstName = \Illuminate\Support\Str::before($user->name, ' ');
    $fcfa = fn (int|float $amount) => \App\Support\Format::fcfa($amount);
    $menuRow = 'flex w-full items-center justify-between gap-3 border-b border-line px-4 py-3.5 text-left text-sm text-ink last:border-0 hover:bg-cream';
@endphp

@section('content')
    <div class="mx-auto max-w-xl px-4">
        <h1 class="mt-5 font-serif text-2xl text-ink sm:text-3xl">Bonjour, {{ $firstName }} !</h1>
        <p class="mt-0.5 text-sm text-muted">
            {{ $user->email }}
            @if ($user->phone)
                · {{ \App\Support\Format::phoneDisplay($user->phone) }}
            @endif
        </p>

        {{-- Menu (maquette 10) --}}
        <div class="mt-4 overflow-hidden rounded-card border border-line bg-white">
            <a href="{{ route('account.orders') }}" class="{{ $menuRow }}">
                <span class="inline-flex items-center gap-2.5">
                    <x-icon name="orders" class="h-4 w-4 text-emerald-brand" />
                    Mes commandes
                </span>
                <span class="flex items-center gap-2 text-muted">
                    <span class="rounded-full bg-cream px-2 py-0.5 text-[11px] font-semibold">{{ $ordersCount }}</span>
                    <x-icon name="chevron-right" class="h-4 w-4" />
                </span>
            </a>

            <a href="{{ route('account.addresses.index') }}" class="{{ $menuRow }}">
                <span class="inline-flex items-center gap-2.5">
                    <x-icon name="pin" class="h-4 w-4 text-emerald-brand" />
                    Mes adresses
                </span>
                <span class="flex items-center gap-2 text-muted">
                    <span class="rounded-full bg-cream px-2 py-0.5 text-[11px] font-semibold">{{ $addressesCount }}</span>
                    <x-icon name="chevron-right" class="h-4 w-4" />
                </span>
            </a>

            <a href="{{ route('account.info.edit') }}" class="{{ $menuRow }}">
                <span class="inline-flex items-center gap-2.5">
                    <x-icon name="user" class="h-4 w-4 text-emerald-brand" />
                    Mes informations
                </span>
                <x-icon name="chevron-right" class="h-4 w-4 text-muted" />
            </a>

            <form method="POST" action="{{ route('account.logout') }}">
                @csrf
                <button type="submit" class="{{ $menuRow }}">
                    <span class="inline-flex items-center gap-2.5">
                        <x-icon name="logout" class="h-4 w-4 text-emerald-brand" />
                        Se déconnecter
                    </span>
                    <x-icon name="chevron-right" class="h-4 w-4 text-muted" />
                </button>
            </form>
        </div>

        {{-- Dernière commande --}}
        @if ($lastOrder)
            <h2 class="mt-5 text-[11px] font-bold tracking-[1.2px] text-muted uppercase">Dernière commande</h2>
            <div class="mt-2 rounded-card border border-line bg-white p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-semibold text-ink">{{ $lastOrder->reference }}</p>
                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $lastOrder->status->badgeClass() }}">
                        {{ $lastOrder->status->label() }}
                    </span>
                </div>
                <p class="mt-1 text-xs text-muted">
                    {{ $lastOrder->created_at->format('d/m/Y') }} · {{ $fcfa($lastOrder->total) }} · {{ $lastOrder->payment_method->label() }}
                </p>
                <x-ui.button href="{{ route('account.orders.show', $lastOrder) }}" variant="outline" size="sm" class="mt-2">
                    Voir le détail
                </x-ui.button>
            </div>
        @else
            <div class="mt-5 rounded-[10px] border border-dashed border-line bg-white p-4 text-sm text-muted">
                Vous n'avez pas encore de commande.
                <a href="{{ route('shop.index') }}" class="link-emerald">Découvrir la boutique</a>
            </div>
        @endif

        <x-ui.button href="{{ $whatsappUrl }}" target="_blank" rel="noopener" variant="whatsapp" class="mt-4 w-full">
            <x-icon name="whatsapp" class="h-4 w-4" />
            Besoin d'aide ? Écrivez-nous sur WhatsApp
        </x-ui.button>

        <p class="mt-3 mb-6 text-center text-xs text-muted">
            Les commandes passées en invité avec cet email sont rattachées automatiquement à votre compte.
        </p>
    </div>
@endsection
