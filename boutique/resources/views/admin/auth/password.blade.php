@extends('layouts.admin')

@section('title', 'Mon mot de passe')

@section('heading', 'Mon mot de passe')

@section('subheading')
    Changez le mot de passe de votre compte d'administration ({{ auth()->user()?->email }}).
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.password.update') }}" class="max-w-xl space-y-5" novalidate>
        @csrf
        @method('PUT')

        @if ($errors->any())
            <x-ui.alert type="error">
                Le formulaire contient {{ $errors->count() }} erreur{{ $errors->count() > 1 ? 's' : '' }}. Vérifiez les champs ci-dessous.
            </x-ui.alert>
        @endif

        <div class="space-y-5 rounded-card border border-line bg-white p-5">
            <x-ui.input
                name="current_password"
                label="Mot de passe actuel"
                type="password"
                autocomplete="current-password"
                required
            />

            <x-ui.input
                name="password"
                label="Nouveau mot de passe"
                type="password"
                autocomplete="new-password"
                hint="8 caractères minimum. Évitez les mots de passe utilisés ailleurs."
                required
            />

            <x-ui.input
                name="password_confirmation"
                label="Confirmer le nouveau mot de passe"
                type="password"
                autocomplete="new-password"
                required
            />
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-ui.button type="submit">
                <x-icon name="lock" class="h-4 w-4" />
                Modifier mon mot de passe
            </x-ui.button>
            <x-ui.button href="{{ route('admin.dashboard') }}" variant="ghost">
                Annuler
            </x-ui.button>
        </div>

        <p class="text-xs text-muted">
            Les comptes de démonstration livrés avec le projet utilisent un mot de passe commun : changez-le avant toute mise en ligne.
        </p>
    </form>
@endsection
