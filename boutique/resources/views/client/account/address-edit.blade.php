@extends('layouts.client')

@section('title', 'Modifier une adresse | '.$store['name'])
@section('meta_description', 'Modifiez une adresse de votre carnet MIXORA.')

@section('content')
    <div class="mx-auto max-w-2xl px-4">
        <nav class="mt-4 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Fil d'Ariane">
            <a href="{{ route('account.index') }}" class="hover:text-emerald-brand">Mon compte</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <a href="{{ route('account.addresses.index') }}" class="hover:text-emerald-brand">Mes adresses</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span class="text-ink" aria-current="page">Modifier</span>
        </nav>

        <h1 class="mt-3 font-serif text-2xl text-ink sm:text-3xl">Modifier « {{ $address->label }} »</h1>

        <form method="POST" action="{{ route('account.addresses.update', $address) }}" class="mt-4 space-y-4 rounded-card border border-line bg-white p-4 sm:p-5" novalidate>
            @csrf
            @method('PUT')

            @include('client.account._address-fields', ['address' => $address])

            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button type="submit">
                    <x-icon name="check" class="h-4 w-4" />
                    Enregistrer les modifications
                </x-ui.button>
                <x-ui.button href="{{ route('account.addresses.index') }}" variant="ghost">
                    Annuler
                </x-ui.button>
            </div>
        </form>
    </div>
@endsection
