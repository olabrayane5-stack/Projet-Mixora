@extends('layouts.client')

@section('title', 'Contact et magasin — '.$store['name'])
@section('meta_description', 'Contactez MIXORA à Porto-Novo, Bénin : adresse, horaires, téléphone, email, WhatsApp et réseaux sociaux.')

@php
    $mapUrl = 'https://maps.google.com/?q='.rawurlencode($store['address']);
    $socials = array_filter([
        'Instagram' => $store['social_instagram'],
        'Facebook' => $store['social_facebook'],
        'TikTok' => $store['social_tiktok'],
    ]);
@endphp

@section('content')
    <div class="mx-auto max-w-2xl px-4">
        <nav class="mt-4 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Fil d'Ariane">
            <a href="{{ route('home') }}" class="hover:text-emerald-brand">Accueil</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span class="text-ink" aria-current="page">Contact</span>
        </nav>

        <h1 class="mt-3 font-serif text-2xl text-ink sm:text-3xl">Nous contacter</h1>
        <p class="mt-0.5 text-sm text-muted">
            {{ $store['name'] }} vous répond sur WhatsApp ou au magasin, {{ $store['hours'] }}.
        </p>

        {{-- Carte (emplacement maquette 11) --}}
        <a
            href="{{ $mapUrl }}"
            target="_blank"
            rel="noopener"
            class="mt-4 flex h-40 items-center justify-center rounded-card border border-line bg-gradient-to-br from-[#e6efe9] to-cream text-center transition-colors hover:border-emerald-brand/50"
            aria-label="Ouvrir {{ $store['address'] }} dans Google Maps"
        >
            <span class="px-4">
                <x-icon name="pin" class="mx-auto h-8 w-8 text-emerald-brand" />
                <span class="mt-1 block font-serif text-lg text-ink">{{ $store['name'] }}</span>
                <span class="block text-xs text-muted">{{ $store['address'] }} · ouvrir la carte</span>
            </span>
        </a>

        {{-- Coordonnées --}}
        <dl class="mt-4 overflow-hidden rounded-card border border-line bg-white text-sm">
            <div class="flex items-start justify-between gap-3 border-b border-line px-4 py-3.5">
                <dt class="inline-flex items-center gap-2 text-muted">
                    <x-icon name="pin" class="h-4 w-4 text-emerald-brand" />
                    Adresse
                </dt>
                <dd class="text-right font-semibold text-ink">{{ $store['address'] }}</dd>
            </div>
            <div class="flex items-start justify-between gap-3 border-b border-line px-4 py-3.5">
                <dt class="inline-flex items-center gap-2 text-muted">
                    <x-icon name="clock" class="h-4 w-4 text-emerald-brand" />
                    Horaires
                </dt>
                <dd class="text-right font-semibold text-ink">{{ $store['hours'] }}</dd>
            </div>
            @if ($store['phone'])
                <div class="flex items-start justify-between gap-3 border-b border-line px-4 py-3.5">
                    <dt class="inline-flex items-center gap-2 text-muted">
                        <x-icon name="phone" class="h-4 w-4 text-emerald-brand" />
                        Téléphone
                    </dt>
                    <dd class="text-right font-semibold">
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $store['phone']) }}" class="text-emerald-brand hover:underline">{{ $store['phone'] }}</a>
                    </dd>
                </div>
            @endif
            @if ($store['email'])
                <div class="flex items-start justify-between gap-3 px-4 py-3.5">
                    <dt class="inline-flex items-center gap-2 text-muted">
                        <x-icon name="mail" class="h-4 w-4 text-emerald-brand" />
                        Email
                    </dt>
                    <dd class="text-right font-semibold">
                        <a href="mailto:{{ $store['email'] }}" class="break-all text-emerald-brand hover:underline">{{ $store['email'] }}</a>
                    </dd>
                </div>
            @endif
        </dl>

        {{-- WhatsApp + appeler / email --}}
        <x-ui.button href="{{ $whatsappUrl }}" target="_blank" rel="noopener" variant="whatsapp" size="lg" class="mt-4 w-full">
            <x-icon name="whatsapp" class="h-5 w-5" />
            Écrire sur WhatsApp
        </x-ui.button>

        <div class="mt-2 grid grid-cols-2 gap-2">
            <x-ui.button href="tel:{{ preg_replace('/[^0-9+]/', '', $store['phone']) }}" variant="ghost">
                <x-icon name="phone" class="h-4 w-4" />
                Appeler
            </x-ui.button>
            <x-ui.button href="mailto:{{ $store['email'] }}" variant="ghost">
                <x-icon name="mail" class="h-4 w-4" />
                Email
            </x-ui.button>
        </div>

        {{-- Réseaux sociaux --}}
        @if ($socials !== [])
            <h2 class="mt-5 text-[11px] font-bold tracking-[1.2px] text-muted uppercase">Réseaux sociaux</h2>
            <div class="mt-3 grid grid-cols-3 gap-2">
                @foreach ($socials as $label => $url)
                    <x-ui.button href="{{ $url }}" target="_blank" rel="noopener" variant="ghost" size="sm">
                        {{ $label }}
                    </x-ui.button>
                @endforeach
            </div>
        @endif

        <div class="mt-5 rounded-[10px] border border-dashed border-line bg-white px-4 py-3 text-xs text-muted">
            <p class="flex items-start gap-2">
                <x-icon name="truck" class="mt-0.5 h-4 w-4 flex-none text-emerald-brand" />
                <span>Livraison Porto-Novo, Cotonou et autres villes du Bénin. Retrait gratuit au magasin.</span>
            </p>
            <p class="mt-2 flex items-start gap-2">
                <x-icon name="shop" class="mt-0.5 h-4 w-4 flex-none text-emerald-brand" />
                <span>Une question sur une commande ? Gardez votre référence sous la main : le suivi est aussi disponible en ligne.</span>
            </p>
        </div>

        <p class="mt-4 mb-6 text-center text-xs text-muted">{{ $store['name'] }} — {{ $store['tagline'] }}</p>
    </div>
@endsection
