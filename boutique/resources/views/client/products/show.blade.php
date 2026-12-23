@extends('layouts.client')

@php
    $fcfa = fn (int|float $amount) => \App\Support\Format::fcfa($amount);
    $outOfStock = $product->isOutOfStock();
    $lowStock = $product->isLowStock($lowStockThreshold);
    $discount = $product->discountPercent();
    $firstImage = $images->first();
    $ogImage = $firstImage?->url();
    $description = trim((string) $product->description);
    $plainDescription = trim(preg_replace('/\s+/', ' ', strip_tags($description)) ?? '');
    $metaDescription = \Illuminate\Support\Str::limit(
        $plainDescription !== '' ? $plainDescription : $product->name.' disponible chez '.$store['name'].'.',
        155
    );
@endphp

@section('title', $product->name.' — '.$product->category->name.' | '.$store['name'])
@section('meta_description', $metaDescription)
@section('og_title', $product->name.' — '.$store['name'])
@section('og_type', 'product')
@if ($ogImage)
    @section('og_image', $ogImage)
@endif

@section('content')
    <div class="mx-auto max-w-6xl px-4">
        {{-- Fil d'Ariane --}}
        <nav class="mt-4 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Fil d'Ariane">
            <a href="{{ route('home') }}" class="hover:text-emerald-brand">Accueil</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <a href="{{ route('shop.category', $product->category) }}" class="hover:text-emerald-brand">{{ $product->category->name }}</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span class="text-ink" aria-current="page">{{ $product->name }}</span>
        </nav>

        <div class="mt-4 grid gap-6 lg:grid-cols-2 lg:gap-8">
            {{-- Galerie photos (5 maximum) --}}
            <section aria-label="Photos du produit" x-data="{ active: 0 }">
                <div class="relative aspect-square overflow-hidden rounded-card border border-line bg-gradient-to-br from-[#efe9da] to-cream">
                    @if ($images->isEmpty())
                        <div class="flex h-full w-full flex-col items-center justify-center gap-2 text-[#a79f8b]" aria-hidden="true">
                            <x-icon name="box" class="h-12 w-12" />
                            <span class="text-xs font-semibold tracking-[2px] uppercase">Photo à venir</span>
                        </div>
                    @else
                        @foreach ($images as $index => $image)
                            <img
                                src="{{ $image->url() }}"
                                alt="{{ $product->name }} — photo {{ $index + 1 }}"
                                x-show="active === {{ $index }}"
                                @if ($index > 0) x-cloak @endif
                                loading="{{ $index === 0 ? 'eager' : 'lazy' }}"
                                class="absolute inset-0 h-full w-full object-cover {{ $outOfStock ? 'opacity-70 grayscale-[25%]' : '' }}"
                            >
                        @endforeach
                    @endif

                    <div class="absolute top-3 left-3 flex flex-wrap gap-1.5">
                        @if ($product->is_new)
                            <span class="rounded-full bg-gold px-2.5 py-0.5 text-[10px] font-bold tracking-wide text-white uppercase">Nouveau</span>
                        @endif
                        @if ($discount)
                            <span class="rounded-full bg-[#a4462f] px-2.5 py-0.5 text-[10px] font-bold tracking-wide text-white">-{{ $discount }} %</span>
                        @endif
                    </div>

                    @if ($outOfStock)
                        <div class="absolute inset-x-0 bottom-0 bg-white/90 px-4 py-2 text-center text-xs font-bold tracking-[1.5px] text-[#a4462f] uppercase">
                            Produit épuisé
                        </div>
                    @endif
                </div>

                @if ($images->count() > 1)
                    <div class="mt-3 flex gap-2 overflow-x-auto pb-1">
                        @foreach ($images as $index => $image)
                            <button
                                type="button"
                                x-on:click="active = {{ $index }}"
                                class="h-16 w-16 flex-none overflow-hidden rounded-[10px] border-2 bg-cream transition-colors"
                                :class="active === {{ $index }} ? 'border-emerald-brand' : 'border-transparent hover:border-line'"
                                :aria-pressed="active === {{ $index }} ? 'true' : 'false'"
                                aria-label="Afficher la photo {{ $index + 1 }}"
                            >
                                <img src="{{ $image->url() }}" alt="" loading="lazy" class="h-full w-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Informations et achat --}}
            <section>
                <a
                    href="{{ route('shop.category', $product->category) }}"
                    class="text-[11px] font-bold tracking-[1.5px] text-gold uppercase hover:text-emerald-brand"
                >
                    {{ $store['name'] }} {{ $product->category->name }}
                </a>

                <h1 class="mt-1 font-serif text-2xl leading-tight text-ink sm:text-3xl">{{ $product->name }}</h1>

                <div class="mt-3 flex flex-wrap items-baseline gap-x-3 gap-y-1">
                    <p class="text-2xl font-bold text-emerald-brand sm:text-[26px]">{{ $fcfa($product->price) }}</p>
                    @if ($product->hasPromotion())
                        <p class="text-sm text-muted line-through" aria-label="Ancien prix">{{ $fcfa($product->old_price) }}</p>
                        @if ($discount)
                            <span class="rounded-full bg-[#a4462f] px-2 py-0.5 text-[10px] font-bold text-white">-{{ $discount }} %</span>
                        @endif
                    @endif
                </div>
                @if ($product->hasPromotion())
                    <p class="mt-1 text-xs font-semibold text-[#a4462f]">
                        Vous économisez {{ $fcfa($product->old_price - $product->price) }} sur cet article.
                    </p>
                @endif
                <p class="mt-1 text-xs text-muted">Unité : {{ $product->unit }}</p>

                {{-- Disponibilité : produit épuisé (pour les produits en stock, l'indicateur est à côté de la quantité) --}}
                @if ($outOfStock)
                    <p class="mt-4">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#f6e7e4] px-3 py-1 text-xs font-semibold text-[#a4462f]">
                            <x-icon name="close" class="h-3.5 w-3.5" />
                            Épuisé — produit momentanément indisponible
                        </span>
                    </p>
                @endif

                {{-- Emplacement variantes (V2) --}}
                <div class="mt-4 flex items-start gap-2 rounded-[10px] border border-dashed border-line bg-white/60 px-3 py-2 text-xs text-muted">
                    <x-icon name="grid" class="mt-0.5 h-4 w-4 flex-none text-emerald-brand" />
                    <span>Déclinaisons (contenance, taille, parfum…) : proposées prochainement.</span>
                </div>

                {{-- Quantité et ajout au panier --}}
                @if ($outOfStock)
                    <div class="mt-5 space-y-2">
                        <x-ui.button variant="ghost" size="lg" class="w-full" disabled>
                            <x-icon name="cart" class="h-4 w-4" />
                            Produit épuisé
                        </x-ui.button>
                        <x-ui.button href="{{ $productWhatsappUrl }}" target="_blank" rel="noopener" variant="whatsapp" size="lg" class="w-full">
                            <x-icon name="whatsapp" class="h-5 w-5" />
                            Me prévenir sur WhatsApp
                        </x-ui.button>
                    </div>
                @else
                    <form
                        method="POST"
                        action="{{ route('cart.add') }}"
                        class="mt-4"
                        x-data="{ qty: 1, max: {{ max(1, (int) $product->stock) }} }"
                        x-on:submit="qty = Math.min(Math.max(1, parseInt(qty) || 1), max)"
                    >
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">

                        {{-- Quantité à gauche, disponibilité à droite (maquette 03 - Fiche produit) --}}
                        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2">
                            <div class="flex flex-none items-center rounded-[10px] border border-line bg-white">
                                <button
                                    type="button"
                                    x-on:click="qty = Math.max(1, qty - 1)"
                                    :disabled="qty <= 1"
                                    class="flex h-11 w-11 items-center justify-center text-lg font-bold text-emerald-brand disabled:opacity-40"
                                    aria-label="Diminuer la quantité"
                                >
                                    −
                                </button>
                                <label for="quantity" class="sr-only">Quantité</label>
                                <input
                                    id="quantity"
                                    type="number"
                                    name="quantity"
                                    x-model.number="qty"
                                    min="1"
                                    max="{{ $product->stock }}"
                                    value="1"
                                    inputmode="numeric"
                                    class="h-11 w-12 border-x border-line bg-white text-center text-sm font-bold text-ink focus:outline-none"
                                >
                                <button
                                    type="button"
                                    x-on:click="qty = Math.min(max, qty + 1)"
                                    :disabled="qty >= max"
                                    class="flex h-11 w-11 items-center justify-center text-lg font-bold text-emerald-brand disabled:opacity-40"
                                    aria-label="Augmenter la quantité"
                                >
                                    +
                                </button>
                            </div>

                            @if ($lowStock)
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#7a6114]">
                                    <x-icon name="clock" class="h-3.5 w-3.5" />
                                    Plus que {{ $product->stock }} en stock
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-brand">
                                    <x-icon name="check" class="h-3.5 w-3.5" />
                                    En stock ({{ $product->stock }})
                                </span>
                            @endif
                        </div>

                        <x-ui.button type="submit" size="lg" class="mt-3 w-full">
                            <x-icon name="cart" class="h-4 w-4 flex-none" />
                            Ajouter au panier
                        </x-ui.button>
                        <p class="mt-1.5 text-[11px] text-muted">Quantité maximale : {{ $product->stock }} (stock disponible).</p>
                    </form>

                    <x-ui.button href="{{ $productWhatsappUrl }}" target="_blank" rel="noopener" variant="whatsapp" size="lg" class="mt-2 w-full">
                        <x-icon name="whatsapp" class="h-5 w-5" />
                        Commander sur WhatsApp
                    </x-ui.button>
                @endif

                {{-- Partage (petit geste qui fait circuler le produit) --}}
                <p class="mt-2 text-center text-xs">
                    <a
                        href="https://wa.me/?text={{ rawurlencode($product->name.' — '.route('product.show', $product)) }}"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1.5 text-muted hover:text-emerald-brand"
                    >
                        <x-icon name="whatsapp" class="h-3.5 w-3.5" />
                        Partager ce produit sur WhatsApp
                    </a>
                </p>

                {{-- Réassurance : livraison, retrait, paiement (données réelles des réglages) --}}
                <ul class="mt-5 space-y-2.5 rounded-card border border-line bg-white p-4 text-xs text-muted">
                    <li class="flex items-start gap-2">
                        <x-icon name="truck" class="mt-0.5 h-4 w-4 flex-none text-emerald-brand" />
                        <span>
                            Livraison
                            @if ($zones->isNotEmpty())
                                : {{ $zones->map(fn ($zone) => $zone->name.' '.$fcfa($zone->fee))->implode(' · ') }}.
                            @else
                                au Bénin.
                            @endif
                            <span class="block">Offerte dès {{ $fcfa($store['free_shipping_threshold']) }} d'achat.</span>
                        </span>
                    </li>
                    <li class="flex items-start gap-2">
                        <x-icon name="shop" class="mt-0.5 h-4 w-4 flex-none text-emerald-brand" />
                        <span>Retrait en magasin gratuit - ouvert {{ $store['hours'] }}, {{ $store['address'] }}.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <x-icon name="lock" class="mt-0.5 h-4 w-4 flex-none text-emerald-brand" />
                        <span>
                            Paiement :
                            @forelse ($paymentMethods as $method)
                                <span class="rounded-full bg-cream px-1.5 py-0.5 font-semibold text-ink">{{ $method->label() }}</span>
                            @empty
                                à confirmer avec le magasin
                            @endforelse
                            <span class="block">Confirmé avec le magasin sur WhatsApp après la commande.</span>
                        </span>
                    </li>
                </ul>
            </section>
        </div>

        {{-- Description --}}
        <section class="mt-8">
            <h2 class="font-serif text-xl text-ink">Description</h2>
            <div class="mt-2 rounded-card border border-line bg-white p-5 text-sm leading-relaxed text-ink">
                @if ($description !== '')
                    <p class="whitespace-pre-line">{{ $description }}</p>
                @else
                    <p class="text-muted">Description à venir pour ce produit.</p>
                @endif
            </div>
        </section>

        {{-- Vus récemment (hors produit courant) --}}
        <x-recently-viewed :products="$recentProducts" class="mt-10" />

        {{-- Produits similaires (même rayon) --}}
        @if ($similarProducts->isNotEmpty())
            <section class="mt-10">
                <div class="flex flex-wrap items-baseline justify-between gap-3">
                    <h2 class="font-serif text-xl text-ink sm:text-2xl">Vous aimerez aussi</h2>
                    <a href="{{ route('shop.category', $product->category) }}" class="link-emerald text-xs">
                        Tout le rayon {{ $product->category->name }}
                    </a>
                </div>

                <div class="mt-3 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                    {{-- Maquette 03 : cartes similaires sans bouton « Ajouter » (elles mènent à la fiche du produit). --}}
                    @foreach ($similarProducts as $similar)
                        <x-product-card :product="$similar" :href="route('product.show', $similar)" :quick-add="false" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection

@push('structured_data')
    @php
        // Données structurées schema.org du produit (SEO).
        $productSchema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'description' => $plainDescription !== '' ? \Illuminate\Support\Str::limit($plainDescription, 300) : null,
            'sku' => $product->slug,
            'brand' => ['@type' => 'Brand', 'name' => $store['name']],
            'category' => $product->category?->name,
            'image' => $images->isNotEmpty() ? $images->map(fn ($image) => $image->url())->values()->all() : null,
            'offers' => [
                '@type' => 'Offer',
                'url' => route('product.show', $product),
                'priceCurrency' => 'XOF',
                'price' => $product->price,
                'availability' => $outOfStock ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock',
                'itemCondition' => 'https://schema.org/NewCondition',
                'seller' => ['@type' => 'Store', 'name' => $store['name']],
            ],
        ], fn ($value) => $value !== null);
    @endphp
    <script type="application/ld+json">{!! json_encode($productSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush
