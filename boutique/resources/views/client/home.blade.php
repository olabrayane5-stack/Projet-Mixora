@extends('layouts.client')

@section('title', $store['name'].' — '.$store['tagline'])

@section('content')
    <div class="mx-auto max-w-6xl px-4">
        {{-- Grande bannière avec visuel de démonstration (à remplacer par la photo réelle de la boutique) --}}
        <section
            class="relative mt-3 overflow-hidden rounded-[22px] bg-emerald-deep text-white shadow-soft sm:mt-5"
            aria-labelledby="home-hero-title"
            data-reveal
        >
            <img
                src="{{ asset('images/accueil-banniere.webp') }}"
                srcset="{{ asset('images/accueil-banniere-800.webp') }} 800w, {{ asset('images/accueil-banniere.webp') }} 1600w"
                sizes="(min-width: 1152px) 1152px, 100vw"
                alt=""
                aria-hidden="true"
                fetchpriority="high"
                decoding="async"
                class="absolute inset-0 h-full w-full object-cover object-[74%_center]"
            >
            <div
                class="pointer-events-none absolute inset-0 bg-emerald-deep/70 sm:hidden"
                aria-hidden="true"
            ></div>
            <div
                class="pointer-events-none absolute inset-0 bg-gradient-to-t from-emerald-deep via-emerald-deep/85 to-emerald-deep/35 sm:bg-gradient-to-r sm:from-emerald-deep sm:via-emerald-deep/90 sm:to-emerald-deep/65 lg:to-emerald-deep/10"
                aria-hidden="true"
            ></div>

            <div class="relative flex min-h-[430px] flex-col justify-end p-4 sm:min-h-[480px] sm:max-w-xl sm:justify-center sm:p-9 lg:min-h-[520px] lg:p-12">
                <p class="inline-flex w-fit items-center gap-2 rounded-full border border-gold/60 bg-emerald-deep/50 px-3 py-1 text-xs font-semibold tracking-[1.8px] text-gold-soft uppercase backdrop-blur-sm">
                    <span class="h-1.5 w-1.5 rounded-full bg-gold" aria-hidden="true"></span>
                    Porto-Novo · Livraison Bénin
                </p>

                <h1 id="home-hero-title" class="mt-3 font-serif text-[30px] leading-[1.08] text-white sm:text-4xl lg:text-5xl">
                    {{ $store['tagline'] }}
                </h1>
                <p class="mt-3 max-w-md text-sm leading-relaxed text-white/95 sm:text-[15px]">
                    Beauté, maison, cuisine, électro, kids et mode : tout ce qu'il vous faut, au même endroit.
                </p>

                <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:items-center">
                    <x-ui.button href="{{ route('shop.index') }}" variant="gold" size="lg" class="w-full shadow-soft hover:-translate-y-0.5 sm:w-auto">
                        Découvrir la boutique
                        <x-icon name="chevron-right" class="h-4 w-4" />
                    </x-ui.button>
                    @if ($store['whatsapp'] !== '')
                        <x-ui.button href="{{ $whatsappUrl }}" target="_blank" rel="noopener" variant="white" size="lg" class="w-full shadow-soft hover:-translate-y-0.5 sm:w-auto">
                            <x-icon name="whatsapp" class="h-4 w-4" />
                            Commander sur WhatsApp
                        </x-ui.button>
                    @endif
                </div>

                {{-- Recherche intégrée à la bannière --}}
                <form action="{{ route('shop.index') }}" method="GET" class="relative mt-4 w-full max-w-md" role="search">
                    <label for="home-search" class="sr-only">Rechercher un produit, un rayon...</label>
                    <div class="flex items-center gap-2 rounded-[12px] border border-white/25 bg-white/95 px-3 py-2.5 shadow-soft focus-within:border-gold focus-within:ring-2 focus-within:ring-gold/40">
                        <x-icon name="search" class="h-4 w-4 flex-none text-emerald-brand" />
                        <input
                            id="home-search"
                            type="search"
                            name="q"
                            placeholder="Rechercher un produit, un rayon..."
                            class="w-full min-w-0 bg-transparent text-base text-ink placeholder:text-muted/80 focus:outline-none sm:text-sm"
                        >
                    </div>
                </form>

                {{-- Repères de confiance --}}
                <ul class="mt-4 flex flex-wrap gap-x-4 gap-y-1.5 text-xs text-white/90">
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
        </section>

        {{-- Informations pratiques --}}
        <section class="mt-3 grid gap-3 sm:grid-cols-3" aria-label="Informations pratiques">
            <div class="flex items-start gap-3 rounded-card border border-[#e6d39a] bg-gold-soft p-4 text-[#5c4d18]">
                <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-white/70 text-emerald-brand">
                    <x-icon name="clock" class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="font-serif text-base leading-snug text-emerald-deep">Ouvert {{ $store['hours'] }}</p>
                    <p class="mt-0.5 text-xs">{{ $store['address'] }} · Retrait en magasin gratuit</p>
                </div>
            </div>

            <div class="flex items-start gap-3 rounded-card border border-line bg-white p-4">
                <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-gold-soft text-emerald-brand">
                    <x-icon name="truck" class="h-5 w-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="font-serif text-base leading-snug text-ink">Livraison au Bénin</p>
                    @if ($zones->isNotEmpty())
                        <ul class="mt-1 space-y-1 text-xs text-muted">
                            @foreach ($zones as $zone)
                                <li class="flex items-baseline justify-between gap-3">
                                    <span>{{ $zone->name }}</span>
                                    <span class="flex-none font-semibold text-ink">{{ \App\Support\Format::fcfa($zone->fee) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-0.5 text-xs text-muted">Zones de livraison communiquées sur WhatsApp.</p>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-3 rounded-card border border-[#cfe6dd] bg-[#e2f3ec] p-4">
                <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-emerald-brand text-white">
                    <x-icon name="box" class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="font-serif text-base leading-snug text-emerald-deep">Livraison offerte</p>
                    <p class="mt-0.5 text-xs font-semibold text-emerald-brand">
                        Livraison offerte dès {{ \App\Support\Format::fcfa($store['free_shipping_threshold']) }}
                    </p>
                </div>
            </div>
        </section>

        {{-- Meilleures promotions (affichées en premier sous la bannière) --}}
        @if ($promoProducts->isNotEmpty())
            <section
                id="promotions"
                class="mt-10 scroll-mt-24 rounded-[20px] border border-[#e6d39a] bg-gradient-to-br from-gold-soft/90 via-white to-white p-4 sm:mt-24 sm:p-6"
                aria-labelledby="home-promo-title"
                data-reveal
            >
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <p class="inline-flex items-center gap-1.5 text-xs font-bold tracking-[1.6px] text-[#7a6114] uppercase">
                            <x-icon name="star" class="h-3.5 w-3.5" />
                            Prix réduits
                        </p>
                        <h2 id="home-promo-title" class="mt-0.5 font-serif text-xl text-ink sm:text-2xl">Promotions</h2>
                        <p class="mt-0.5 text-sm text-muted">Les articles à prix réduit du moment, tant qu'il y en a.</p>
                    </div>
                    <a href="{{ route('shop.index', ['promo' => 1]) }}" class="link-emerald inline-flex items-center gap-1 text-xs">
                        Tout voir
                        <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                    </a>
                </div>

                <div class="mt-3 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                    @foreach ($promoProducts as $product)
                        <div data-reveal style="--reveal-delay: {{ $loop->index * 70 }}ms">
                            <x-product-card
                                :product="$product"
                                :href="route('product.show', $product)"
                                :quick-add="false"
                                class="h-full transition duration-300 hover:-translate-y-1"
                            />
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Rayons --}}
        <section id="rayons" class="mt-10 scroll-mt-24 sm:mt-24" data-reveal>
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
                <div class="mt-3 grid grid-cols-3 gap-2 sm:gap-3 lg:grid-cols-6">
                    @foreach ($categories as $category)
                        <a
                            href="{{ route('shop.category', $category) }}"
                            class="group flex flex-col overflow-hidden rounded-card border border-line bg-white text-center transition duration-300 hover:-translate-y-1 hover:border-emerald-brand/50 hover:shadow-soft"
                        >
                            @php
                                $coverUrl = $category->coverThumbUrl();
                            @endphp
                            <span class="block aspect-[4/3] w-full flex-none overflow-hidden bg-cream">
                                @if ($coverUrl)
                                    <img
                                        src="{{ $coverUrl }}"
                                        alt="{{ $category->name }}"
                                        loading="lazy"
                                        decoding="async"
                                        class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                                    >
                                @else
                                    <span class="flex h-full w-full items-center justify-center text-emerald-brand transition duration-300 group-hover:bg-emerald-brand group-hover:text-white" aria-hidden="true">
                                        <x-icon name="box" class="h-8 w-8 sm:h-10 sm:w-10" />
                                    </span>
                                    <span class="sr-only">Photo à venir</span>
                                @endif
                            </span>
                            <span class="flex flex-1 flex-col items-center gap-0.5 px-1.5 py-2 sm:px-2 sm:py-2.5">
                                <span class="text-xs leading-tight font-semibold text-ink group-hover:text-emerald-brand">{{ $category->name }}</span>
                                @if ($category->products_count > 0)
                                    <span class="text-xs text-muted">{{ $category->products_count }} produit{{ $category->products_count > 1 ? 's' : '' }}</span>
                                @endif
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Zoom sur un rayon : masquée si aucun rayon visible n'a au moins 2 produits disponibles. --}}
        @if ($featuredCategory)
            <section id="zoom-rayon" class="mt-10 scroll-mt-24 rounded-[20px] border border-line bg-white p-4 sm:mt-24 sm:p-6" aria-labelledby="zoom-rayon-title" data-reveal>
                <div class="grid gap-4 sm:grid-cols-2 sm:items-center">
                    <div class="relative aspect-[16/10] overflow-hidden rounded-card bg-cream sm:aspect-[16/5]">
                        @if ($featuredCategory['category']->coverThumbUrl())
                            <img
                                src="{{ $featuredCategory['category']->coverThumbUrl() }}"
                                alt="{{ $featuredCategory['category']->name }}"
                                loading="lazy"
                                decoding="async"
                                class="h-full w-full object-cover"
                            >
                        @else
                            <div class="flex h-full w-full flex-col items-center justify-center gap-1.5 text-[#a79f8b]" aria-hidden="true">
                                <x-icon name="box" class="h-12 w-12" />
                                <span class="text-xs font-semibold tracking-[1.5px] uppercase">Photo à venir</span>
                            </div>
                            <span class="sr-only">Photo à venir</span>
                        @endif
                    </div>

                    <div class="min-w-0">
                        <p class="inline-flex items-center gap-1.5 text-xs font-bold tracking-[1.6px] text-emerald-deep uppercase">
                            <x-icon name="star" class="h-3.5 w-3.5" />
                            Zoom sur un rayon
                        </p>
                        <h2 id="zoom-rayon-title" class="mt-1 font-serif text-xl text-ink sm:text-2xl">
                            {{ $featuredCategory['category']->name }}
                        </h2>
                        <p class="mt-1 text-sm leading-relaxed text-muted">
                            {{ $featuredCategory['phrase'] }}
                        </p>
                        <p class="mt-1.5 text-xs font-semibold text-emerald-brand">
                            {{ $featuredCategory['category']->products_count }} produit{{ $featuredCategory['category']->products_count > 1 ? 's' : '' }} disponible{{ $featuredCategory['category']->products_count > 1 ? 's' : '' }}
                        </p>
                        <x-ui.button
                            href="{{ route('shop.category', $featuredCategory['category']) }}"
                            class="mt-4 w-full hover:-translate-y-0.5 sm:w-auto"
                        >
                            Voir le rayon
                            <x-icon name="chevron-right" class="h-4 w-4" />
                        </x-ui.button>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                    @foreach ($featuredCategory['products'] as $product)
                        {{-- Sur mobile, seuls les 2 premiers produits du zoom sont affichés (page plus courte). --}}
                        <div data-reveal class="{{ $loop->index >= 2 ? 'hidden sm:block' : '' }}" style="--reveal-delay: {{ ($loop->index % 4) * 60 }}ms">
                            <x-product-card
                                :product="$product"
                                :href="route('product.show', $product)"
                                :quick-add="false"
                                class="h-full transition duration-300 hover:-translate-y-1"
                            />
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Nouveautés --}}
        <section id="nouveautes" class="mt-10 scroll-mt-24 sm:mt-24" data-reveal>
            <div class="flex items-baseline justify-between gap-3">
                <h2 class="font-serif text-xl text-ink sm:text-2xl">Nouveautés</h2>
                <a href="{{ route('shop.index', ['tri' => 'nouveautes']) }}" class="link-emerald text-xs">Tout voir</a>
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
                        <div data-reveal style="--reveal-delay: {{ ($loop->index % 4) * 60 }}ms">
                            <x-product-card
                                :product="$product"
                                :href="route('product.show', $product)"
                                :quick-add="false"
                                class="h-full transition duration-300 hover:-translate-y-1"
                            />
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Idées cadeaux à petit prix : masquée si aucun produit en stock sous 10 000 FCFA. --}}
        @if ($giftProducts->isNotEmpty())
            <section id="idees-cadeaux" class="mt-10 scroll-mt-24 sm:mt-24" data-reveal>
                <div class="flex items-baseline justify-between gap-3">
                    <h2 class="font-serif text-xl text-ink sm:text-2xl">Idées cadeaux à petit prix</h2>
                    <a href="{{ route('shop.index', ['prix_max' => 9999]) }}" class="link-emerald text-xs">Tout voir</a>
                </div>

                <div class="mt-3 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                    @foreach ($giftProducts as $product)
                        <div data-reveal style="--reveal-delay: {{ ($loop->index % 4) * 60 }}ms">
                            <x-product-card
                                :product="$product"
                                :href="route('product.show', $product)"
                                :quick-add="false"
                                class="h-full transition duration-300 hover:-translate-y-1"
                            />
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Vus récemment --}}
        <x-recently-viewed :products="$recentProducts" class="mt-10 sm:mt-24" />

        {{-- Comment commander --}}
        <section class="mt-10 sm:mt-24" aria-label="Comment commander" data-reveal>
            <h2 class="font-serif text-xl text-ink sm:text-2xl">Comment commander ?</h2>
            <p class="mt-0.5 text-sm text-muted">Trois étapes, sans compte obligatoire.</p>

            <ol class="mt-3 grid gap-3 sm:grid-cols-3">
                <li class="group rounded-card border border-line bg-white p-4 transition duration-300 hover:-translate-y-1 hover:border-emerald-brand/40 hover:shadow-soft">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-brand font-serif text-sm font-bold text-white transition duration-300 group-hover:bg-gold" aria-hidden="true">1</span>
                    <p class="mt-2.5 text-sm font-semibold text-ink">Choisissez vos articles</p>
                    <p class="mt-0.5 text-xs text-muted">Ajoutez vos envies au panier, ou envoyez-nous un message WhatsApp.</p>
                </li>
                <li class="group rounded-card border border-line bg-white p-4 transition duration-300 hover:-translate-y-1 hover:border-emerald-brand/40 hover:shadow-soft">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-brand font-serif text-sm font-bold text-white transition duration-300 group-hover:bg-gold" aria-hidden="true">2</span>
                    <p class="mt-2.5 text-sm font-semibold text-ink">Livraison ou retrait</p>
                    <p class="mt-0.5 text-xs text-muted">Choisissez votre zone de livraison, ou le retrait gratuit en magasin.</p>
                </li>
                <li class="group rounded-card border border-line bg-white p-4 transition duration-300 hover:-translate-y-1 hover:border-emerald-brand/40 hover:shadow-soft">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-brand font-serif text-sm font-bold text-white transition duration-300 group-hover:bg-gold" aria-hidden="true">3</span>
                    <p class="mt-2.5 text-sm font-semibold text-ink">Payez et confirmez</p>
                    <p class="mt-0.5 text-xs text-muted">MTN MoMo, Celtis, à la livraison ou en magasin : on confirme sur WhatsApp.</p>
                </li>
            </ol>
        </section>

        {{-- Paiement et suivi : moyens actifs des réglages (PayPal seulement s'il est activé) --}}
        @if (! empty($store['payment_methods']))
            <section class="mt-10 sm:mt-24" aria-labelledby="home-payment-title" data-reveal>
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <h2 id="home-payment-title" class="font-serif text-xl text-ink sm:text-2xl">Paiement simple, suivi facile</h2>
                        <p class="mt-0.5 max-w-md text-sm text-muted">
                            Réglez à votre convenance, puis suivez votre commande avec votre référence et votre numéro de téléphone.
                        </p>
                    </div>
                    <a href="{{ route('orders.track') }}" class="link-emerald inline-flex items-center gap-1 text-xs">
                        Suivre ma commande
                        <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                    </a>
                </div>

                <div class="mt-3 grid gap-3 sm:grid-cols-3">
                    {{-- Moyens de paiement --}}
                    <div class="rounded-card border border-line bg-white p-4">
                        <p class="flex items-center gap-2 text-sm font-semibold text-ink">
                            <x-icon name="check" class="h-4 w-4 flex-none text-emerald-brand" />
                            Moyens de paiement acceptés
                        </p>
                        <ul class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($store['payment_methods'] as $method)
                                @php $paymentMethod = \App\Enums\PaymentMethod::tryFrom((string) $method); @endphp
                                @if ($paymentMethod)
                                    <li class="rounded-full border border-line bg-cream px-2.5 py-1 text-xs font-semibold text-ink">
                                        {{ $paymentMethod->label() }}
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                        <p class="mt-2 text-xs leading-relaxed text-muted">
                            Après la commande, le magasin vous confirme le paiement sur WhatsApp.
                        </p>
                    </div>

                    {{-- Suivi de commande --}}
                    <a
                        href="{{ route('orders.track') }}"
                        class="group flex items-start gap-3 rounded-card border border-line bg-white p-4 transition duration-300 hover:-translate-y-1 hover:border-emerald-brand/50 hover:shadow-soft"
                    >
                        <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-[#e2f3ec] text-emerald-brand transition duration-300 group-hover:bg-emerald-brand group-hover:text-white">
                            <x-icon name="orders" class="h-5 w-5" />
                        </span>
                        <span class="min-w-0">
                            <span class="flex items-center gap-1 font-serif text-base leading-snug text-ink">
                                Suivre ma commande
                                <x-icon name="chevron-right" class="h-3.5 w-3.5 text-emerald-brand transition duration-300 group-hover:translate-x-0.5" />
                            </span>
                            <span class="mt-0.5 block text-xs leading-relaxed text-muted">
                                Référence + téléphone : retrouvez l'avancement de votre commande.
                            </span>
                        </span>
                    </a>

                    {{-- Questions fréquentes --}}
                    <a
                        href="{{ route('pages.show', 'faq') }}"
                        class="group flex items-start gap-3 rounded-card border border-line bg-white p-4 transition duration-300 hover:-translate-y-1 hover:border-emerald-brand/50 hover:shadow-soft"
                    >
                        <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-gold-soft text-emerald-brand transition duration-300 group-hover:bg-gold group-hover:text-[#2b2408]">
                            <x-icon name="star" class="h-5 w-5" />
                        </span>
                        <span class="min-w-0">
                            <span class="flex items-center gap-1 font-serif text-base leading-snug text-ink">
                                Questions fréquentes
                                <x-icon name="chevron-right" class="h-3.5 w-3.5 text-emerald-brand transition duration-300 group-hover:translate-x-0.5" />
                            </span>
                            <span class="mt-0.5 block text-xs leading-relaxed text-muted">
                                Livraison, paiement, retours : les réponses rapides aux questions courantes.
                            </span>
                        </span>
                    </a>
                </div>
            </section>
        @endif

        {{-- Commande WhatsApp --}}
        @if ($store['whatsapp'] !== '')
            <section class="mt-10 rounded-card border border-[#cfe6dd] bg-[#e2f3ec] p-5 sm:mt-24 sm:flex sm:items-center sm:justify-between sm:gap-6" data-reveal>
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
                    class="mt-4 w-full hover:-translate-y-0.5 sm:mt-0 sm:w-auto sm:flex-none"
                >
                    Commander sur WhatsApp
                </x-ui.button>
            </section>
        @endif
    </div>
@endsection
