@extends('layouts.admin')

@php
    $isEdit = $adminUser->exists;
    $roles = [
        \App\Enums\UserRole::Proprietaire,
        \App\Enums\UserRole::Gestionnaire,
        \App\Enums\UserRole::Lecteur,
    ];
@endphp

@section('title', $isEdit ? 'Modifier un administrateur' : 'Inviter un administrateur')

@section('heading', $isEdit ? 'Modifier « '.$adminUser->name.' »' : 'Inviter un administrateur')

@section('subheading')
    Le compte créé accède à l'administration selon son rôle. Le nouveau mot de passe se change aussi depuis « Changer mon mot de passe ».
@endsection

@section('actions')
    <x-ui.button href="{{ route('admin.admins.index') }}" variant="ghost" size="sm">
        <x-icon name="arrow-left" class="h-4 w-4" />
        Retour aux administrateurs
    </x-ui.button>
@endsection

@section('content')
    <form
        method="POST"
        action="{{ $isEdit ? route('admin.admins.update', $adminUser) : route('admin.admins.store') }}"
        class="max-w-2xl space-y-5"
        novalidate
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        @if ($errors->any())
            <x-ui.alert type="error">
                Le formulaire contient {{ $errors->count() }} erreur{{ $errors->count() > 1 ? 's' : '' }}. Vérifiez les champs ci-dessous.
            </x-ui.alert>
        @endif

        <div class="space-y-4 rounded-card border border-line bg-white p-5">
            <x-ui.input
                name="name"
                label="Nom complet"
                :value="$adminUser->name"
                maxlength="120"
                required
            />

            <x-ui.input
                name="email"
                label="Email de connexion"
                type="email"
                :value="$adminUser->email"
                maxlength="190"
                required
            />

            <x-ui.input
                name="phone"
                label="Téléphone (facultatif)"
                :value="$adminUser->phone"
                maxlength="30"
                placeholder="+229 01 97 00 00 00"
            />

            <div>
                <label for="admin-role" class="form-label">Rôle <span class="text-[#a4462f]" aria-hidden="true">*</span></label>
                <select id="admin-role" name="role" required class="form-input h-11 py-0 text-sm">
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(old('role', $adminUser->role?->value) === $role->value)>
                            {{ $role->label() }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-muted">
                    Propriétaire : tout · Gestionnaire : commandes, produits, rayons, zones · Lecteur : consultation.
                </p>
                @error('role')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between gap-4 rounded-[10px] border border-line bg-cream/60 px-4 py-3">
                <div>
                    <p class="text-sm font-semibold text-ink">Compte actif</p>
                    <p class="mt-0.5 text-xs text-muted">Décoché, le compte ne peut plus se connecter à l'administration.</p>
                </div>

                <label class="inline-flex min-h-[44px] flex-none cursor-pointer items-center gap-2">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="peer sr-only" @checked(old('is_active', $isEdit ? $adminUser->is_active : true))>
                    <span class="relative h-6 w-11 rounded-full bg-[#cfd6d3] transition-colors after:absolute after:top-1 after:left-1 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:bg-emerald-brand peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-brand/40"></span>
                    <span class="sr-only">Compte actif</span>
                </label>
            </div>
        </div>

        <div class="space-y-4 rounded-card border border-line bg-white p-5">
            <h2 class="font-serif text-lg text-ink">{{ $isEdit ? 'Changer le mot de passe' : 'Mot de passe initial' }}</h2>
            <p class="text-xs text-muted">
                @if ($isEdit)
                    Laissez les deux champs vides pour conserver le mot de passe actuel.
                @else
                    Communiquez-le à la personne invitée : elle pourra le changer dans « Changer mon mot de passe ».
                @endif
            </p>

            <x-ui.input
                name="password"
                label="{{ $isEdit ? 'Nouveau mot de passe (facultatif)' : 'Mot de passe initial' }}"
                type="password"
                autocomplete="new-password"
                :required="! $isEdit"
                hint="8 caractères minimum."
            />

            <x-ui.input
                name="password_confirmation"
                label="Confirmer le mot de passe"
                type="password"
                autocomplete="new-password"
                :required="! $isEdit"
            />
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-ui.button type="submit" class="w-full sm:w-auto">
                <x-icon name="check" class="h-4 w-4" />
                {{ $isEdit ? 'Enregistrer les modifications' : 'Créer le compte' }}
            </x-ui.button>
            <x-ui.button href="{{ route('admin.admins.index') }}" variant="ghost">
                Annuler
            </x-ui.button>
        </div>
    </form>
@endsection
