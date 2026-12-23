@extends('layouts.client')

@section('title', $store['name'].' — '.$store['tagline'])

@section('content')
    <div class="mx-auto max-w-6xl px-4">
        {{-- Recherche --}}
        <form action="{{ route('shop.index') }}" method="GET" class="mt-4" role="search">
            <label for="home-search" class="sr-only">Rechercher un produit, un rayon...</label>
            <div class="flex items-center gap-2 rounded-[11px] border border-line bg-white px-3 py-2.5 focus-within:border-emerald-brand focus-within:ring-2 focus-within:ring-emerald-brand/20">
                <x-icon name="search" class="h-4 w-4 flex-none text-muted" />
                <input
                    id="home-search"
                    type="search"
                    name="q"
                    placeholder="Rechercher un produit, un rayon..."
                    class="w-full bg-transparent text-sm text-ink placeholder:text-[#9aa39f] focus:outline-none"
                >
            </div>
        </form>

        {{-- Bannière + informations pratiques --}}
        <section class="mt-3 grid gap-4 lg:grid-cols-[1.25fr_0.75fr]">
            <div class="relative overflow-hidden rounded-card bg-gradient-to-br from-emerald-brand to-[#14806d] px-5 py-6 text-white sm:px-8 sm:py-10">
                <span class="pointer-events-none absolute -top-10 -right-10 h-40 w-40 rounded-full bg-gold/35" aria-hidden="true"></span>
                <span class="pointer-events-none absolute -right-4 -bottom-14 h-32 w-32 rounded-full bg-white/10" aria-hidden="true"></span>

                <p class="relative text-[10px] font-semibold tracking-[2px] text-gold-soft uppercase sm:text-[11px]">Porto-Novo · Livraison Bénin</p>
                <h1 class="relative mt-2 max-w-md font-serif text-[26px] leading-tight sm:text-4xl">
                    {{ $store['tagline'] }}
                </h1>
                <p class="relative mt-2 max-w-md text-sm text-white/85 sm:text-[15px]">
                    Beauté, maison, cuisine, électro, kids et mode : tout ce qu'il vous faut, au même endroit.
                </p>
                <div class="relative mt-5 flex flex-wrap gap-2">
                    <x-ui.button href="{{ route('shop.index') }}" variant="white">
                        Découvrir la boutique
                    </x-ui.button>
                    <x-ui.button href="{{ $whatsappUrl }}" target="_blank" rel="noopener" variant="white-outline">
                        <x-icon name="whatsapp" class="h-4 w-4" />
                        WhatsApp
                    </x-ui.button>
                </div>

                {{-- Détails de confiance (petits repères qui rassurent) --}}
                <ul class="relative mt-4 flex flex-wrap gap-x-4 gap-y-1.5 text-[11px] text-white/85">
                    <li class="inline-flex items-center gap-1.5">
                        <x-icon name="truck" class="h-3.5 w-3.5 text-gold-soft" />
                        Livraison Bénin
                    </li>
                    <li class="inline-flex items-center gap-1.5">
                        <x-icon name="shop" class="h-3.5 w-3.5 text-gold-soft" />
                        Retrait gratuit
                    </li>
                    <li class="inline-flex items-center gap-1.5">
                        <x-icon name="whatsapp" class="h-3.5 w-3.5 text-gold-soft" />
                        Confirmation WhatsApp
                    </li>
                </ul>
            </div>

            <aside class="flex flex-col rounded-card border border-line bg-gold-soft p-5 text-[#5c4d18]">
                <p class="flex items-center gap-2 font-serif text-lg text-emerald-deep">
                    <x-icon name="clock" class="h-5 w-5 flex-none" />
                    Ouvert {{ $store['hours'] }}
                </p>
                <p class="mt-1 text-xs">
                    {{ $store['address'] }} · Retrait en magasin gratuit
                </p>

                @if ($zones->isNotEmpty())
                    <ul class="mt-3 space-y-1.5 text-xs">
                        @foreach ($zones as $zone)
                            <li class="flex items-baseline justify-between gap-3">
                                <span>Livraison {{ $zone->name }}</span>
                                <span class="flex-none font-bold">{{ \App\Support\Format::fcfa($zone->fee) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <p class="mt-auto rounded-[10px] bg-white/65 px-3 py-2 text-xs font-semibold text-emerald-deep {{ $zones->isNotEmpty() ? 'mt-3' : '' }}">
                    Livraison offerte dès {{ \App\Support\Format::fcfa($store['free_shipping_threshold']) }}
                </p>
            </aside>
        </section>

        {{-- Rayons --}}
        <section id="rayons" class="mt-10 scroll-mt-24">
            <div class="flex items-baseline justify-between gap-3">
                <h2 class="font-serif text-xl text-ink sm:text-2xl">Nos rayons</h2>
                <a href="{{ route('shop.categories') }}" class="link-emerald text-xs">Tous les rayons</a>
            </div>

            @if ($categories->isEmpty())
                <x-ui.empty-state
                    class="mt-3"
                    icon="grid"
                    title="Les rayons arrivent bientôt"
                    text="Les six univers MIXORA seront affichés ici dès qu'ils seront enregistrés dans l'administration."
                />
            @else
                <div class="mt-3 grid grid-cols-3 gap-3 sm:grid-cols-6">
                    @foreach ($categories as $category)
                        <a
                            href="{{ route('shop.category', $category) }}"
                            class="flex flex-col items-center gap-2 rounded-xl border border-line bg-white px-2 py-4 text-center transition hover:border-emerald-brand hover:shadow-soft"
                        >
                            @if ($category->image)
                                <img
                                    src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($category->image) }}"
                                    alt=""
                                    loading="lazy"
                                    class="h-11 w-11 rounded-full object-cover"
                                >
                            @else
                                <span class="flex h-11 w-11 items-center justify-center rounded-full bg-gold-soft font-serif text-base font-bold text-emerald-brand">
                                    {{ $category->monogram }}
                                </span>
                            @endif
                            <span class="text-xs font-semibold text-ink">{{ $category->name }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Nouveautés --}}
        <section id="nouveautes" class="mt-10 scroll-mt-24">
            <div class="flex items-baseline justify-between gap-3">
                <h2 class="font-serif text-xl text-ink sm:text-2xl">Nouveautés</h2>
                <a href="{{ route('shop.index') }}" class="link-emerald text-xs">Tout voir</a>
            </div>

            @if ($newProducts->isEmpty())
                <x-ui.empty-state
                    class="mt-3"
                    icon="star"
                    title="Aucune nouveauté pour le moment"
                    text="Les nouveaux articles du magasin apparaîtront ici."
                />
            @else
                <div class="mt-3 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                    {{-- Maquette 01 : sur l'accueil, la carte mène à la fiche produit (bouton « Ajouter » sur la boutique). --}}
                    @foreach ($newProducts as $product)
                        <x-product-card :product="$product" :href="route('product.show', $product)" :quick-add="false" />
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Promotions --}}
        @if ($promoProducts->isNotEmpty())
            <section id="promotions" class="mt-10 scroll-mt-24">
                <div class="flex items-baseline justify-between gap-3">
                    <h2 class="font-serif text-xl text-ink sm:text-2xl">Promotions</h2>
                    <a href="{{ route('shop.index', ['tri' => 'prix-asc']) }}" class="link-emerald text-xs">Tout voir</a>
                </div>
                <p class="mt-0.5 text-sm text-muted">Les articles à prix réduit du moment, tant qu'il y en a.</p>

                <div class="mt-3 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                    @foreach ($promoProducts as $product)
                        <x-product-card :product="$product" :href="route('product.show', $product)" :quick-add="false" />
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Vus récemment --}}
        <x-recently-viewed :products="$recentProducts" class="mt-10" />

        {{-- Comment commander --}}
        <section class="mt-10" aria-label="Comment commander">
            <h2 class="font-serif text-xl text-ink sm:text-2xl">Comment commander ?</h2>
            <p class="mt-0.5 text-sm text-muted">Trois étapes, sans compte obligatoire.</p>

            <ol class="mt-3 grid gap-3 sm:grid-cols-3">
                <li class="rounded-card border border-line bg-white p-4">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-brand font-serif text-sm font-bold text-white" aria-hidden="true">1</span>
                    <p class="mt-2.5 text-sm font-semibold text-ink">Choisissez vos articles</p>
                    <p class="mt-0.5 text-xs text-muted">Ajoutez vos envies au panier, ou envoyez-nous un message WhatsApp.</p>
                </li>
                <li class="rounded-card border border-line bg-white p-4">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-brand font-serif text-sm font-bold text-white" aria-hidden="true">2</span>
                    <p class="mt-2.5 text-sm font-semibold text-ink">Livraison ou retrait</p>
                    <p class="mt-0.5 text-xs text-muted">Choisissez votre zone de livraison, ou le retrait gratuit en magasin.</p>
                </li>
                <li class="rounded-card border border-line bg-white p-4">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-brand font-serif text-sm font-bold text-white" aria-hidden="true">3</span>
                    <p class="mt-2.5 text-sm font-semibold text-ink">Payez et confirmez</p>
                    <p class="mt-0.5 text-xs text-muted">MTN MoMo, Celtis, à la livraison ou en magasin : on confirme sur WhatsApp.</p>
                </li>
            </ol>
        </section>

        {{-- Commande WhatsApp --}}
        <section class="mt-10 rounded-card border border-[#cfe6dd] bg-[#e2f3ec] p-5 sm:flex sm:items-center sm:justify-between sm:gap-6">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-emerald-brand text-white">
                    <x-icon name="whatsapp" class="h-5 w-5" />
                </span>
                <div>
                    <h2 class="font-serif text-lg text-emerald-deep">Une question, une commande ?</h2>
                    <p class="mt-0.5 text-sm text-emerald-brand">
                        Écrivez-nous sur WhatsApp, nous répondons de {{ $store['hours'] }}.
                    </p>
                </div>
            </div>
            <x-ui.button
                href="{{ $whatsappUrl }}"
                target="_blank"
                rel="noopener"
                class="mt-4 w-full sm:mt-0 sm:w-auto sm:flex-none"
            >
                Commander sur WhatsApp
            </x-ui.button>
        </section>

        {{-- Réassurance --}}
        <section class="mt-8 grid gap-3 sm:grid-cols-3" aria-label="Nos engagements">
            <div class="flex items-start gap-3 rounded-card border border-line bg-white p-4">
                <span class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-gold-soft text-emerald-brand">
                    <x-icon name="truck" class="h-5 w-5" />
                </span>
                <div>
                    <p class="text-sm font-semibold text-ink">Livraison au Bénin</p>
                    <p class="mt-0.5 text-xs text-muted">Porto-Novo, Cotonou et autres villes.</p>
                </div>
            </div>
            <div class="flex items-start gap-3 rounded-card border border-line bg-white p-4">
                <span class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-gold-soft text-emerald-brand">
                    <x-icon name="shop" class="h-5 w-5" />
                </span>
                <div>
                    <p class="text-sm font-semibold text-ink">Retrait en magasin</p>
                    <p class="mt-0.5 text-xs text-muted">Gratuit, {{ $store['hours'] }}, à {{ $store['address'] }}.</p>
                </div>
            </div>
            <div class="flex items-start gap-3 rounded-card border border-line bg-white p-4">
                <span class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-gold-soft text-emerald-brand">
                    <x-icon name="lock" class="h-5 w-5" />
                </span>
                <div>
                    <p class="text-sm font-semibold text-ink">Paiement simple</p>
                    <p class="mt-0.5 text-xs text-muted">Mobile Money, à la livraison ou en magasin.</p>
                </div>
            </div>
        </section>
    </div>
@endsection
