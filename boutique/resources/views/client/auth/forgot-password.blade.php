@extends('layouts.client')

@section('title', 'Mot de passe oublié | '.$store['name'])
@section('meta_description', 'Recevez un lien par email pour réinitialiser le mot de passe de votre compte MIXORA.')

@section('content')
    <div class="mx-auto max-w-md px-4">
        <div class="mt-6 text-center">
            <h1 class="font-serif text-2xl text-ink sm:text-3xl">Mot de passe oublié</h1>
            <p class="mt-0.5 text-sm text-muted">
                Indiquez l'email de votre compte : nous vous envoyons un lien pour choisir un nouveau mot de passe.
            </p>
        </div>

        <form method="POST" action="{{ route('password.email') }}" class="mt-4 space-y-4 rounded-card border border-line bg-white p-5" novalidate>
            @csrf

            <x-ui.input name="email" label="Email du compte" type="email" :value="old('email')" autocomplete="email" required />

            <x-ui.button type="submit" class="w-full">
                <x-icon name="mail" class="h-4 w-4" />
                Recevoir le lien
            </x-ui.button>
        </form>

        <div class="mt-4 mb-6 text-center text-sm">
            <a href="{{ route('account.login') }}" class="link-emerald inline-flex min-h-[44px] items-center gap-1.5">
                <x-icon name="arrow-left" class="h-3.5 w-3.5" />
                Retour à la connexion
            </a>
        </div>

        <p class="mb-6 text-center text-xs text-muted">
            Pas de compte ? <a href="{{ route('shop.index') }}" class="link-emerald">Continuez sans compte</a> pour commander.
        </p>
    </div>
@endsection
