@extends('layouts.client')

@section('title', 'Suivre ma commande — '.$store['name'])
@section('meta_description', 'Suivez votre commande '.$store['name'].' avec votre référence et le téléphone utilisé : statut, historique et contact WhatsApp.')

@php
    $fcfa = fn (int|float $amount) => \App\Support\Format::fcfa($amount);
@endphp

@section('content')
    <div class="mx-auto max-w-xl px-4">
        {{-- Fil d'Ariane --}}
        <nav class="mt-4 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Fil d'Ariane">
            <a href="{{ route('home') }}" class="hover:text-emerald-brand">Accueil</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span class="text-ink" aria-current="page">Suivre ma commande</span>
        </nav>

        <div class="mt-3">
            <h1 class="font-serif text-2xl text-ink sm:text-3xl">Suivre ma commande</h1>
            <p class="mt-0.5 text-sm text-muted">
                Sans compte : indiquez la référence reçue à la commande et le téléphone utilisé.
            </p>
        </div>

        {{-- Recherche (maquette 08) --}}
        <form method="POST" action="{{ route('orders.track.search') }}" class="mt-4 rounded-card border border-line bg-white p-4 sm:p-5">
            @csrf

            <div class="space-y-4">
                <div>
                    <label for="track-reference" class="form-label">Référence de commande</label>
                    <input
                        id="track-reference"
                        name="reference"
                        type="text"
                        value="{{ old('reference', $reference) }}"
                        autocomplete="off"
                        maxlength="30"
                        required
                        class="form-input uppercase placeholder:normal-case"
                        placeholder="Ex. : CMD-20261223-0001"
                    >
                    @error('reference')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="track-phone" class="form-label">Téléphone utilisé</label>
                    <input
                        id="track-phone"
                        name="phone"
                        type="tel"
                        value="{{ old('phone', $phone) }}"
                        autocomplete="tel"
                        inputmode="tel"
                        maxlength="24"
                        required
                        class="form-input"
                        placeholder="Ex. : 01 97 00 00 00"
                    >
                    <p class="mt-1 text-[11px] text-muted">Le numéro WhatsApp indiqué lors de la commande (+229 accepté).</p>
                    @error('phone')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <x-ui.button type="submit" class="mt-4 w-full">
                <x-icon name="search" class="h-4 w-4" />
                Rechercher
            </x-ui.button>
        </form>

        @if ($notFound)
            <x-ui.alert type="error" class="mt-4">{{ $notFound }}</x-ui.alert>
        @endif

        @if ($order)
            @php
                $pickup = $order->isPickup();
                $cancelled = $order->status === \App\Enums\OrderStatus::Annulee;
                $histories = $order->statusHistories->keyBy(fn ($history) => $history->to_status->value);
                $cancelHistory = $histories->get(\App\Enums\OrderStatus::Annulee->value);

                $steps = [
                    ['status' => \App\Enums\OrderStatus::Nouvelle, 'label' => 'Commande reçue'],
                    ['status' => \App\Enums\OrderStatus::Confirmee, 'label' => 'Confirmée'],
                    ['status' => \App\Enums\OrderStatus::Preparation, 'label' => 'En préparation'],
                    ['status' => \App\Enums\OrderStatus::Pret, 'label' => $pickup ? 'Prête au retrait' : 'En livraison'],
                    ['status' => \App\Enums\OrderStatus::Livree, 'label' => $pickup ? 'Retirée' : 'Livrée'],
                ];

                $orderWhatsappUrl = \App\Support\Format::whatsapp(
                    $store['whatsapp'],
                    'Bonjour '.$store['name'].', je souhaite avoir des nouvelles de ma commande '.$order->reference.'.'
                );
            @endphp

            <section class="mt-4 rounded-card border border-line bg-white p-4 sm:p-5" aria-label="Commande {{ $order->reference }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="text-[11px] font-bold tracking-[1.2px] text-gold uppercase">Commande</p>
                        <p class="font-serif text-lg font-bold text-ink">{{ $order->reference }}</p>
                    </div>
                    <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $order->status->badgeClass() }}">
                        {{ $order->status->label() }}
                    </span>
                </div>

                <p class="mt-1 text-xs text-muted">
                    Passée le {{ $order->created_at->format('d/m/Y à H:i') }} ·
                    {{ $pickup ? 'Retrait en magasin' : 'Livraison'.($order->zone ? ' - '.$order->zone->name : '') }}
                </p>

                @if ($cancelled)
                    <x-ui.alert type="error" class="mt-3">
                        Commande annulée{{ $cancelHistory ? ' le '.$cancelHistory->created_at->format('d/m/Y à H:i') : '' }}.
                        Contactez-nous sur WhatsApp pour toute question.
                    </x-ui.alert>
                @endif

                {{-- Frise des statuts --}}
                <ol class="mt-5">
                    @foreach ($steps as $step)
                        @php
                            $history = $histories->get($step['status']->value);
                        @endphp
                        <li class="relative flex gap-3 {{ $loop->last ? '' : 'pb-6' }}">
                            @unless ($loop->last)
                                <span
                                    class="absolute top-6 bottom-0 left-[11px] w-0.5 {{ $history ? 'bg-emerald-brand/40' : 'bg-line' }}"
                                    aria-hidden="true"
                                ></span>
                            @endunless

                            <span class="relative z-10 flex h-6 w-6 flex-none items-center justify-center rounded-full border-2 {{ $history ? 'border-emerald-brand bg-emerald-brand text-white' : 'border-line bg-white' }}">
                                @if ($history)
                                    <x-icon name="check" class="h-3 w-3" />
                                @else
                                    <span class="h-1.5 w-1.5 rounded-full bg-line" aria-hidden="true"></span>
                                @endif
                            </span>

                            <div class="pt-0.5">
                                <p class="text-sm font-semibold {{ $history ? 'text-ink' : 'text-muted' }}">{{ $step['label'] }}</p>
                                <p class="text-xs text-muted">{{ $history?->created_at?->format('d/m - H:i') ?? 'En attente' }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>

                <dl class="mt-2 space-y-1.5 border-t border-dashed border-line pt-3 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Paiement</dt>
                        <dd class="font-semibold text-ink">{{ $order->payment_method->label() }} ({{ $order->payment_status->label() }})</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Total</dt>
                        <dd class="font-bold text-emerald-brand">{{ $fcfa($order->total) }}</dd>
                    </div>
                </dl>
            </section>

            <x-ui.button href="{{ $orderWhatsappUrl }}" target="_blank" rel="noopener" variant="whatsapp" class="mt-4 w-full">
                <x-icon name="whatsapp" class="h-5 w-5" />
                Contacter le magasin
            </x-ui.button>

            <p class="mt-3 text-center text-xs">
                <a href="{{ $receiptUrl }}" class="link-emerald inline-flex items-center gap-1.5">
                    <x-icon name="box" class="h-3.5 w-3.5" />
                    Télécharger le reçu (PDF)
                </a>
            </p>

            <p class="mt-4 mb-6 text-center text-xs text-muted">
                Une question ? Écrivez-nous sur WhatsApp au {{ $store['phone'] }} — ouvert {{ $store['hours'] }}.
            </p>
        @else
            <div class="mt-4 rounded-[10px] border border-dashed border-line bg-white px-4 py-3 text-xs text-muted">
                <p class="flex items-start gap-2">
                    <x-icon name="pin" class="mt-0.5 h-4 w-4 flex-none text-emerald-brand" />
                    <span>Retrait en magasin : {{ $store['name'] }}, {{ $store['address'] }} — ouvert {{ $store['hours'] }}.</span>
                </p>
                <p class="mt-2 flex items-start gap-2">
                    <x-icon name="whatsapp" class="mt-0.5 h-4 w-4 flex-none text-emerald-brand" />
                    <span>Pas de référence sous la main ? Contactez-nous sur WhatsApp.</span>
                </p>
            </div>
        @endif
    </div>
@endsection
