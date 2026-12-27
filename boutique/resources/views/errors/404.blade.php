@extends('layouts.client')

@php
    // Vue d'erreur : le compositeur de vues ne s'applique pas à « errors::404 », on charge ici
    // ce dont l'en-tête et le contenu ont besoin (le layout reste servi par le compositeur).
    $store = \App\Support\Store::info();
    $whatsappUrl = \App\Support\Format::whatsapp(
        $store['whatsapp'],
        'Bonjour '.$store['name'].', je souhaite passer une commande.'
    );
@endphp

@section('title', 'Page introuvable (404) — '.$store['name'])
@section('meta_description', 'La page demandée n\'existe pas ou a été déplacée. Retournez à l\'accueil ou découvrez la boutique MIXORA.')

@section('content')
    <div class="mx-auto max-w-xl px-4">
        <div class="mt-14 text-center sm:mt-20">
            <p class="font-serif text-6xl leading-none text-emerald-brand/25 sm:text-7xl" aria-hidden="true">404</p>
            <h1 class="mt-3 font-serif text-2xl text-ink sm:text-3xl">Cette envie est introuvable.</h1>
            <p class="mt-2 text-sm text-muted">La page demandée n'existe pas ou a été déplacée.</p>

            <div class="mt-6 flex flex-col items-center gap-2">
                <x-ui.button href="{{ route('home') }}">
                    <x-icon name="home" class="h-4 w-4" />
                    Retour à l'accueil
                </x-ui.button>
                <x-ui.button href="{{ route('shop.index') }}" variant="ghost">
                    <x-icon name="shop" class="h-4 w-4" />
                    Voir la boutique
                </x-ui.button>
            </div>

            <div class="mt-8 rounded-card border border-line bg-white p-4 text-left">
                <p class="text-xs font-bold tracking-[1.2px] text-muted uppercase">Rechercher un produit</p>
                <form method="GET" action="{{ route('shop.index') }}" class="mt-2 flex gap-2">
                    <label for="not-found-search" class="sr-only">Rechercher un produit</label>
                    <input id="not-found-search" type="search" name="q" class="form-input h-11 min-w-0 flex-1 py-0" placeholder="Nom du produit…">
                    <x-ui.button type="submit" class="h-11">
                        <x-icon name="search" class="h-4 w-4" />
                        Chercher
                    </x-ui.button>
                </form>
            </div>

            <p class="mt-5 mb-8 flex flex-wrap items-center justify-center gap-x-1 text-xs text-muted">
                Besoin d'aide ?
                <a href="{{ route('contact') }}" class="link-emerald inline-flex min-h-[44px] items-center">Contactez-nous</a>
                ou
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="link-emerald inline-flex min-h-[44px] items-center">écrivez-nous sur WhatsApp</a>.
            </p>
        </div>
    </div>
@endsection
