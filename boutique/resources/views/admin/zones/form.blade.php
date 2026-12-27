@extends('layouts.admin')

@php
    $isEdit = $zone->exists;
@endphp

@section('title', $isEdit ? 'Modifier une zone' : 'Nouvelle zone')

@section('heading', $isEdit ? 'Modifier « '.$zone->name.' »' : 'Nouvelle zone de livraison')

@section('subheading')
    Les frais de cette zone s'ajoutent au panier et à la commande, sauf livraison offerte (seuil atteint) ou retrait en magasin.
@endsection

@section('actions')
    <x-ui.button href="{{ route('admin.zones.index') }}" variant="ghost" size="sm">
        <x-icon name="arrow-left" class="h-4 w-4" />
        Retour aux zones
    </x-ui.button>
@endsection

@section('content')
    <form
        method="POST"
        action="{{ $isEdit ? route('admin.zones.update', $zone) : route('admin.zones.store') }}"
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

        <div class="space-y-5 rounded-card border border-line bg-white p-5">
            <x-ui.input
                name="name"
                label="Nom de la zone"
                :value="$zone->name"
                placeholder="Ex. : Porto-Novo"
                maxlength="100"
                hint="Nom affiché à la cliente au moment du choix de la livraison."
                required
            />

            <x-ui.input
                name="fee"
                label="Frais de livraison (FCFA)"
                type="number"
                min="0"
                max="1000000"
                :value="$isEdit ? $zone->fee : 1000"
                placeholder="1000"
                hint="Montant en FCFA. La livraison est offerte au-delà du seuil du magasin."
                required
            />

            <div class="flex items-center justify-between gap-4 rounded-[10px] border border-line bg-cream/60 px-4 py-3">
                <div>
                    <p class="text-sm font-semibold text-ink">Zone active</p>
                    <p class="mt-0.5 text-xs text-muted">Décochée, la zone n'est plus proposée à la commande (historique conservé).</p>
                </div>

                <label class="inline-flex min-h-[44px] flex-none cursor-pointer items-center gap-2">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="peer sr-only" @checked(old('is_active', $isEdit ? $zone->is_active : true))>
                    <span class="relative h-6 w-11 rounded-full bg-[#cfd6d3] transition-colors after:absolute after:top-1 after:left-1 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:bg-emerald-brand peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-brand/40"></span>
                    <span class="sr-only">Zone active</span>
                </label>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-ui.button type="submit" class="w-full sm:w-auto">
                <x-icon name="check" class="h-4 w-4" />
                {{ $isEdit ? 'Enregistrer les modifications' : 'Créer la zone' }}
            </x-ui.button>
            <x-ui.button href="{{ route('admin.zones.index') }}" variant="ghost">
                Annuler
            </x-ui.button>
        </div>
    </form>
@endsection
