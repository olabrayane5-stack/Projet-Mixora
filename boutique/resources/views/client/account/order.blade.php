@extends('layouts.client')

@section('title', 'Commande '.$order->reference.' | '.$store['name'])
@section('meta_description', 'Détail de votre commande MIXORA '.$order->reference.' : articles, livraison, paiement et suivi.')

@php
    $fcfa = fn (int|float $amount) => \App\Support\Format::fcfa($amount);
    $isPickup = $order->isPickup();
    $cancelled = $order->status === \App\Enums\OrderStatus::Annulee;
    $cancelHistory = $order->statusHistories->firstWhere('to_status', \App\Enums\OrderStatus::Annulee);
    $orderWhatsappUrl = \App\Support\Format::whatsapp(
        $store['whatsapp'],
        'Bonjour '.$store['name'].', je souhaite avoir des nouvelles de ma commande '.$order->reference.'.'
    );
@endphp

@section('content')
    <div class="mx-auto max-w-2xl px-4">
        <nav class="mt-4 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Fil d'Ariane">
            <a href="{{ route('account.index') }}" class="hover:text-emerald-brand">Mon compte</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <a href="{{ route('account.orders') }}" class="hover:text-emerald-brand">Mes commandes</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span class="text-ink" aria-current="page">{{ $order->reference }}</span>
        </nav>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h1 class="font-serif text-2xl text-ink sm:text-3xl">{{ $order->reference }}</h1>
                <p class="mt-0.5 text-sm text-muted">Passée le {{ $order->created_at->format('d/m/Y à H:i') }}</p>
            </div>
            <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $order->status->badgeClass() }}">
                {{ $order->status->label() }}
            </span>
        </div>

        @if ($cancelled)
            <x-ui.alert type="error" class="mt-4">
                Commande annulée{{ $cancelHistory ? ' le '.$cancelHistory->created_at->format('d/m/Y') : '' }}.
                Contactez-nous sur WhatsApp pour toute question.
            </x-ui.alert>
        @endif

        {{-- Suivi --}}
        <section class="mt-4 rounded-card border border-line bg-white p-4 sm:p-5" aria-labelledby="account-order-timeline">
            <h2 id="account-order-timeline" class="font-serif text-lg text-ink">Suivi de la commande</h2>
            <x-order-timeline :order="$order" class="mt-4" />
        </section>

        {{-- Articles --}}
        <section class="mt-4 rounded-card border border-line bg-white p-4 sm:p-5" aria-labelledby="account-order-items">
            <h2 id="account-order-items" class="font-serif text-lg text-ink">Articles</h2>

            <ul class="mt-2 divide-y divide-line text-sm">
                @foreach ($order->items as $item)
                    <li class="flex items-start justify-between gap-3 py-2.5">
                        <div>
                            <p class="text-ink"><span class="font-semibold">{{ $item->qty }} ×</span> {{ $item->product_name }}</p>
                            <p class="text-[11px] text-muted">{{ $fcfa($item->unit_price) }} l'unité</p>
                        </div>
                        <p class="flex-none font-semibold text-ink">{{ $fcfa($item->line_total) }}</p>
                    </li>
                @endforeach
            </ul>

            <dl class="mt-2 space-y-1.5 border-t border-dashed border-line pt-3 text-sm">
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-muted">Sous-total</dt>
                    <dd class="font-semibold text-ink">{{ $fcfa($order->subtotal) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-muted">{{ $isPickup ? 'Retrait en magasin' : 'Livraison'.($order->zone ? ' - '.$order->zone->name : '') }}</dt>
                    <dd class="font-semibold {{ $order->delivery_fee === 0 ? 'text-emerald-brand' : 'text-ink' }}">
                        {{ $order->delivery_fee === 0 ? 'Offerte' : $fcfa($order->delivery_fee) }}
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-3 border-t border-dashed border-line pt-2.5">
                    <dt class="font-bold text-ink">Total</dt>
                    <dd class="text-base font-bold text-emerald-brand">{{ $fcfa($order->total) }}</dd>
                </div>
            </dl>
        </section>

        {{-- Livraison et paiement --}}
        <section class="mt-4 rounded-card border border-line bg-white p-4 sm:p-5" aria-labelledby="account-order-info">
            <h2 id="account-order-info" class="font-serif text-lg text-ink">Livraison et paiement</h2>

            <dl class="mt-2 grid gap-x-4 gap-y-2.5 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-[11px] font-bold tracking-[1.2px] text-muted uppercase">Mode</dt>
                    <dd class="text-ink">{{ $isPickup ? 'Retrait en magasin' : 'Livraison'.($order->zone ? ' - '.$order->zone->name : '') }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-bold tracking-[1.2px] text-muted uppercase">Paiement</dt>
                    <dd class="text-ink">{{ $order->payment_method->label() }} ({{ $order->payment_status->label() }})</dd>
                </div>
                @if ($isPickup)
                    <div class="sm:col-span-2">
                        <dt class="text-[11px] font-bold tracking-[1.2px] text-muted uppercase">Retrait</dt>
                        <dd class="text-ink">{{ $store['name'] }}, {{ $store['address'] }} <span class="text-xs text-muted">({{ $store['hours'] }})</span></dd>
                    </div>
                @else
                    <div class="sm:col-span-2">
                        <dt class="text-[11px] font-bold tracking-[1.2px] text-muted uppercase">Adresse</dt>
                        <dd class="text-ink">
                            {{ $order->address }}
                            @if ($order->landmark)
                                <span class="block text-xs text-muted">Repère : {{ $order->landmark }}</span>
                            @endif
                        </dd>
                    </div>
                @endif
            </dl>
        </section>

        <div class="mt-4 space-y-2">
            <x-ui.button href="{{ $orderWhatsappUrl }}" target="_blank" rel="noopener" variant="whatsapp" class="w-full">
                <x-icon name="whatsapp" class="h-5 w-5" />
                Contacter le magasin
            </x-ui.button>
            <div class="grid gap-2 sm:grid-cols-2">
                <x-ui.button href="{{ $receiptUrl }}" variant="outline" class="w-full">
                    <x-icon name="box" class="h-4 w-4" />
                    Reçu (PDF)
                </x-ui.button>
                <x-ui.button href="{{ route('orders.track') }}" variant="ghost" class="w-full">
                    <x-icon name="orders" class="h-4 w-4" />
                    Page de suivi
                </x-ui.button>
            </div>
        </div>
    </div>
@endsection
