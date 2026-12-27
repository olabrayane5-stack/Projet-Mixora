@extends('layouts.client')

@section('title', 'Nos rayons — '.$store['name'])
@section('meta_description', 'Les six univers MIXORA : beauté, maison, cuisine, électro, kids et mode. Parcourez chaque rayon et commandez en ligne ou sur WhatsApp.')

@php
    $descriptions = [
        'beaute' => 'Soins du visage et du corps, savons, huiles et petits secrets de beauté.',
        'maison' => 'Bougies, senteurs et objets doux pour se sentir bien chez soi.',
        'cuisine' => 'Ustensiles, vaisselle et accessoires pour les bons petits plats.',
        'electro' => 'Petits appareils pratiques, rechargeables et faciles à vivre.',
        'kids' => 'Pour les enfants : jeux, accessoires et attention.',
        'mode' => 'Sacs, vêtements et accessoires pour compléter un look.',
    ];
@endphp

@section('content')
    <div class="mx-auto max-w-6xl px-4">
        <nav class="mt-4 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Fil d'Ariane">
            <a href="{{ route('home') }}" class="-mx-1 inline-flex min-h-[44px] items-center px-1 hover:text-emerald-brand">Accueil</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span class="text-ink" aria-current="page">Nos rayons</span>
        </nav>

        <div class="mt-3">
            <h1 class="font-serif text-2xl text-ink sm:text-3xl">Nos rayons</h1>
            <p class="mt-0.5 max-w-xl text-sm text-muted">
                Six univers, une seule adresse : trouvez rapidement ce qui vous fait envie, puis commandez en ligne ou sur WhatsApp.
            </p>
        </div>

        @if ($categories->isEmpty())
            <x-ui.empty-state
                class="mt-5"
                icon="grid"
                title="Les rayons arrivent bientôt"
                text="Les six univers MIXORA seront affichés ici dès qu'ils seront enregistrés dans l'administration."
            />
        @else
            <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($categories as $category)
                    <a
                        href="{{ route('shop.category', $category) }}"
                        class="group flex items-start gap-4 rounded-card border border-line bg-white p-4 transition hover:border-emerald-brand/50 hover:shadow-soft"
                    >
                        @if ($category->image)
                            <img
                                src="{{ $category->imageThumbUrl() }}"
                                alt=""
                                loading="lazy"
                                class="h-14 w-14 flex-none rounded-full border border-line bg-cream object-contain"
                            >
                        @else
                            <span class="flex h-14 w-14 flex-none items-center justify-center rounded-full bg-gold-soft font-serif text-xl font-bold text-emerald-brand" aria-hidden="true">
                                {{ $category->monogram }}
                            </span>
                        @endif

                        <span class="min-w-0 flex-1">
                            <span class="flex items-center justify-between gap-2">
                                <span class="font-serif text-lg text-ink group-hover:text-emerald-brand">{{ $category->name }}</span>
                                <x-icon name="chevron-right" class="h-4 w-4 flex-none text-muted group-hover:text-emerald-brand" />
                            </span>
                            <span class="mt-0.5 block text-xs text-muted">
                                {{ $descriptions[$category->slug] ?? 'Découvrez les produits de cet univers.' }}
                            </span>
                            <span class="mt-1.5 inline-flex rounded-full bg-cream px-2.5 py-0.5 text-xs font-semibold text-muted">
                                {{ $category->products_count }} produit{{ $category->products_count > 1 ? 's' : '' }}
                            </span>
                        </span>
                    </a>
                @endforeach
            </div>
        @endif

        {{-- Nouveautés (masquées s'il n'y en a pas) --}}
        @if ($newProducts->isNotEmpty())
            <section class="mt-8" aria-labelledby="rayons-new-title">
                <div class="flex items-baseline justify-between gap-3">
                    <h2 id="rayons-new-title" class="font-serif text-xl text-ink sm:text-2xl">Nouveautés</h2>
                    <a href="{{ route('shop.index') }}" class="link-emerald inline-flex min-h-[44px] items-center text-xs">Tout voir</a>
                </div>
                <p class="mt-0.5 text-sm text-muted">Les derniers articles arrivés dans les rayons.</p>

                <div class="mt-3 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                    @foreach ($newProducts as $product)
                        <x-product-card :product="$product" :href="route('product.show', $product)" :quick-add="false" />
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Promotions (masquées s'il n'y en a pas) --}}
        @if ($promoProducts->isNotEmpty())
            <section class="mt-8" aria-labelledby="rayons-promo-title">
                <div class="flex items-baseline justify-between gap-3">
                    <h2 id="rayons-promo-title" class="font-serif text-xl text-ink sm:text-2xl">Promotions</h2>
                    <a href="{{ route('shop.index', ['promo' => 1]) }}" class="link-emerald inline-flex min-h-[44px] items-center text-xs">Tout voir</a>
                </div>
                <p class="mt-0.5 text-sm text-muted">Les articles à prix réduit du moment, tant qu'il y en a.</p>

                <div class="mt-3 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                    @foreach ($promoProducts as $product)
                        <x-product-card :product="$product" :href="route('product.show', $product)" :quick-add="false" />
                    @endforeach
                </div>
            </section>
        @endif

        @if ($store['whatsapp'] !== '')
            <section class="mt-8 mb-6 rounded-card border border-[#cfe6dd] bg-[#e2f3ec] p-5 sm:flex sm:items-center sm:justify-between sm:gap-6">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-emerald-brand text-white">
                        <x-icon name="whatsapp" class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 class="font-serif text-lg text-emerald-deep">Vous ne trouvez pas ce que vous cherchez ?</h2>
                        <p class="mt-0.5 text-sm text-emerald-brand">Demandez-nous sur WhatsApp : nous vérifions la disponibilité en magasin.</p>
                    </div>
                </div>
                <x-ui.button href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="mt-4 w-full sm:mt-0 sm:w-auto sm:flex-none">
                    Écrire sur WhatsApp
                </x-ui.button>
            </section>
        @endif
    </div>
@endsection
