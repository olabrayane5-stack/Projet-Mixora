@extends('layouts.client')

@section('title', 'Mon panier — '.$store['name'])
@section('meta_description', 'Votre panier '.$store['name'].' : vérifiez vos articles, les quantités et les frais de livraison avant de commander.')

@php
    $fcfa = fn (int|float $amount) => \App\Support\Format::fcfa($amount);
    $undo = session('cart_undo');
    $undoProductId = is_array($undo) ? (int) ($undo['product_id'] ?? 0) : 0;
    $canUndo = $undoProductId > 0 && ! \App\Support\Cart::has($undoProductId);
    $articleLabel = $itemCount > 1 ? 'articles' : 'article';
@endphp

@section('content')
    <div class="mx-auto max-w-6xl px-4">
        {{-- Fil d'Ariane --}}
        <nav class="mt-4 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Fil d'Ariane">
            <a href="{{ route('home') }}" class="hover:text-emerald-brand">Accueil</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span class="text-ink" aria-current="page">Mon panier</span>
        </nav>

        <div class="mt-3">
            <h1 class="font-serif text-2xl text-ink sm:text-3xl">
                Mon panier <span class="text-muted">({{ $itemCount }})</span>
            </h1>
            <p class="mt-0.5 text-sm text-muted">Vérifiez vos articles puis passez commande en quelques secondes.</p>
        </div>

        {{-- Annulation de la dernière suppression --}}
        @if ($canUndo)
            <x-ui.alert type="info" class="mt-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p>« {{ $undo['name'] ?? 'Produit' }} » a été retiré de votre panier.</p>
                    <form method="POST" action="{{ route('cart.restore') }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex min-h-[36px] items-center gap-1.5 rounded-[9px] border border-current bg-white px-3 text-xs font-semibold hover:bg-white/60"
                        >
                            <x-icon name="arrow-left" class="h-3.5 w-3.5" />
                            Annuler la suppression
                        </button>
                    </form>
                </div>
            </x-ui.alert>
        @endif

        {{-- Erreurs de formulaire (quantité invalide…) --}}
        @if ($errors->any())
            <x-ui.alert type="error" class="mt-4">
                <ul class="list-inside list-disc space-y-0.5">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        @if ($lines === [])
            {{-- Panier vide --}}
            <div class="mt-6">
                <x-ui.empty-state
                    icon="cart"
                    title="Votre panier est vide"
                    text="Parcourez la boutique et ajoutez vos envies : beauté, maison, cuisine, électro, kids et mode vous attendent."
                >
                    <x-ui.button href="{{ route('shop.index') }}">
                        <x-icon name="shop" class="h-4 w-4" />
                        Découvrir la boutique
                    </x-ui.button>
                    <x-ui.button href="{{ $whatsappUrl }}" target="_blank" rel="noopener" variant="whatsapp">
                        <x-icon name="whatsapp" class="h-4 w-4" />
                        Commander sur WhatsApp
                    </x-ui.button>
                </x-ui.empty-state>
            </div>
        @else
            <div class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,1fr)_360px] lg:items-start">
                <div class="space-y-3">
                    {{-- Barre « livraison offerte » --}}
                    <div class="rounded-[12px] border border-line bg-white p-3.5">
                        @if ($freeShipping)
                            <p class="flex items-center gap-2 text-sm font-semibold text-emerald-brand">
                                <x-icon name="check" class="h-4 w-4 flex-none" />
                                Livraison offerte débloquée !
                            </p>
                            <p class="mt-0.5 text-xs text-muted">
                                Votre commande atteint {{ $fcfa($threshold) }} : la livraison est offerte (le retrait en magasin reste toujours gratuit).
                            </p>
                        @else
                            <p class="text-sm text-ink">
                                Plus que <span class="font-bold text-emerald-brand">{{ $fcfa($remaining) }}</span> pour bénéficier de la livraison offerte.
                            </p>
                            <p class="mt-0.5 text-xs text-muted">
                                Livraison offerte dès {{ $fcfa($threshold) }} d'achat. Le retrait en magasin est toujours gratuit.
                            </p>
                        @endif
                        <div
                            class="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-cream"
                            role="progressbar"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-valuenow="{{ $progress }}"
                            aria-label="Progression vers la livraison offerte"
                        >
                            <div class="h-full rounded-full {{ $freeShipping ? 'bg-emerald-brand' : 'bg-gold' }}" style="width: {{ $progress }}%"></div>
                        </div>
                    </div>

                    {{-- Lignes du panier --}}
                    @foreach ($lines as $line)
                        @php
                            $product = $line['product'];
                            $available = $line['available'];
                            $image = $product->images->first();
                            $quantity = (int) $line['quantity'];
                            $stock = max(0, (int) $product->stock);
                            // Un produit masqué (ou d'un rayon masqué) n'a pas de fiche publique : pas de lien.
                            $viewable = $product->is_visible && $product->category !== null && $product->category->is_visible;
                            $thumbClass = 'flex h-16 w-16 flex-none items-center justify-center overflow-hidden rounded-[9px] bg-gradient-to-br from-[#efe9da] to-cream sm:h-20 sm:w-20';
                        @endphp

                        <article class="flex gap-3 rounded-[12px] border border-line bg-white p-3" aria-label="{{ $product->name }}">
                            @if ($viewable)
                                <a
                                    href="{{ route('product.show', $product) }}"
                                    class="{{ $thumbClass }}"
                                    tabindex="-1"
                                    aria-hidden="true"
                                >
                                    @if ($image)
                                        <img src="{{ $image->url() }}" alt="" loading="lazy" class="h-full w-full object-cover {{ $available ? '' : 'opacity-60 grayscale-[35%]' }}">
                                    @else
                                        <x-icon name="box" class="h-6 w-6 text-[#b9b2a0]" />
                                    @endif
                                </a>
                            @else
                                <span class="{{ $thumbClass }}" aria-hidden="true">
                                    @if ($image)
                                        <img src="{{ $image->url() }}" alt="" loading="lazy" class="h-full w-full object-cover opacity-60 grayscale-[35%]">
                                    @else
                                        <x-icon name="box" class="h-6 w-6 text-[#b9b2a0]" />
                                    @endif
                                </span>
                            @endif

                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-bold tracking-[1.2px] text-gold uppercase">{{ $product->category?->name }}</p>
                                        <h2 class="text-sm leading-snug font-semibold text-ink">
                                            @if ($viewable)
                                                <a href="{{ route('product.show', $product) }}" class="hover:text-emerald-brand">{{ $product->name }}</a>
                                            @else
                                                {{ $product->name }}
                                            @endif
                                        </h2>
                                        <p class="mt-0.5 text-[11px] text-muted">Unité : {{ $product->unit }}</p>
                                    </div>

                                    <form method="POST" action="{{ route('cart.remove', $product->id) }}" class="flex-none">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-[9px] border border-line bg-white text-muted transition-colors hover:border-[#c65b45] hover:text-[#c65b45]"
                                            aria-label="Retirer {{ $product->name }} du panier"
                                            title="Retirer du panier"
                                        >
                                            <x-icon name="trash" class="h-4 w-4" />
                                        </button>
                                    </form>
                                </div>

                                <div class="mt-2 flex flex-wrap items-center justify-between gap-x-3 gap-y-2">
                                    @if ($available)
                                        {{-- Sélecteur de quantité (max = stock) --}}
                                        <form
                                            method="POST"
                                            action="{{ route('cart.update', $product->id) }}"
                                            class="flex flex-none items-center rounded-[9px] border border-line bg-white"
                                            aria-label="Quantité pour {{ $product->name }}"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="button"
                                                onclick="const f = this.form; f.quantity.value = Math.max(1, (parseInt(f.quantity.value) || 1) - 1); f.submit();"
                                                class="flex h-9 w-9 items-center justify-center text-emerald-brand disabled:opacity-35"
                                                @disabled($quantity <= 1)
                                                aria-label="Diminuer la quantité de {{ $product->name }}"
                                            >
                                                <x-icon name="minus" class="h-3.5 w-3.5" />
                                            </button>
                                            <label for="cart-qty-{{ $product->id }}" class="sr-only">Quantité pour {{ $product->name }}</label>
                                            <input
                                                id="cart-qty-{{ $product->id }}"
                                                type="number"
                                                name="quantity"
                                                value="{{ $quantity }}"
                                                min="1"
                                                max="{{ $stock }}"
                                                inputmode="numeric"
                                                onchange="this.form.submit()"
                                                class="h-9 w-11 border-x border-line bg-white text-center text-xs font-bold text-ink focus:outline-none"
                                            >
                                            <button
                                                type="button"
                                                onclick="const f = this.form; f.quantity.value = Math.min({{ $stock }}, (parseInt(f.quantity.value) || 0) + 1); f.submit();"
                                                class="flex h-9 w-9 items-center justify-center text-emerald-brand disabled:opacity-35"
                                                @disabled($quantity >= $stock)
                                                aria-label="Augmenter la quantité de {{ $product->name }}"
                                            >
                                                <x-icon name="plus" class="h-3.5 w-3.5" />
                                            </button>
                                        </form>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#f6e7e4] px-2.5 py-1 text-[11px] font-semibold text-[#a4462f]">
                                            <x-icon name="close" class="h-3 w-3" />
                                            Plus disponible — à retirer
                                        </span>
                                    @endif

                                    <div class="text-right">
                                        <p class="text-sm font-bold text-emerald-brand">{{ $fcfa($product->price) }}</p>
                                        @if ($available && $quantity > 1)
                                            <p class="text-[11px] text-muted">Total ligne : {{ $fcfa($line['line_total']) }}</p>
                                        @endif
                                    </div>
                                </div>

                                @if ($available && $quantity >= $stock)
                                    <p class="mt-1.5 text-[11px] text-muted">Quantité maximale atteinte ({{ $stock }} en stock).</p>
                                @endif

                                @if (! $available)
                                    <p class="mt-1.5 text-[11px] text-[#a4462f]">
                                        Ce produit n'est plus disponible : il n'est pas compté dans le total.
                                    </p>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Récapitulatif --}}
                <aside class="lg:sticky lg:top-20 lg:self-start" aria-label="Récapitulatif du panier">
                    <div class="rounded-card border border-line bg-white p-4 sm:p-5">
                        <h2 class="font-serif text-lg text-ink">Récapitulatif</h2>

                        {{-- Estimation de la livraison selon la zone --}}
                        @if ($zones->isNotEmpty())
                            <form method="GET" action="{{ route('cart.index') }}" class="mt-3">
                                <label for="cart-zone" class="form-label">Livraison estimée</label>
                                <select id="cart-zone" name="zone" onchange="this.form.submit()" class="form-input h-11 py-0 text-sm">
                                    @foreach ($zones as $zone)
                                        <option value="{{ $zone->id }}" @selected($selectedZone && $selectedZone->id === $zone->id)>
                                            {{ $zone->name }} — {{ $fcfa($zone->fee) }}
                                        </option>
                                    @endforeach
                                </select>
                                <noscript>
                                    <button type="submit" class="link-emerald mt-2 text-xs">Mettre à jour l'estimation</button>
                                </noscript>
                            </form>
                        @else
                            <p class="mt-3 text-xs text-muted">Les zones de livraison seront précisées à l'étape suivante.</p>
                        @endif

                        <dl class="mt-4 space-y-2 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-muted">Sous-total ({{ $itemCount }} {{ $articleLabel }})</dt>
                                <dd class="font-semibold text-ink">{{ $fcfa($subtotal) }}</dd>
                            </div>
                            <div class="flex items-start justify-between gap-3">
                                <dt class="text-muted">
                                    Livraison
                                    @if ($selectedZone)
                                        <span class="block text-[11px]">({{ $selectedZone->name }})</span>
                                    @endif
                                </dt>
                                <dd class="font-semibold {{ $freeShipping ? 'text-emerald-brand' : 'text-ink' }}">
                                    @if ($freeShipping)
                                        Offerte
                                    @elseif ($selectedZone)
                                        {{ $fcfa($deliveryFee) }}
                                    @else
                                        —
                                    @endif
                                </dd>
                            </div>
                            <div class="flex items-center justify-between gap-3 border-t border-dashed border-line pt-3">
                                <dt class="font-bold text-ink">Total</dt>
                                <dd class="text-base font-bold text-emerald-brand">{{ $fcfa($total) }}</dd>
                            </div>
                        </dl>
                        <p class="mt-1.5 text-[11px] text-muted">
                            Frais estimés : la zone exacte (ou le retrait magasin gratuit) est confirmée à l'étape suivante.
                        </p>

                        {{-- Code promo : emplacement réservé, actif en V2 (cahier des charges §5.4) --}}
                        <div class="mt-4 rounded-[10px] border border-dashed border-line bg-cream/60 p-3">
                            <div class="flex items-center justify-between gap-2">
                                <label for="promo-code" class="text-[11px] font-bold tracking-[1.2px] text-muted uppercase">Code promo</label>
                                <span class="rounded-full bg-gold-soft px-2 py-0.5 text-[10px] font-bold text-[#7a6114]">V2</span>
                            </div>
                            <div class="mt-2 flex gap-2">
                                <input
                                    id="promo-code"
                                    type="text"
                                    disabled
                                    placeholder="Bientôt disponible"
                                    class="form-input h-10 min-w-0 flex-1 py-0 text-xs disabled:cursor-not-allowed disabled:bg-white/70"
                                >
                                <button
                                    type="button"
                                    disabled
                                    class="inline-flex h-10 flex-none items-center rounded-[10px] border border-line bg-white px-3 text-xs font-semibold text-muted disabled:cursor-not-allowed"
                                >
                                    Appliquer
                                </button>
                            </div>
                        </div>

                        <div class="mt-4 space-y-2">
                            @if ($store['is_open'])
                                <x-ui.button href="{{ route('checkout.index') }}" size="lg" class="w-full">
                                    <x-icon name="lock" class="h-4 w-4" />
                                    Commander
                                </x-ui.button>
                            @else
                                <x-ui.button variant="ghost" size="lg" class="w-full" disabled>
                                    <x-icon name="clock" class="h-4 w-4" />
                                    Commander (boutique fermée)
                                </x-ui.button>
                                <p class="text-center text-[11px] text-muted">
                                    Réouverture à {{ $store['hours'] }} — écrivez-nous sur WhatsApp en attendant.
                                </p>
                            @endif
                            <x-ui.button href="{{ route('shop.index') }}" variant="ghost" class="w-full">
                                Continuer mes achats
                            </x-ui.button>
                        </div>

                        <p class="mt-3 flex items-center justify-center gap-1.5 text-center text-[11px] text-muted">
                            <x-icon name="truck" class="h-3.5 w-3.5 text-emerald-brand" />
                            Livraison offerte dès {{ $fcfa($threshold) }}
                        </p>
                    </div>
                </aside>
            </div>

            {{-- Suggestions hors panier --}}
            @if ($suggestions->isNotEmpty())
                <section class="mt-10" aria-label="Vous aimerez aussi">
                    <div class="flex items-baseline justify-between gap-3">
                        <h2 class="font-serif text-xl text-ink sm:text-2xl">Vous aimerez aussi</h2>
                        <a href="{{ route('shop.index') }}" class="link-emerald text-xs">Toute la boutique</a>
                    </div>

                    <div class="mt-3 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                        @foreach ($suggestions as $suggestion)
                            <x-product-card :product="$suggestion" :href="route('product.show', $suggestion)" />
                        @endforeach
                    </div>
                </section>
            @endif
        @endif
    </div>
@endsection
