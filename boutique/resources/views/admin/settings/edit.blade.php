@extends('layouts.admin')

@section('title', 'Réglages du magasin')

@section('heading', 'Réglages du magasin')

@section('subheading')
    Informations affichées sur la boutique : coordonnées, livraison, paiements et réseaux sociaux.
@endsection

@section('content')
    @php
        $val = fn (string $key, mixed $default = '') => old($key, $settings[$key] ?? $default);
        $selectedPayments = old('payment_methods', $activePaymentMethods);
        $selectedPayments = is_array($selectedPayments) ? $selectedPayments : [];
    @endphp

    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-5" novalidate>
        @csrf
        @method('PUT')

        @if ($errors->any())
            <x-ui.alert type="error">
                <p class="font-semibold">Le formulaire contient {{ $errors->count() }} erreur{{ $errors->count() > 1 ? 's' : '' }} :</p>
                <ul class="mt-1 list-inside list-disc text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <div class="grid gap-5 lg:grid-cols-2">
            {{-- Identité --}}
            <section class="rounded-card border border-line bg-white p-5">
                <h2 class="font-serif text-lg text-ink">Identité du magasin</h2>
                <p class="mt-0.5 text-xs text-muted">Nom et slogan affichés dans l'en-tête, le pied de page et les emails.</p>

                <div class="mt-4 space-y-4">
                    <x-ui.input
                        name="store_name"
                        label="Nom du magasin"
                        :value="$val('store_name', 'MIXORA')"
                        maxlength="100"
                        required
                    />
                    <x-ui.input
                        name="store_tagline"
                        label="Slogan"
                        :value="$val('store_tagline')"
                        maxlength="160"
                        hint="Affiché sous le nom du magasin et sur la bannière d'accueil."
                    />
                </div>
            </section>

            {{-- Contact --}}
            <section class="rounded-card border border-line bg-white p-5">
                <h2 class="font-serif text-lg text-ink">Contact</h2>
                <p class="mt-0.5 text-xs text-muted">Numéro utilisé pour le bouton « Commander sur WhatsApp » et le pied de page.</p>

                <div class="mt-4 space-y-4">
                    <x-ui.input
                        name="store_whatsapp"
                        label="Numéro WhatsApp"
                        :value="$val('store_whatsapp')"
                        inputmode="numeric"
                        placeholder="22990000000"
                        hint="Format international sans « + » ni espace : 229 suivi du numéro (8 à 15 chiffres)."
                        required
                    />
                    <x-ui.input
                        name="store_phone"
                        label="Téléphone affiché"
                        :value="$val('store_phone')"
                        placeholder="+229 90 00 00 00"
                        maxlength="30"
                    />
                    <x-ui.input
                        name="store_email"
                        label="Adresse email"
                        type="email"
                        :value="$val('store_email')"
                        placeholder="contact@mixora.bj"
                        maxlength="150"
                    />
                </div>
            </section>

            {{-- Adresse et horaires --}}
            <section class="rounded-card border border-line bg-white p-5">
                <h2 class="font-serif text-lg text-ink">Adresse et horaires</h2>
                <p class="mt-0.5 text-xs text-muted">Affichés sur l'accueil, dans le menu et sur la page de suivi de commande.</p>

                <div class="mt-4 space-y-4">
                    <x-ui.input
                        name="store_address"
                        label="Adresse du magasin"
                        :value="$val('store_address')"
                        placeholder="Ex. Avenue du Maréchal, Porto-Novo, Bénin"
                        maxlength="255"
                        required
                    />
                    <x-ui.input
                        name="store_hours"
                        label="Horaires d'ouverture"
                        :value="$val('store_hours', '08h - 21h')"
                        placeholder="08h - 21h"
                        maxlength="100"
                        required
                    />

                    <div class="flex items-center justify-between gap-4 rounded-[10px] border border-line bg-cream/60 px-4 py-3">
                        <div>
                            <p class="text-sm font-semibold text-ink">Boutique ouverte</p>
                            <p class="mt-0.5 text-xs text-muted">Décoché, un bandeau « Boutique fermée » s'affiche côté cliente.</p>
                        </div>

                        <label class="inline-flex min-h-[44px] flex-none cursor-pointer items-center gap-2">
                            <input type="hidden" name="shop_is_open" value="0">
                            <input
                                type="checkbox"
                                name="shop_is_open"
                                value="1"
                                class="peer sr-only"
                                @checked(old('shop_is_open', $settings['shop_is_open'] ?? true))
                            >
                            <span class="relative h-6 w-11 rounded-full bg-[#cfd6d3] transition-colors after:absolute after:top-1 after:left-1 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:bg-emerald-brand peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-brand/40"></span>
                            <span class="sr-only">Boutique ouverte</span>
                        </label>
                    </div>
                </div>
            </section>

            {{-- Livraison et stock --}}
            <section class="rounded-card border border-line bg-white p-5">
                <h2 class="font-serif text-lg text-ink">Livraison et stock</h2>
                <p class="mt-0.5 text-xs text-muted">Seuils utilisés pour la livraison offerte et les alertes de stock.</p>

                <div class="mt-4 space-y-4">
                    <x-ui.input
                        name="free_shipping_threshold"
                        label="Seuil de livraison offerte (FCFA)"
                        type="number"
                        min="0"
                        step="500"
                        :value="$val('free_shipping_threshold', 25000)"
                        hint="Montant du panier à partir duquel les frais de livraison sont offerts."
                        required
                    />
                    <x-ui.input
                        name="low_stock_threshold"
                        label="Seuil de stock faible"
                        type="number"
                        min="0"
                        step="1"
                        :value="$val('low_stock_threshold', 5)"
                        hint="Un produit dont le stock est compris entre 1 et ce nombre est signalé « stock faible »."
                        required
                    />
                    <p class="rounded-[10px] bg-cream px-3 py-2 text-xs text-muted">
                        Les frais par zone (Porto-Novo, Cotonou, autres villes) se règlent dans la section Zones, prévue à l'étape J10.
                    </p>
                </div>
            </section>

            {{-- Moyens de paiement --}}
            <section class="rounded-card border border-line bg-white p-5 lg:col-span-2">
                <h2 class="font-serif text-lg text-ink">Moyens de paiement proposés</h2>
                <p class="mt-0.5 text-xs text-muted">Seuls les moyens cochés apparaîtront au moment de la commande.</p>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($paymentMethods as $method)
                        <label class="flex min-h-[44px] cursor-pointer items-start gap-3 rounded-[10px] border border-line bg-white px-4 py-3 transition hover:border-emerald-brand/50 has-[:checked]:border-emerald-brand has-[:checked]:bg-[#f3faf7]">
                            <input
                                type="checkbox"
                                name="payment_methods[]"
                                value="{{ $method->value }}"
                                class="mt-0.5 h-5 w-5 flex-none rounded border-line accent-emerald-brand"
                                @checked(in_array($method->value, $selectedPayments, true))
                            >
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-ink">{{ $method->label() }}</span>
                                <span class="mt-0.5 block text-xs text-muted">{{ $method->hint() }}</span>
                                @if ($method === \App\Enums\PaymentMethod::Paypal)
                                    <span class="mt-1.5 inline-block rounded-full bg-gold-soft px-2 py-0.5 text-xs font-semibold text-[#7a6114]">
                                        À n'activer qu'après confirmation de la cliente
                                    </span>
                                @endif
                            </span>
                        </label>
                    @endforeach
                </div>

                @error('payment_methods')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </section>

            {{-- Réseaux sociaux --}}
            <section class="rounded-card border border-line bg-white p-5 lg:col-span-2">
                <h2 class="font-serif text-lg text-ink">Réseaux sociaux</h2>
                <p class="mt-0.5 text-xs text-muted">Facultatif. Liens complets (https://...), laissés vides ils ne sont pas affichés.</p>

                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <x-ui.input
                        name="social_instagram"
                        label="Instagram"
                        type="url"
                        :value="$val('social_instagram')"
                        placeholder="https://instagram.com/mixora"
                    />
                    <x-ui.input
                        name="social_facebook"
                        label="Facebook"
                        type="url"
                        :value="$val('social_facebook')"
                        placeholder="https://facebook.com/mixora"
                    />
                    <x-ui.input
                        name="social_tiktok"
                        label="TikTok"
                        type="url"
                        :value="$val('social_tiktok')"
                        placeholder="https://tiktok.com/@mixora"
                    />
                </div>
            </section>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-ui.button type="submit" class="w-full sm:w-auto">
                <x-icon name="check" class="h-4 w-4" />
                Enregistrer les réglages
            </x-ui.button>
            <x-ui.button href="{{ route('admin.dashboard') }}" variant="ghost">
                Retour au tableau de bord
            </x-ui.button>
        </div>
    </form>
@endsection
