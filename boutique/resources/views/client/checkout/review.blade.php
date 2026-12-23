@extends('layouts.client')

@section('title', 'Confirmation — Commander | '.$store['name'])
@section('meta_description', 'Confirmez votre commande '.$store['name'].' sur WhatsApp avec le magasin.')

@php
    $fcfa = fn (int|float $amount) => \App\Support\Format::fcfa($amount);
    $isPickup = $checkout['mode'] === \App\Enums\OrderMode::Pickup->value;
    $modeLabel = $isPickup
        ? 'Retrait en magasin'
        : 'Livraison'.($zone ? ' — '.$zone->name : '');
@endphp

@section('content')
    <div class="mx-auto max-w-2xl px-4">
        <x-checkout.stepper :step="3" class="mt-5" />

        <div class="mt-5 text-center">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-[#e2f3ec] text-emerald-brand">
                <x-icon name="check" class="h-8 w-8" />
            </div>
            <p class="mt-3 text-[11px] font-bold tracking-[1.5px] text-gold uppercase">Dernière étape</p>
            <h1 class="mt-1 font-serif text-2xl text-ink sm:text-3xl">Merci {{ $firstName }} !</h1>
            <p class="mt-1 text-sm text-muted">Votre commande est prête : il ne reste plus qu'à la confirmer avec le magasin.</p>
        </div>

        {{-- Aperçu J5 : l'enregistrement en base et la référence de suivi arrivent à J6 --}}
        <x-ui.alert type="info" class="mt-5">
            <p class="font-semibold">Votre commande n'est pas encore enregistrée.</p>
            <p class="mt-1">
                Envoyez le récapitulatif ci-dessous au magasin sur WhatsApp : nous confirmons avec vous le paiement et la livraison.
                Vous recevrez ensuite votre référence de suivi.
            </p>
        </x-ui.alert>

        {{-- Récapitulatif façon maquette 07 --}}
        <section class="mt-4 rounded-card border border-line bg-white p-4 sm:p-5" aria-label="Récapitulatif de votre commande">
            <h2 class="font-serif text-lg text-ink">Votre commande</h2>

            <dl class="mt-3 divide-y divide-line text-sm">
                <div class="flex items-start justify-between gap-3 py-2.5">
                    <dt class="text-muted">Mode</dt>
                    <dd class="text-right font-semibold text-ink">{{ $modeLabel }}</dd>
                </div>
                @if (! $isPickup)
                    <div class="flex items-start justify-between gap-3 py-2.5">
                        <dt class="text-muted">Adresse</dt>
                        <dd class="text-right text-ink">
                            {{ $checkout['address'] }}
                            @if (! empty($checkout['landmark']))
                                <span class="block text-xs text-muted">Repère : {{ $checkout['landmark'] }}</span>
                            @endif
                        </dd>
                    </div>
                @else
                    <div class="flex items-start justify-between gap-3 py-2.5">
                        <dt class="text-muted">Retrait</dt>
                        <dd class="text-right text-ink">
                            {{ $store['name'] }}, {{ $store['address'] }}
                            <span class="block text-xs text-muted">Ouvert {{ $store['hours'] }}</span>
                        </dd>
                    </div>
                @endif
                <div class="flex items-start justify-between gap-3 py-2.5">
                    <dt class="text-muted">Paiement</dt>
                    <dd class="text-right font-semibold text-ink">{{ $method->label() }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3 py-2.5">
                    <dt class="text-muted">Cliente</dt>
                    <dd class="text-right text-ink">
                        {{ $checkout['name'] }}
                        <span class="block text-xs text-muted">{{ \App\Support\Format::phoneDisplay($checkout['phone']) }}</span>
                    </dd>
                </div>
                @if (! empty($checkout['notes']))
                    <div class="flex items-start justify-between gap-3 py-2.5">
                        <dt class="text-muted">Notes</dt>
                        <dd class="text-right text-ink">{{ $checkout['notes'] }}</dd>
                    </div>
                @endif
            </dl>

            <div class="mt-4 border-t border-dashed border-line pt-4">
                @include('client.checkout._recap', [
                    'lines' => $lines,
                    'checkout' => $checkout,
                    'zone' => $zone,
                    'summary' => $summary,
                ])
            </div>
        </section>

        <div class="mt-4 space-y-2">
            <x-ui.button href="{{ $whatsappConfirmUrl }}" target="_blank" rel="noopener" variant="whatsapp" size="lg" class="w-full">
                <x-icon name="whatsapp" class="h-5 w-5" />
                Confirmer ma commande sur WhatsApp
            </x-ui.button>
            <div class="grid gap-2 sm:grid-cols-2">
                <x-ui.button href="{{ route('checkout.payment') }}" variant="outline" class="w-full">
                    <x-icon name="arrow-left" class="h-3.5 w-3.5" />
                    Changer le paiement
                </x-ui.button>
                <x-ui.button href="{{ route('checkout.index') }}" variant="ghost" class="w-full">
                    <x-icon name="edit" class="h-3.5 w-3.5" />
                    Modifier mes informations
                </x-ui.button>
            </div>
            <x-ui.button href="{{ route('shop.index') }}" variant="ghost" class="w-full">
                Retour à la boutique
            </x-ui.button>
        </div>

        <p class="mt-4 mb-6 text-center text-xs text-muted">
            Besoin d'aide ? Écrivez-nous sur WhatsApp au {{ $store['phone'] }} — ouvert {{ $store['hours'] }}.
        </p>
    </div>
@endsection
