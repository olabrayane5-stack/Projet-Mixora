@extends('layouts.client')

@section('title', 'Paiement — Commander | '.$store['name'])
@section('meta_description', 'Choisissez votre moyen de paiement pour votre commande '.$store['name'].' et confirmez-la avec le magasin sur WhatsApp.')

@php
    $isPickup = $checkout['mode'] === \App\Enums\OrderMode::Pickup->value;
    $modeLabel = $isPickup
        ? 'Retrait en magasin — '.$store['address']
        : 'Livraison'.($zone ? ' — '.$zone->name : '');
@endphp

@section('content')
    <div class="mx-auto max-w-6xl px-4" x-data="{ method: @js($selectedPayment) }">
        {{-- Fil d'Ariane --}}
        <nav class="mt-4 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Fil d'Ariane">
            <a href="{{ route('home') }}" class="hover:text-emerald-brand">Accueil</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <a href="{{ route('cart.index') }}" class="hover:text-emerald-brand">Mon panier</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <a href="{{ route('checkout.index') }}" class="hover:text-emerald-brand">Commander</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span class="text-ink" aria-current="page">Paiement</span>
        </nav>

        <div class="mt-3 flex items-center gap-3">
            <a
                href="{{ route('checkout.index') }}"
                class="inline-flex h-11 w-11 flex-none items-center justify-center rounded-[9px] border border-line bg-white text-ink hover:bg-cream"
                aria-label="Retour aux informations"
            >
                <x-icon name="arrow-left" class="h-4 w-4" />
            </a>
            <div>
                <h1 class="font-serif text-2xl text-ink sm:text-3xl">Paiement</h1>
                <p class="mt-0.5 text-sm text-muted">Étape 2 sur 3 — choisissez comment régler votre commande.</p>
            </div>
        </div>

        <x-checkout.stepper :step="2" class="mt-4 max-w-xl" />

        <form
            method="POST"
            action="{{ route('checkout.confirm') }}"
            class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,1fr)_360px] lg:items-start"
        >
            @csrf

            <div class="space-y-4">
                {{-- Moyens de paiement --}}
                <section class="rounded-card border border-line bg-white p-4 sm:p-5" aria-labelledby="checkout-payment-title">
                    <h2 id="checkout-payment-title" class="font-serif text-lg text-ink">Moyen de paiement</h2>
                    <p class="mt-0.5 text-xs text-muted">Sur cette page, aucun argent n'est prélevé. Vous réglez ensuite avec le magasin selon le moyen choisi ci-dessous — le magasin marque votre paiement « Reçu » dès réception.</p>

                    <div class="mt-4 space-y-2.5" role="radiogroup" aria-label="Moyen de paiement">
                        @foreach ($methods as $method)
                            @php
                                $methodLabel = match ($method) {
                                    \App\Enums\PaymentMethod::CashOnDelivery => 'À la livraison (espèces)',
                                    \App\Enums\PaymentMethod::InStore => 'Paiement en magasin',
                                    default => $method->label(),
                                };
                            @endphp
                            <label
                                class="flex cursor-pointer items-start gap-3 rounded-[12px] border p-3.5 transition-colors has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-emerald-brand/40"
                                :class="method === '{{ $method->value }}' ? 'border-emerald-brand bg-[#f1f8f5] ring-1 ring-emerald-brand' : 'border-line bg-white hover:border-emerald-brand/40'"
                            >
                                <input
                                    type="radio"
                                    name="payment_method"
                                    value="{{ $method->value }}"
                                    x-model="method"
                                    class="sr-only"
                                    @checked($selectedPayment === $method->value)
                                    required
                                >
                                <span class="flex-1">
                                    <span class="block text-sm font-semibold text-ink">{{ $methodLabel }}</span>
                                    <span class="mt-0.5 block text-xs text-muted">{{ $method->hint() }}</span>
                                </span>
                                <span
                                    class="mt-0.5 flex h-5 w-5 flex-none items-center justify-center rounded-full border-2"
                                    :class="method === '{{ $method->value }}' ? 'border-emerald-brand' : 'border-line'"
                                    aria-hidden="true"
                                >
                                    <span class="h-2.5 w-2.5 rounded-full transition-colors" :class="method === '{{ $method->value }}' ? 'bg-emerald-brand' : 'bg-transparent'"></span>
                                </span>
                            </label>
                        @endforeach
                    </div>

                    @error('payment_method')
                        <x-ui.alert type="error" class="mt-3">{{ $message }}</x-ui.alert>
                    @enderror

                    {{-- Note maquette 06 --}}
                    <div class="mt-4 rounded-[10px] border border-dashed border-line bg-cream/70 px-3.5 py-2.5 text-xs text-muted">
                        Après « Valider la commande », la page de confirmation affiche un bouton WhatsApp : le message (référence et total) est déjà prêt, il ne reste qu'à l'envoyer pour convenir du paiement avec le magasin.
                    </div>
                </section>

                {{-- Rappel des informations de l'étape 1 --}}
                <section class="rounded-card border border-line bg-white p-4 sm:p-5" aria-labelledby="checkout-customer-title">
                    <div class="flex items-center justify-between gap-3">
                        <h2 id="checkout-customer-title" class="font-serif text-lg text-ink">Vos informations</h2>
                        <a href="{{ route('checkout.index') }}" class="link-emerald inline-flex min-h-[44px] items-center gap-1.5 text-xs">
                            <x-icon name="edit" class="h-3.5 w-3.5" />
                            Modifier
                        </a>
                    </div>

                    <dl class="mt-3 grid gap-x-4 gap-y-2.5 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-bold tracking-[1.2px] text-muted uppercase">Nom complet</dt>
                            <dd class="text-ink">{{ $checkout['name'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold tracking-[1.2px] text-muted uppercase">Téléphone / WhatsApp</dt>
                            <dd class="text-ink">{{ \App\Support\Format::phoneDisplay($checkout['phone']) }}</dd>
                        </div>
                        @if (! empty($checkout['email']))
                            <div>
                                <dt class="text-xs font-bold tracking-[1.2px] text-muted uppercase">Email</dt>
                                <dd class="break-all text-ink">{{ $checkout['email'] }}</dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-xs font-bold tracking-[1.2px] text-muted uppercase">Mode de réception</dt>
                            <dd class="text-ink">{{ $modeLabel }}</dd>
                        </div>
                        @if (! $isPickup)
                            <div class="sm:col-span-2">
                                <dt class="text-xs font-bold tracking-[1.2px] text-muted uppercase">Adresse</dt>
                                <dd class="text-ink">{{ $checkout['address'] }}</dd>
                                @if (! empty($checkout['landmark']))
                                    <dd class="text-xs text-muted">Repère : {{ $checkout['landmark'] }}</dd>
                                @endif
                            </div>
                        @else
                            <div class="sm:col-span-2">
                                <dt class="text-xs font-bold tracking-[1.2px] text-muted uppercase">Retrait</dt>
                                <dd class="text-ink">{{ $store['name'] }}, {{ $store['address'] }}</dd>
                                <dd class="text-xs text-muted">Ouvert {{ $store['hours'] }} — retrait gratuit.</dd>
                            </div>
                        @endif
                        @if (! empty($checkout['notes']))
                            <div class="sm:col-span-2">
                                <dt class="text-xs font-bold tracking-[1.2px] text-muted uppercase">Notes pour le livreur</dt>
                                <dd class="text-ink">{{ $checkout['notes'] }}</dd>
                            </div>
                        @endif
                    </dl>
                </section>
            </div>

            {{-- Récapitulatif + validation --}}
            <aside class="lg:sticky lg:top-20 lg:self-start" aria-label="Récapitulatif de la commande">
                <div class="rounded-card border border-line bg-white p-4 sm:p-5">
                    <h2 class="font-serif text-lg text-ink">Récapitulatif</h2>

                    <div class="mt-3">
                        @include('client.checkout._recap', [
                            'lines' => $lines,
                            'checkout' => $checkout,
                            'zone' => $zone,
                            'summary' => $summary,
                        ])
                    </div>

                    <x-ui.button type="submit" size="lg" class="mt-4 w-full">
                        <x-icon name="lock" class="h-4 w-4 flex-none" />
                        Valider la commande
                    </x-ui.button>

                    <x-ui.button href="{{ route('checkout.index') }}" variant="ghost" class="mt-2 w-full">
                        <x-icon name="arrow-left" class="h-3.5 w-3.5" />
                        Retour aux informations
                    </x-ui.button>

                    <p class="mt-3 text-center text-xs text-muted">
                        En validant, vous pourrez confirmer votre commande avec le magasin sur WhatsApp.
                    </p>
                </div>
            </aside>
        </form>
    </div>
@endsection
