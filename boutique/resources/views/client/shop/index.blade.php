@extends('layouts.client')

@php
    $query = array_filter([
        'q' => $q !== '' ? $q : null,
        'tri' => $tri !== 'nouveautes' ? $tri : null,
        'promo' => $promo ? 1 : null,
        'prix_min' => $minPrice,
        'prix_max' => $maxPrice,
    ], fn ($value) => $value !== null && $value !== '');

    $searchAction = $category ? route('shop.category', $category) : route('shop.index');
    $categoryUrl = fn ($item) => route('shop.category', ['category' => $item->slug] + $query);
    $total = $products->total();
    $advancedFilterCount = (int) $promo + (int) ($minPrice !== null) + (int) ($maxPrice !== null);
    $activeFilterCount = (int) ($q !== '') + (int) ($tri !== 'nouveautes') + $advancedFilterCount;
@endphp

@section('title', $category ? $category->name.' — Boutique '.$store['name'] : 'Boutique — '.$store['name'])

@section('meta_description', $category
    ? 'Découvrez le rayon '.$category->name.' de '.$store['name'].' : commandez en ligne, livraison au Bénin ou retrait en magasin.'
    : 'Tous les produits '.$store['name'].' : beauté, maison, cuisine, électro, kids et mode. Livraison au Bénin ou retrait en magasin.')

@section('content')
    <div class="mx-auto max-w-6xl px-4">
        {{-- Fil d'Ariane --}}
        <nav class="mt-4 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Fil d'Ariane">
            <a href="{{ route('home') }}" class="hover:text-emerald-brand">Accueil</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            @if ($category)
                <a href="{{ route('shop.index') }}" class="hover:text-emerald-brand">Boutique</a>
                <x-icon name="chevron-right" class="h-3 w-3" />
                <span class="text-ink" aria-current="page">{{ $category->name }}</span>
            @else
                <span class="text-ink" aria-current="page">Boutique</span>
            @endif
        </nav>

        {{-- Titre --}}
        <div class="mt-3 flex items-center gap-3">
            @if ($category)
                @if ($category->image)
                    <img
                        src="{{ $category->imageThumbUrl() }}"
                        alt=""
                        class="h-12 w-12 flex-none rounded-full bg-cream object-contain"
                    >
                @else
                    <span class="flex h-12 w-12 flex-none items-center justify-center rounded-full bg-gold-soft font-serif text-lg font-bold text-emerald-brand" aria-hidden="true">
                        {{ $category->monogram }}
                    </span>
                @endif
            @endif
            <div>
                <h1 class="font-serif text-2xl text-ink sm:text-3xl">
                    {{ $category ? $category->name : 'La boutique' }}
                </h1>
                <p class="mt-0.5 text-sm text-muted">
                    @if ($category)
                        Tous les produits du rayon {{ $category->name }}.
                    @else
                        Beauté, maison, cuisine, électro, kids et mode : trouvez votre bonheur.
                    @endif
                </p>
            </div>
        </div>

        {{-- Accès rapide aux rayons (sur mobile, les filtres par rayon ci-dessous suffisent) --}}
        @if (! $category && $categories->isNotEmpty())
            <section class="mt-5 hidden sm:block" aria-labelledby="shop-rayons-title">
                <div class="flex items-baseline justify-between gap-3">
                    <h2 id="shop-rayons-title" class="font-serif text-lg text-ink sm:text-xl">Rayons</h2>
                    <a href="{{ route('shop.categories') }}" class="link-emerald text-xs">Tous les rayons</a>
                </div>
                <div class="mt-2.5 grid grid-cols-3 gap-2.5 sm:grid-cols-6 sm:gap-3">
                    @foreach ($categories as $item)
                        @php $categoryThumb = $item->coverThumbUrl(); @endphp
                        <a
                            href="{{ route('shop.category', $item) }}"
                            class="flex flex-col items-center gap-1.5 rounded-xl border border-line bg-white px-2 py-3 text-center transition hover:border-emerald-brand hover:shadow-soft"
                        >
                            @if ($categoryThumb)
                                <img
                                    src="{{ $categoryThumb }}"
                                    alt=""
                                    loading="lazy"
                                    decoding="async"
                                    class="h-11 w-11 rounded-full border border-line bg-cream object-contain"
                                >
                            @else
                                <span class="flex h-11 w-11 items-center justify-center rounded-full bg-gold-soft font-serif text-base font-bold text-emerald-brand" aria-hidden="true">
                                    {{ $item->monogram }}
                                </span>
                            @endif
                            <span class="text-xs font-semibold text-ink">{{ $item->name }}</span>
                            <span class="text-xs text-muted">
                                {{ $item->products_count }} produit{{ $item->products_count > 1 ? 's' : '' }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Rayons (filtre) --}}
        <nav class="mt-4 -mx-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mt-5 sm:mx-0 sm:flex-wrap sm:px-0" aria-label="Filtrer par rayon">
            <a
                href="{{ route('shop.index', $query) }}"
                class="inline-flex min-h-[44px] flex-none items-center rounded-full border px-3.5 text-xs font-semibold transition-colors {{ ! $category ? 'border-emerald-brand bg-emerald-brand text-white' : 'border-line bg-white text-ink hover:border-emerald-brand hover:text-emerald-brand' }}"
                @if (! $category) aria-current="page" @endif
            >
                Tous
            </a>
            @foreach ($categories as $item)
                <a
                    href="{{ $categoryUrl($item) }}"
                    class="inline-flex min-h-[44px] flex-none items-center gap-1.5 rounded-full border px-3.5 text-xs font-semibold transition-colors {{ $category && $category->id === $item->id ? 'border-emerald-brand bg-emerald-brand text-white' : 'border-line bg-white text-ink hover:border-emerald-brand hover:text-emerald-brand' }}"
                    @if ($category && $category->id === $item->id) aria-current="page" @endif
                >
                    {{ $item->name }}
                </a>
            @endforeach
        </nav>

        {{-- Bandeau promotions (masqué s'il n'y en a pas ou si le filtre est déjà actif) --}}
        @if (! $promo && $promoCount > 0)
            <section class="mt-3 flex items-center justify-between gap-3 rounded-card border border-[#e6d39a] bg-gold-soft px-3 py-2.5 sm:mt-4 sm:px-4 sm:py-3.5" aria-labelledby="shop-promo-title">
                <div class="flex min-w-0 items-center gap-2.5 sm:items-start sm:gap-3">
                    <span class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-gold text-[#2b2408]">
                        <x-icon name="star" class="h-4 w-4" />
                    </span>
                    <div class="min-w-0">
                        <h2 id="shop-promo-title" class="font-serif text-sm leading-snug text-emerald-deep sm:text-base">Promotions en cours</h2>
                        <p class="mt-0.5 text-xs text-[#5c4d18]">
                            {{ $promoCount }} article{{ $promoCount > 1 ? 's' : '' }} à prix réduit{{ $promoCount > 1 ? 's' : '' }}<span class="hidden sm:inline">{{ $category ? ' dans le rayon '.$category->name : '' }}, tant qu'il en reste</span>.
                        </p>
                    </div>
                </div>
                <x-ui.button
                    href="{{ $category ? route('shop.category', ['category' => $category, 'promo' => 1]) : route('shop.index', ['promo' => 1]) }}"
                    variant="gold"
                    size="sm"
                    class="h-11 flex-none px-3 sm:h-9 sm:px-4"
                >
                    Voir les promotions
                </x-ui.button>
            </section>
        @endif

        {{-- Recherche, tri et filtres : sur mobile, le tri reste visible et les filtres avancés se déplient à la demande --}}
        <form
            id="recherche"
            method="GET"
            action="{{ $searchAction }}"
            x-data="{ filtersOpen: {{ $advancedFilterCount > 0 ? 'true' : 'false' }}, desktop: window.matchMedia('(min-width: 640px)').matches }"
            x-on:resize.window="desktop = window.matchMedia('(min-width: 640px)').matches"
            class="mt-3 scroll-mt-24 rounded-card border border-line bg-white p-3 sm:mt-4 sm:p-4"
            role="search"
        >
            <div class="flex items-center gap-2 rounded-[11px] border border-line bg-cream/50 px-3 py-1.5 focus-within:border-emerald-brand focus-within:ring-2 focus-within:ring-emerald-brand/20">
                <x-icon name="search" class="h-4 w-4 flex-none text-muted" />
                <label for="shop-search" class="sr-only">Rechercher un produit</label>
                <input
                    id="shop-search"
                    type="search"
                    name="q"
                    value="{{ $q }}"
                    maxlength="80"
                    placeholder="{{ $category ? 'Rechercher dans '.$category->name.'...' : 'Rechercher un produit...' }}"
                    class="min-h-[44px] w-full min-w-0 bg-transparent text-base text-ink placeholder:text-muted/80 focus:outline-none sm:text-sm"
                >
                <x-ui.button type="submit" size="sm" class="h-11 min-w-[44px] flex-none px-3 sm:px-4" aria-label="Rechercher">
                    <x-icon name="search" class="h-4 w-4 sm:hidden" />
                    <span class="hidden sm:inline">Rechercher</span>
                </x-ui.button>
            </div>

            <div class="mt-2.5 flex items-end gap-2">
                <label class="flex min-w-0 flex-1 flex-col gap-1 text-xs font-semibold tracking-wide text-muted uppercase sm:flex-none">
                    Trier par
                    <select name="tri" onchange="this.form.submit()" class="form-input h-11 w-full py-0 text-base font-semibold normal-case sm:h-10 sm:w-auto sm:text-xs">
                        @foreach ($sortOptions as $value => $label)
                            <option value="{{ $value }}" @selected($tri === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                <button
                    type="button"
                    class="inline-flex h-11 flex-none items-center gap-1.5 rounded-[10px] border border-line bg-white px-3.5 text-xs font-semibold text-ink transition-colors hover:border-emerald-brand hover:text-emerald-brand"
                    x-show="!desktop"
                    x-on:click="filtersOpen = !filtersOpen"
                    x-bind:aria-expanded="filtersOpen"
                    aria-controls="shop-filtres"
                >
                    <x-icon name="filter" class="h-4 w-4" />
                    Filtres
                    @if ($advancedFilterCount > 0)
                        <span class="inline-flex h-5 min-w-[20px] items-center justify-center rounded-full bg-emerald-brand px-1 text-xs font-bold text-white">{{ $advancedFilterCount }}</span>
                    @endif
                </button>
            </div>

            <div
                id="shop-filtres"
                x-show="filtersOpen || desktop"
                class="mt-2.5 flex flex-wrap items-end gap-x-3 gap-y-2.5 border-t border-line pt-2.5 sm:border-0 sm:pt-0"
            >
                <label class="flex flex-col gap-1 text-xs font-semibold tracking-wide text-muted uppercase">
                    Prix min (FCFA)
                    <input
                        type="number"
                        name="prix_min"
                        min="0"
                        step="500"
                        inputmode="numeric"
                        value="{{ $minPrice }}"
                        placeholder="0"
                        class="form-input h-11 w-28 py-0 text-base sm:h-10"
                    >
                </label>

                <label class="flex flex-col gap-1 text-xs font-semibold tracking-wide text-muted uppercase">
                    Prix max (FCFA)
                    <input
                        type="number"
                        name="prix_max"
                        min="0"
                        step="500"
                        inputmode="numeric"
                        value="{{ $maxPrice }}"
                        placeholder="Ex. 20000"
                        class="form-input h-11 w-32 py-0 text-base sm:h-10"
                    >
                </label>

                <label class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-[10px] border border-line bg-white px-3 text-xs font-semibold text-ink transition-colors hover:border-emerald-brand/50 has-[:checked]:border-emerald-brand has-[:checked]:bg-[#e2f3ec] has-[:checked]:text-emerald-brand sm:h-10">
                    <input
                        type="checkbox"
                        name="promo"
                        value="1"
                        class="h-4 w-4 accent-emerald-brand"
                        @checked($promo)
                        onchange="this.form.submit()"
                    >
                    En promotion
                </label>

                <x-ui.button type="submit" variant="outline" size="sm" class="h-11 px-4 sm:h-10">Appliquer</x-ui.button>
            </div>
        </form>

        {{-- Compteur de résultats --}}
        <div class="mt-4 flex items-center justify-between gap-3">
            <p class="text-sm text-muted" aria-live="polite">
                @if ($q !== '')
                    <span class="font-semibold text-ink">{{ $total }}</span>
                    {{ $total > 1 ? 'résultats' : 'résultat' }} pour « <span class="font-semibold text-ink">{{ $q }}</span> »
                    @if ($category) dans <span class="font-semibold text-ink">{{ $category->name }}</span> @endif
                @else
                    <span class="font-semibold text-ink">{{ $total }}</span>
                    {{ $total > 1 ? 'produits' : 'produit' }}
                    @if ($category) dans <span class="font-semibold text-ink">{{ $category->name }}</span> @endif
                @endif
            </p>
            @if ($hasActiveFilters)
                <a href="{{ $searchAction }}" class="link-emerald flex-none text-xs">Réinitialiser</a>
            @endif
        </div>

        {{-- Grille produits --}}
        @if ($products->isEmpty())
            <div class="mt-4">
                @if ($q !== '')
                    <x-ui.empty-state
                        icon="search"
                        :title="'Aucun résultat pour « '.$q.' »'"
                        text="Essayez un autre mot-clé ou parcourez les rayons de la boutique."
                    >
                        <x-ui.button href="{{ $searchAction }}" variant="outline" size="sm">
                            Voir tous les produits
                        </x-ui.button>
                        <x-ui.button href="{{ $whatsappUrl }}" target="_blank" rel="noopener" size="sm">
                            <x-icon name="whatsapp" class="h-4 w-4" />
                            Demander sur WhatsApp
                        </x-ui.button>
                    </x-ui.empty-state>
                @elseif ($hasActiveFilters)
                    <x-ui.empty-state
                        icon="box"
                        title="Aucun produit ne correspond à ces filtres"
                        text="Modifiez ou réinitialisez les filtres pour voir plus de produits."
                    >
                        <x-ui.button href="{{ $searchAction }}" variant="outline" size="sm">
                            Réinitialiser les filtres
                        </x-ui.button>
                    </x-ui.empty-state>
                @else
                    <x-ui.empty-state
                        icon="box"
                        :title="$category ? 'Ce rayon est encore vide' : 'Aucun produit pour le moment'"
                        text="De nouveaux produits arrivent bientôt. En attendant, écrivez-nous sur WhatsApp."
                    >
                        @if ($category)
                            <x-ui.button href="{{ route('shop.index') }}" variant="outline" size="sm">
                                Voir toute la boutique
                            </x-ui.button>
                        @endif
                        <x-ui.button href="{{ $whatsappUrl }}" target="_blank" rel="noopener" size="sm">
                            <x-icon name="whatsapp" class="h-4 w-4" />
                            WhatsApp
                        </x-ui.button>
                    </x-ui.empty-state>
                @endif
            </div>
        @else
            <div id="product-grid" class="mt-3 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                @foreach ($products as $product)
                    <x-product-card :product="$product" :href="route('product.show', $product)" />
                @endforeach
            </div>

            @if ($products->hasMorePages())
                <div class="mt-8 text-center" data-load-more>
                    <x-ui.button href="{{ $products->nextPageUrl() }}" variant="outline" size="lg" data-load-more-button class="w-full sm:w-auto">
                        Voir plus de produits
                        <x-icon name="chevron-right" class="h-4 w-4 flex-none" />
                    </x-ui.button>
                    <p class="mt-2 text-xs text-muted" data-load-more-count>{{ $products->count() }} sur {{ $products->total() }} produits</p>
                </div>
            @endif
        @endif

        {{-- Aide WhatsApp (masquée si aucun numéro n'est configuré) --}}
        @if ($store['whatsapp'] !== '')
            <section class="mt-8 mb-6 rounded-card border border-[#cfe6dd] bg-[#e2f3ec] p-5 sm:flex sm:items-center sm:justify-between sm:gap-6">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-emerald-brand text-white">
                        <x-icon name="whatsapp" class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 class="font-serif text-lg text-emerald-deep">Une question sur un article ?</h2>
                        <p class="mt-0.5 text-sm text-emerald-brand">
                            Écrivez-nous sur WhatsApp : nous vous répondons de {{ $store['hours'] }}.
                        </p>
                    </div>
                </div>
                <x-ui.button href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="mt-4 w-full sm:mt-0 sm:w-auto sm:flex-none">
                    Écrire sur WhatsApp
                </x-ui.button>
            </section>
        @endif
    </div>
@endsection
