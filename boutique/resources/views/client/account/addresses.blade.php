@extends('layouts.client')

@section('title', 'Mes adresses | '.$store['name'])
@section('meta_description', 'Votre carnet d\'adresses MIXORA pour préparer vos commandes plus vite.')

@php
    $fcfa = fn (int|float $amount) => \App\Support\Format::fcfa($amount);
@endphp

@section('content')
    <div class="mx-auto max-w-2xl px-4">
        <nav class="mt-4 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Fil d'Ariane">
            <a href="{{ route('account.index') }}" class="hover:text-emerald-brand">Mon compte</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span class="text-ink" aria-current="page">Mes adresses</span>
        </nav>

        <h1 class="mt-3 font-serif text-2xl text-ink sm:text-3xl">Mes adresses</h1>
        <p class="mt-0.5 text-sm text-muted">Vos adresses de livraison habituelles, à réutiliser lors de vos commandes.</p>

        {{-- Liste --}}
        <h2 class="mt-4 text-xs font-bold tracking-[1.2px] text-muted uppercase">
            Mes adresses ({{ $addresses->count() }})
        </h2>

        @if ($addresses->isEmpty())
            <div class="mt-2 rounded-[10px] border border-dashed border-line bg-white px-4 py-3 text-sm text-muted">
                Aucune adresse enregistrée pour le moment. Ajoutez-en une ci-dessous pour gagner du temps à votre prochaine commande.
            </div>
        @else
            <ul class="mt-2 space-y-3">
                @foreach ($addresses as $address)
                    <li class="rounded-card border border-line bg-white p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="flex items-center gap-2 font-semibold text-ink">
                                    <x-icon name="pin" class="h-4 w-4 flex-none text-emerald-brand" />
                                    {{ $address->label }}
                                </p>
                                <p class="mt-1 text-xs text-muted">
                                    {{ $address->street }}
                                    @if ($address->landmark)
                                        · Repère : {{ $address->landmark }}
                                    @endif
                                    @if ($address->city)
                                        · {{ $address->city }}
                                    @endif
                                </p>
                                <p class="text-xs text-muted">
                                    @if ($address->zone)
                                        {{ $address->zone->name }} ({{ $fcfa($address->zone->fee) }})
                                    @endif
                                    @if ($address->phone)
                                        · {{ \App\Support\Format::phoneDisplay($address->phone) }}
                                    @endif
                                </p>
                            </div>

                            <div class="flex flex-none gap-1.5">
                                <x-ui.button href="{{ route('account.addresses.edit', $address) }}" variant="ghost" size="sm" class="h-11">
                                    <x-icon name="edit" class="h-3.5 w-3.5" />
                                    Modifier
                                </x-ui.button>

                                <form method="POST" action="{{ route('account.addresses.destroy', $address) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button type="submit" variant="danger" size="md" aria-label="Supprimer l'adresse {{ $address->label }}">
                                        <x-icon name="trash" class="h-3.5 w-3.5" />
                                    </x-ui.button>
                                </form>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        {{-- Nouvelle adresse --}}
        <form method="POST" action="{{ route('account.addresses.store') }}" class="mt-5 space-y-4 rounded-card border border-line bg-white p-4 sm:p-5" novalidate>
            @csrf
            <h2 class="font-serif text-lg text-ink">Ajouter une adresse</h2>

            @include('client.account._address-fields', ['address' => null])

            <x-ui.button type="submit">
                <x-icon name="plus" class="h-4 w-4" />
                Enregistrer l'adresse
            </x-ui.button>
        </form>
    </div>
@endsection
