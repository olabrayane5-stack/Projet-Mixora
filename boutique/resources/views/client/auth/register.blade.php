@extends('layouts.client')

@section('title', 'Créer un compte | '.$store['name'])
@section('meta_description', 'Créez votre compte MIXORA pour retrouver vos commandes et vos adresses. Le compte reste facultatif pour commander.')

@section('content')
    <div class="mx-auto max-w-md px-4">
        <div class="mt-6 text-center">
            <h1 class="font-serif text-2xl text-ink sm:text-3xl">Créer un compte</h1>
            <p class="mt-0.5 text-sm text-muted">Facultatif : vous pouvez toujours commander sans compte.</p>
        </div>

        <div class="mt-4 grid grid-cols-2 gap-1 rounded-[10px] border border-line bg-white p-1 text-center text-sm font-semibold">
            <a href="{{ route('account.login') }}" class="inline-flex min-h-[44px] items-center justify-center rounded-[8px] px-3 text-muted hover:bg-cream hover:text-emerald-brand">Connexion</a>
            <span class="inline-flex min-h-[44px] items-center justify-center rounded-[8px] bg-emerald-brand px-3 text-white" aria-current="page">Créer un compte</span>
        </div>

        <form method="POST" action="{{ route('account.register.submit') }}" class="mt-4 space-y-4 rounded-card border border-line bg-white p-5" novalidate>
            @csrf

            <x-ui.input name="name" label="Nom complet" :value="old('name')" autocomplete="name" maxlength="120" required />

            <x-ui.input name="email" label="Email" type="email" :value="old('email')" autocomplete="email" maxlength="190" required />

            <x-ui.input
                name="phone"
                label="Téléphone / WhatsApp"
                :value="old('phone')"
                autocomplete="tel"
                maxlength="24"
                hint="Facultatif, mais utile pour vous joindre au sujet d'une livraison."
            />

            <x-ui.input
                name="password"
                label="Mot de passe"
                type="password"
                autocomplete="new-password"
                hint="8 caractères minimum."
                required
            />

            <x-ui.input
                name="password_confirmation"
                label="Confirmer le mot de passe"
                type="password"
                autocomplete="new-password"
                required
            />

            <x-ui.button type="submit" class="w-full">
                <x-icon name="check" class="h-4 w-4" />
                Créer mon compte
            </x-ui.button>
        </form>

        <x-ui.button href="{{ route('shop.index') }}" variant="ghost" class="mt-3 w-full">
            Continuer sans compte (invitée)
        </x-ui.button>

        <p class="mt-4 mb-6 text-center text-xs text-muted">
            En créant un compte, vous acceptez nos
            <a href="{{ route('pages.show', 'cgv') }}" class="link-emerald">conditions générales</a> et notre
            <a href="{{ route('pages.show', 'politique-confidentialite') }}" class="link-emerald">politique de confidentialité</a>.
        </p>
    </div>
@endsection
