@extends('layouts.client')

@section('title', 'Mes informations | '.$store['name'])
@section('meta_description', 'Modifiez vos informations personnelles et votre mot de passe MIXORA.')

@section('content')
    <div class="mx-auto max-w-2xl px-4">
        <nav class="mt-4 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Fil d'Ariane">
            <a href="{{ route('account.index') }}" class="hover:text-emerald-brand">Mon compte</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span class="text-ink" aria-current="page">Mes informations</span>
        </nav>

        <h1 class="mt-3 font-serif text-2xl text-ink sm:text-3xl">Mes informations</h1>
        <p class="mt-0.5 text-sm text-muted">Coordonnées et mot de passe de votre compte.</p>

        <div class="mt-4 grid gap-4 lg:grid-cols-2 lg:items-start">
            {{-- Coordonnées --}}
            <form method="POST" action="{{ route('account.info.update') }}" class="space-y-4 rounded-card border border-line bg-white p-4 sm:p-5" novalidate>
                @csrf
                @method('PUT')
                <h2 class="font-serif text-lg text-ink">Coordonnées</h2>

                <x-ui.input name="name" label="Nom complet" :value="$user->name" autocomplete="name" maxlength="120" required />
                <x-ui.input name="email" label="Email" type="email" :value="$user->email" autocomplete="email" maxlength="190" required />
                <x-ui.input
                    name="phone"
                    label="Téléphone / WhatsApp"
                    :value="$user->phone"
                    autocomplete="tel"
                    maxlength="24"
                    hint="Utilisé pour vous joindre au sujet d'une livraison."
                />

                <x-ui.button type="submit">
                    <x-icon name="check" class="h-4 w-4" />
                    Enregistrer
                </x-ui.button>
            </form>

            {{-- Mot de passe --}}
            <form method="POST" action="{{ route('account.password.update') }}" class="space-y-4 rounded-card border border-line bg-white p-4 sm:p-5" novalidate>
                @csrf
                @method('PUT')
                <h2 class="font-serif text-lg text-ink">Mot de passe</h2>

                <x-ui.input name="current_password" label="Mot de passe actuel" type="password" autocomplete="current-password" required />
                <x-ui.input name="password" label="Nouveau mot de passe" type="password" autocomplete="new-password" hint="8 caractères minimum." required />
                <x-ui.input name="password_confirmation" label="Confirmer le nouveau mot de passe" type="password" autocomplete="new-password" required />

                <x-ui.button type="submit" variant="ghost">
                    <x-icon name="lock" class="h-4 w-4" />
                    Modifier le mot de passe
                </x-ui.button>
            </form>
        </div>

        <div class="mt-4 mb-6 rounded-[10px] border border-dashed border-line bg-white px-4 py-3 text-xs text-muted">
            Vous souhaitez supprimer votre compte ? Écrivez-nous sur WhatsApp : vos commandes seront conservées de façon anonymisée.
        </div>
    </div>
@endsection
