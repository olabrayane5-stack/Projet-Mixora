@extends('layouts.client')

@section('title', 'Confirmation de commande — '.$store['name'])
@section('meta_description', 'Votre commande '.$order->reference.' est enregistrée. Confirmez le paiement avec le magasin sur WhatsApp.')

@php
    $fcfa = fn (int|float $amount) => \App\Support\Format::fcfa($amount);
    $isPickup = $order->isPickup();
    $modeLabel = $isPickup ? 'Retrait en magasin' : 'Livraison'.($order->zone ? ' - '.$order->zone->name : '');
@endphp

@section('content')
    <div class="mx-auto max-w-2xl px-4">
        {{-- Maquette 07 : confirmation centrée --}}
        <div class="mt-8 text-center sm:mt-10">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-[#e2f3ec] text-emerald-brand">
                <x-icon name="check" class="h-8 w-8" />
            </div>
            <p class="mt-3 text-xs font-bold tracking-[1.5px] text-[#7a6114] uppercase">Confirmation</p>
            <h1 class="mt-1 font-serif text-2xl text-ink sm:text-3xl">Merci {{ $firstName }} ! Commande enregistrée</h1>
            <p class="mt-1 text-sm text-muted">Votre commande est enregistrée. Le magasin marque votre paiement « Reçu » dès qu'il l'a reçu — pour un paiement à distance, confirmez-le sur WhatsApp avec le bouton ci-dessous.</p>
        </div>

        {{-- Référence de suivi --}}
        <div class="mt-5 rounded-card border border-line bg-white p-4 text-center sm:p-5">
            <p class="text-xs font-bold tracking-[1.2px] text-muted uppercase">Référence</p>
            <p class="mt-1 font-serif text-xl font-bold text-emerald-brand">{{ $order->reference }}</p>
            <p class="text-xs text-muted">Gardez cette référence pour le suivi.</p>
        </div>

        {{-- Récapitulatif --}}
        <dl class="mt-4 space-y-2 rounded-card border border-line bg-white p-4 text-sm sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <dt class="text-muted">Mode</dt>
                <dd class="text-right font-semibold text-ink">{{ $modeLabel }}</dd>
            </div>
            @if (! $isPickup && $order->address)
                <div class="flex items-start justify-between gap-3">
                    <dt class="text-muted">Adresse</dt>
                    <dd class="text-right text-ink">
                        {{ $order->address }}
                        @if ($order->landmark)
                            <span class="block text-xs text-muted">Repère : {{ $order->landmark }}</span>
                        @endif
                    </dd>
                </div>
            @endif
            <div class="flex items-start justify-between gap-3">
                <dt class="text-muted">Paiement</dt>
                <dd class="text-right font-semibold text-ink">{{ $order->payment_method->label() }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3 border-t border-dashed border-line pt-2.5">
                <dt class="font-bold text-ink">Total</dt>
                <dd class="text-base font-bold text-emerald-brand">{{ $fcfa($order->total) }}</dd>
            </div>
        </dl>

        <div class="mt-4 space-y-2">
            <x-ui.button href="{{ $whatsappConfirmUrl }}" target="_blank" rel="noopener" variant="whatsapp" size="lg" class="w-full">
                <x-icon name="whatsapp" class="h-5 w-5" />
                Confirmer le paiement sur WhatsApp
            </x-ui.button>
            <x-ui.button href="{{ $trackingUrl }}" variant="outline" class="w-full">
                <x-icon name="orders" class="h-4 w-4" />
                Suivre ma commande
            </x-ui.button>
            <x-ui.button href="{{ route('shop.index') }}" variant="ghost" class="w-full">
                Retour à la boutique
            </x-ui.button>
        </div>

        <p class="mt-3 text-center text-xs">
            <a href="{{ $receiptUrl }}" class="link-emerald inline-flex min-h-[44px] items-center justify-center gap-1.5">
                <x-icon name="box" class="h-3.5 w-3.5" />
                Télécharger le reçu (PDF)
            </a>
        </p>

        <p class="mt-4 mb-6 text-center text-xs text-muted">
            @if ($order->email)
                Un email de confirmation vous a été envoyé à {{ $order->email }}.
            @else
                Conservez votre référence : elle suffit, avec votre téléphone, pour suivre votre commande.
            @endif
        </p>
    </div>
@endsection
