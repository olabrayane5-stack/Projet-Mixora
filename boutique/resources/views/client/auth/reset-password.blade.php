@extends('layouts.client')

@section('title', 'Nouveau mot de passe | '.$store['name'])
@section('meta_description', 'Choisissez un nouveau mot de passe pour votre compte MIXORA.')

@section('content')
    <div class="mx-auto max-w-md px-4">
        <div class="mt-6 text-center">
            <h1 class="font-serif text-2xl text-ink sm:text-3xl">Nouveau mot de passe</h1>
            <p class="mt-0.5 text-sm text-muted">Choisissez un mot de passe solide (8 caractères minimum).</p>
        </div>

        <form method="POST" action="{{ route('password.update') }}" class="mt-4 space-y-4 rounded-card border border-line bg-white p-5" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <x-ui.input name="email" label="Email du compte" type="email" :value="old('email', $email)" autocomplete="email" required />
            <x-ui.input name="password" label="Nouveau mot de passe" type="password" autocomplete="new-password" required />
            <x-ui.input name="password_confirmation" label="Confirmer le mot de passe" type="password" autocomplete="new-password" required />

            <x-ui.button type="submit" class="w-full">
                <x-icon name="lock" class="h-4 w-4" />
                Enregistrer le nouveau mot de passe
            </x-ui.button>
        </form>

        <div class="mt-4 mb-6 text-center text-sm">
            <a href="{{ route('account.login') }}" class="link-emerald inline-flex min-h-[44px] items-center gap-1.5">
                <x-icon name="arrow-left" class="h-3.5 w-3.5" />
                Retour à la connexion
            </a>
        </div>
    </div>
@endsection
