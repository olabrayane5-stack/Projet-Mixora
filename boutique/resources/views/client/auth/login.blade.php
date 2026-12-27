@extends('layouts.client')

@section('title', 'Mon compte — Connexion | '.$store['name'])
@section('meta_description', 'Connectez-vous à votre compte MIXORA ou continuez sans compte pour commander : panier, commandes, adresses et informations.')

@section('content')
    <div class="mx-auto max-w-md px-4">
        <div class="mt-6 text-center">
            <h1 class="font-serif text-2xl text-ink sm:text-3xl">Mon compte</h1>
            <p class="mt-0.5 text-sm text-muted">Vos commandes, adresses et informations au même endroit.</p>
        </div>

        {{-- Onglets (maquette 09) --}}
        <div class="mt-4 grid grid-cols-2 gap-1 rounded-[10px] border border-line bg-white p-1 text-center text-sm font-semibold">
            <span class="inline-flex min-h-[44px] items-center justify-center rounded-[8px] bg-emerald-brand px-3 text-white" aria-current="page">Connexion</span>
            <a href="{{ route('account.register') }}" class="inline-flex min-h-[44px] items-center justify-center rounded-[8px] px-3 text-muted hover:bg-cream hover:text-emerald-brand">Créer un compte</a>
        </div>

        <form method="POST" action="{{ route('account.login.submit') }}" class="mt-4 space-y-4 rounded-card border border-line bg-white p-5" novalidate>
            @csrf

            <x-ui.input
                name="login"
                label="Email ou téléphone"
                :value="old('login')"
                autocomplete="username"
                placeholder="vous@exemple.bj ou 01 97 00 00 00"
                required
            />

            <x-ui.input
                name="password"
                label="Mot de passe"
                type="password"
                autocomplete="current-password"
                required
            />

            <div class="flex flex-wrap items-center justify-between gap-2">
                <label class="inline-flex min-h-[44px] cursor-pointer items-center gap-2 text-xs text-muted">
                    <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-line text-emerald-brand focus:ring-emerald-brand/30">
                    Se souvenir de moi
                </label>
                <a href="{{ route('password.request') }}" class="link-emerald inline-flex min-h-[44px] items-center text-xs">Mot de passe oublié ?</a>
            </div>

            <x-ui.button type="submit" class="w-full">
                <x-icon name="user" class="h-4 w-4" />
                Se connecter
            </x-ui.button>
        </form>

        <div class="my-4 flex items-center gap-3 text-xs text-muted" aria-hidden="true">
            <span class="h-px flex-1 bg-line"></span>
            OU
            <span class="h-px flex-1 bg-line"></span>
        </div>

        <x-ui.button href="{{ route('shop.index') }}" variant="ghost" class="w-full">
            <x-icon name="shop" class="h-4 w-4" />
            Continuer sans compte (invitée)
        </x-ui.button>

        <p class="mt-4 mb-6 text-center text-xs text-muted">
            Créer un compte : nom, téléphone, email, mot de passe. Vos adresses et commandes sont conservées.
        </p>
    </div>
@endsection
