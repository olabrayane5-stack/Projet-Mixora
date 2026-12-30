@extends('layouts.client')

@section('title', 'Commander — '.$store['name'])
@section('meta_description', 'Finalisez votre commande '.$store['name'].' : informations de livraison ou retrait en magasin, puis choix du paiement.')

@php
    $fcfa = fn (int|float $amount) => \App\Support\Format::fcfa($amount);
    $articleLabel = $summary['item_count'] > 1 ? 'articles' : 'article';
@endphp

@section('content')
    <div class="mx-auto max-w-6xl px-4" x-data="checkoutForm(@js($formConfig))">
        {{-- Fil d'Ariane --}}
        <nav class="mt-4 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Fil d'Ariane">
            <a href="{{ route('home') }}" class="hover:text-emerald-brand">Accueil</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <a href="{{ route('cart.index') }}" class="hover:text-emerald-brand">Mon panier</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span class="text-ink" aria-current="page">Commander</span>
        </nav>

        <div class="mt-3 flex items-center gap-3">
            <a
                href="{{ route('cart.index') }}"
                class="inline-flex h-11 w-11 flex-none items-center justify-center rounded-[9px] border border-line bg-white text-ink hover:bg-cream"
                aria-label="Retour au panier"
            >
                <x-icon name="arrow-left" class="h-4 w-4" />
            </a>
            <div>
                <h1 class="font-serif text-2xl text-ink sm:text-3xl">Commander</h1>
                <p class="mt-0.5 text-sm text-muted">Étape 1 sur 3 — vos informations et le mode de réception.</p>
            </div>
        </div>

        <x-checkout.stepper :step="1" class="mt-4 max-w-xl" />

        <form
            id="checkout-info-form"
            method="POST"
            action="{{ route('checkout.info') }}"
            class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,1fr)_360px] lg:items-start"
            x-on:submit="touched = { name: true, phone: true, email: true, zone_id: true, address: true, landmark: true, notes: true }"
        >
            @csrf

            <div class="space-y-4">
                {{-- Vos informations --}}
                <section class="rounded-card border border-line bg-white p-4 sm:p-5" aria-labelledby="checkout-info-title">
                    <h2 id="checkout-info-title" class="font-serif text-lg text-ink">Vos informations</h2>
                    <p class="mt-0.5 text-xs text-muted">Le téléphone WhatsApp nous sert à confirmer votre commande et à vous joindre pour la livraison.</p>

                    <div class="mt-4 space-y-4">
                        <div>
                            <label for="checkout-name" class="form-label">
                                Nom complet <span class="text-[#a4462f]" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="checkout-name"
                                name="name"
                                type="text"
                                x-model="fields.name"
                                x-on:blur="touch('name')"
                                value="{{ $values['name'] }}"
                                autocomplete="name"
                                maxlength="120"
                                required
                                class="form-input"
                                :class="error('name') ? 'border-[#c65b45]' : ''"
                                placeholder="Ex. : Adjoa Sossou"
                            >
                            @error('name')
                                <p class="form-error" x-show="!error('name')">{{ $message }}</p>
                            @enderror
                            <p class="form-error" x-cloak x-show="error('name')" x-text="error('name')"></p>
                        </div>

                        <div>
                            <label for="checkout-phone" class="form-label">
                                Téléphone / WhatsApp <span class="text-[#a4462f]" aria-hidden="true">*</span>
                            </label>
                            <div class="flex [&_input]:rounded-l-none">
                                <span class="inline-flex flex-none items-center rounded-l-[10px] border border-r-0 border-line bg-cream px-3 text-sm font-semibold text-ink" aria-hidden="true">+229</span>
                                <input
                                    id="checkout-phone"
                                    name="phone"
                                    type="tel"
                                    x-model="fields.phone"
                                    x-on:blur="touch('phone')"
                                    value="{{ $values['phone'] }}"
                                    autocomplete="tel-national"
                                    inputmode="tel"
                                    maxlength="24"
                                    required
                                    class="form-input"
                                    :class="error('phone') ? 'border-[#c65b45]' : ''"
                                    placeholder="01 97 00 00 00"
                                    aria-describedby="checkout-phone-hint"
                                >
                            </div>
                            <p id="checkout-phone-hint" class="mt-1 text-xs text-muted">8 à 10 chiffres, sans l'indicatif +229.</p>
                            @error('phone')
                                <p class="form-error" x-show="!error('phone')">{{ $message }}</p>
                            @enderror
                            <p class="form-error" x-cloak x-show="error('phone')" x-text="error('phone')"></p>
                        </div>

                        <div>
                            <label for="checkout-email" class="form-label">Email <span class="font-normal normal-case tracking-normal text-muted">(facultatif)</span></label>
                            <input
                                id="checkout-email"
                                name="email"
                                type="email"
                                x-model="fields.email"
                                x-on:blur="touch('email')"
                                value="{{ $values['email'] }}"
                                autocomplete="email"
                                maxlength="190"
                                class="form-input"
                                :class="error('email') ? 'border-[#c65b45]' : ''"
                                placeholder="vous@exemple.bj"
                            >
                            @error('email')
                                <p class="form-error" x-show="!error('email')">{{ $message }}</p>
                            @enderror
                            <p class="form-error" x-cloak x-show="error('email')" x-text="error('email')"></p>
                        </div>
                    </div>
                </section>

                {{-- Mode de réception --}}
                <section class="rounded-card border border-line bg-white p-4 sm:p-5" aria-labelledby="checkout-mode-title">
                    <h2 id="checkout-mode-title" class="font-serif text-lg text-ink">Mode de réception</h2>

                    <div class="mt-3 grid grid-cols-2 gap-2" role="radiogroup" aria-label="Mode de réception">
                        <label
                            class="cursor-pointer rounded-[10px] border px-3 py-3 text-center text-sm font-semibold transition-colors has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-emerald-brand/40"
                            :class="mode === 'delivery' ? 'border-emerald-brand bg-emerald-brand text-white' : 'border-line bg-white text-ink hover:bg-cream'"
                        >
                            <input type="radio" name="mode" value="{{ \App\Enums\OrderMode::Delivery->value }}" x-model="mode" class="sr-only" @checked($mode === \App\Enums\OrderMode::Delivery->value)>
                            Livraison
                        </label>
                        <label
                            class="cursor-pointer rounded-[10px] border px-3 py-3 text-center text-sm font-semibold transition-colors has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-emerald-brand/40"
                            :class="mode === 'pickup' ? 'border-emerald-brand bg-emerald-brand text-white' : 'border-line bg-white text-ink hover:bg-cream'"
                        >
                            <input type="radio" name="mode" value="{{ \App\Enums\OrderMode::Pickup->value }}" x-model="mode" class="sr-only" @checked($mode === \App\Enums\OrderMode::Pickup->value)>
                            Retrait magasin
                        </label>
                    </div>
                    @error('mode')
                        <p class="form-error">{{ $message }}</p>
                    @enderror

                    {{-- Champs livraison --}}
                    <div class="mt-4 space-y-4" x-show="isDelivery" x-cloak>
                        <div>
                            <label for="checkout-zone" class="form-label">
                                Ville / zone de livraison <span class="text-[#a4462f]" aria-hidden="true">*</span>
                            </label>
                            <select
                                id="checkout-zone"
                                name="zone_id"
                                x-model="zoneId"
                                class="form-input h-11 py-0 text-base sm:text-sm"
                                :class="error('zone_id') ? 'border-[#c65b45]' : ''"
                            >
                                <option value="">Choisir ma zone…</option>
                                @foreach ($zones as $zone)
                                    <option value="{{ $zone->id }}" @selected($selectedZone && $selectedZone->id === $zone->id)>
                                        {{ $zone->name }} — {{ $fcfa($zone->fee) }}
                                    </option>
                                @endforeach
                            </select>
                            @if ($zones->isEmpty())
                                <p class="mt-1 text-xs text-[#a4462f]">Aucune zone de livraison n'est disponible pour le moment. Choisissez le retrait en magasin ou contactez-nous sur WhatsApp.</p>
                            @else
                                <p class="mt-1 text-xs text-muted">Frais offerts dès {{ $fcfa($summary['threshold']) }} d'achat.</p>
                            @endif
                            @error('zone_id')
                                <p class="form-error" x-show="!error('zone_id')">{{ $message }}</p>
                            @enderror
                            <p class="form-error" x-cloak x-show="error('zone_id')" x-text="error('zone_id')"></p>
                        </div>

                        <div>
                            <label for="checkout-address" class="form-label">
                                Quartier, adresse <span class="text-[#a4462f]" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="checkout-address"
                                name="address"
                                type="text"
                                x-model="fields.address"
                                x-on:blur="touch('address')"
                                value="{{ $values['address'] }}"
                                autocomplete="street-address"
                                maxlength="190"
                                class="form-input"
                                :class="error('address') ? 'border-[#c65b45]' : ''"
                                placeholder="Ex. : Quartier Djègan-Kpèvi, rue de l'église"
                            >
                            @error('address')
                                <p class="form-error" x-show="!error('address')">{{ $message }}</p>
                            @enderror
                            <p class="form-error" x-cloak x-show="error('address')" x-text="error('address')"></p>
                        </div>

                        <div>
                            <label for="checkout-landmark" class="form-label">
                                Repère pour le livreur <span class="text-[#a4462f]" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="checkout-landmark"
                                name="landmark"
                                type="text"
                                x-model="fields.landmark"
                                x-on:blur="touch('landmark')"
                                value="{{ $values['landmark'] }}"
                                maxlength="190"
                                class="form-input"
                                :class="error('landmark') ? 'border-[#c65b45]' : ''"
                                placeholder="Ex. : en face de la pharmacie, à côté de la station"
                            >
                            @error('landmark')
                                <p class="form-error" x-show="!error('landmark')">{{ $message }}</p>
                            @enderror
                            <p class="form-error" x-cloak x-show="error('landmark')" x-text="error('landmark')"></p>
                        </div>
                    </div>

                    {{-- Notes --}}
                    <div class="mt-4">
                        <label for="checkout-notes" class="form-label">Notes pour le livreur <span class="font-normal normal-case tracking-normal text-muted">(facultatif)</span></label>
                        <textarea
                            id="checkout-notes"
                            name="notes"
                            rows="3"
                            x-model="fields.notes"
                            x-on:blur="touch('notes')"
                            maxlength="500"
                            class="form-input"
                            :class="error('notes') ? 'border-[#c65b45]' : ''"
                            placeholder="Ex. : appeler à l'arrivée, livrer après 17h…"
                        >{{ $values['notes'] }}</textarea>
                        @error('notes')
                            <p class="form-error" x-show="!error('notes')">{{ $message }}</p>
                        @enderror
                        <p class="form-error" x-cloak x-show="error('notes')" x-text="error('notes')"></p>
                    </div>

                    {{-- Repère retrait / livraison (maquette 05) --}}
                    <div class="mt-4 rounded-[10px] border border-dashed border-line bg-cream/70 px-3.5 py-2.5 text-xs text-muted">
                        <p x-show="isDelivery" @if ($mode !== \App\Enums\OrderMode::Delivery->value) x-cloak @endif>
                            Livraison à {{ $store['address'] }} et dans tout le Bénin : les frais dépendent de votre zone et sont offerts dès {{ $fcfa($summary['threshold']) }} d'achat.
                        </p>
                        <p x-show="!isDelivery" @if ($mode !== \App\Enums\OrderMode::Pickup->value) x-cloak @endif>
                            Retrait magasin : {{ $store['name'] }}, {{ $store['address'] }} — ouvert {{ $store['hours'] }}. Vous payez d'abord (sur WhatsApp ou en magasin), vous gardez votre reçu, puis vous venez le présenter au magasin pour prendre votre colis. Retrait gratuit.
                        </p>
                    </div>
                </section>
            </div>

            {{-- Récapitulatif + validation --}}
            <aside class="lg:sticky lg:top-20 lg:self-start" aria-label="Récapitulatif de la commande">
                <div class="rounded-card border border-line bg-white p-4 sm:p-5">
                    <h2 class="font-serif text-lg text-ink">Récapitulatif</h2>

                    <ul class="mt-3 divide-y divide-line text-xs">
                        @foreach ($lines as $line)
                            <li class="flex items-start justify-between gap-3 py-2">
                                <span class="text-ink">
                                    <span class="font-semibold">{{ $line['quantity'] }} ×</span> {{ $line['product']->name }}
                                </span>
                                <span class="flex-none font-semibold text-ink">{{ $fcfa($line['line_total']) }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <dl class="mt-2 space-y-1.5 border-t border-dashed border-line pt-3 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Sous-total ({{ $summary['item_count'] }} {{ $articleLabel }})</dt>
                            <dd class="font-semibold text-ink">{{ $fcfa($summary['subtotal']) }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <dt class="text-muted" x-text="isDelivery ? ('Livraison' + (selectedZone ? ' — ' + selectedZone.name : '')) : 'Retrait en magasin'">
                                Livraison{{ $selectedZone ? ' — '.$selectedZone->name : '' }}
                            </dt>
                            <dd class="flex-none text-right font-semibold">
                                <span x-show="!isDelivery" class="text-emerald-brand">Gratuit</span>
                                <span x-show="isDelivery" class="text-emerald-brand" x-cloak>Offerte</span>
                                <span x-show="isDelivery && !freeShipping && selectedZone" x-text="format(deliveryFee)" x-cloak>—</span>
                                <span x-show="isDelivery && !freeShipping && !selectedZone" class="text-muted" x-cloak>—</span>
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 border-t border-dashed border-line pt-2.5">
                            <dt class="font-bold text-ink">Total</dt>
                            <dd class="text-base font-bold text-emerald-brand" x-text="format(total)">{{ $fcfa($summary['total']) }}</dd>
                        </div>
                    </dl>
                    <p class="mt-1.5 text-xs text-muted">Frais de livraison estimés ; le retrait en magasin est toujours gratuit.</p>

                    <div class="mt-4 space-y-2">
                        <x-ui.button type="submit" form="checkout-info-form" size="lg" class="w-full">
                            Continuer vers le paiement
                            <x-icon name="chevron-right" class="h-4 w-4 flex-none" />
                        </x-ui.button>
                        <x-ui.button href="{{ route('cart.index') }}" variant="ghost" class="w-full">
                            Retour au panier
                        </x-ui.button>
                    </div>

                    <p class="mt-3 flex items-start justify-center gap-1.5 text-center text-xs text-muted">
                        <x-icon name="lock" class="mt-0.5 h-3.5 w-3.5 flex-none text-emerald-brand" />
                        Aucun paiement en ligne : la commande est confirmée avec le magasin sur WhatsApp.
                    </p>
                </div>
            </aside>
        </form>
    </div>
@endsection
