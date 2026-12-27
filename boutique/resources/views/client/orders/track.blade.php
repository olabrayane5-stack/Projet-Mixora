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
                    <p class="mt-1 text-xs text-muted">Le numéro WhatsApp indiqué lors de la commande (+229 accepté).</p>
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

                $orderWhatsappUrl = \App\Support\Format::whatsapp(
                    $store['whatsapp'],
                    'Bonjour '.$store['name'].', je souhaite avoir des nouvelles de ma commande '.$order->reference.'.'
                );
            @endphp

            <section class="mt-4 rounded-card border border-line bg-white p-4 sm:p-5" aria-label="Commande {{ $order->reference }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="text-xs font-bold tracking-[1.2px] text-[#7a6114] uppercase">Commande</p>
                        <p class="font-serif text-lg font-bold text-ink">{{ $order->reference }}</p>
                    </div>
                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $order->status->badgeClass() }}">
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
                <x-order-timeline :order="$order" class="mt-5" />

                <p class="mt-3 rounded-[10px] bg-cream px-3 py-2 text-xs leading-relaxed text-muted">
                    <span class="font-semibold text-ink">{{ $order->status->label() }} :</span>
                    {{ $order->status->explanation() }}
                </p>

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

            @if ($store['whatsapp'] !== '')
                <x-ui.button href="{{ $orderWhatsappUrl }}" target="_blank" rel="noopener" variant="whatsapp" class="mt-4 w-full">
                    <x-icon name="whatsapp" class="h-5 w-5" />
                    Contacter le magasin
                </x-ui.button>
            @endif

            <p class="mt-3 text-center text-xs">
                <a href="{{ $receiptUrl }}" class="link-emerald inline-flex min-h-[44px] items-center justify-center gap-1.5">
                    <x-icon name="box" class="h-3.5 w-3.5" />
                    Télécharger le reçu (PDF)
                </a>
            </p>

            <p class="mt-4 mb-6 text-center text-xs text-muted">
                Une question ?
                @if ($store['whatsapp'] !== '')
                    Écrivez-nous sur WhatsApp{{ $store['phone'] !== '' ? ' au '.$store['phone'] : '' }} —
                @endif
                ouvert {{ $store['hours'] }}.
            </p>
        @else
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                {{-- Où trouver ma référence --}}
                <section class="rounded-card border border-line bg-white p-4" aria-labelledby="track-reference-help">
                    <h2 id="track-reference-help" class="font-serif text-base text-ink">Où trouver ma référence ?</h2>
                    <ul class="mt-2 space-y-2 text-xs text-muted">
                        <li class="flex items-start gap-2">
                            <x-icon name="check" class="mt-0.5 h-3.5 w-3.5 flex-none text-emerald-brand" />
                            <span>Elle s'affiche à la fin de votre commande, sur la page de confirmation.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <x-icon name="check" class="mt-0.5 h-3.5 w-3.5 flex-none text-emerald-brand" />
                            <span>Elle est dans l'email de confirmation si vous avez laissé une adresse email.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <x-icon name="check" class="mt-0.5 h-3.5 w-3.5 flex-none text-emerald-brand" />
                            <span>Le magasin peut vous la redonner sur WhatsApp.</span>
                        </li>
                    </ul>
                    <p class="mt-2 text-xs text-muted">
                        Format : <span class="font-semibold text-ink">CMD-AAAAMMJJ-XXXX</span>
                    </p>
                </section>

                {{-- Besoin d'aide --}}
                <section class="rounded-card border border-line bg-white p-4" aria-labelledby="track-help">
                    <h2 id="track-help" class="font-serif text-base text-ink">Besoin d'aide ?</h2>
                    <p class="mt-1 text-xs text-muted">
                        {{ $store['name'] }}, {{ $store['address'] }} - ouvert {{ $store['hours'] }}.
                    </p>
                    <div class="mt-2 space-y-1.5">
                        @if ($store['whatsapp'] !== '')
                            <x-ui.button href="{{ $whatsappUrl }}" target="_blank" rel="noopener" variant="whatsapp" size="sm" class="h-11 w-full">
                                <x-icon name="whatsapp" class="h-4 w-4" />
                                Écrire sur WhatsApp
                            </x-ui.button>
                        @endif
                        <x-ui.button href="{{ route('contact') }}" variant="ghost" size="sm" class="h-11 w-full">
                            <x-icon name="pin" class="h-4 w-4" />
                            Contact et horaires
                        </x-ui.button>
                    </div>
                </section>
            </div>

            {{-- Comment ça marche --}}
            <h2 class="mt-5 font-serif text-lg text-ink">Comment suivre votre commande</h2>
            <ol class="mt-2 grid gap-2 sm:grid-cols-3" aria-label="Comment suivre votre commande">
                <li class="rounded-card border border-line bg-white p-3">
                    <p class="text-xs font-semibold text-ink">1. Gardez votre référence</p>
                    <p class="mt-0.5 text-xs text-muted">Reçue à la commande.</p>
                </li>
                <li class="rounded-card border border-line bg-white p-3">
                    <p class="text-xs font-semibold text-ink">2. Saisissez référence + téléphone</p>
                    <p class="mt-0.5 text-xs text-muted">Le même numéro qu'à la commande.</p>
                </li>
                <li class="rounded-card border border-line bg-white p-3">
                    <p class="text-xs font-semibold text-ink">3. Suivez la frise</p>
                    <p class="mt-0.5 text-xs text-muted">Chaque étape se met à jour.</p>
                </li>
            </ol>

            {{-- Explication des statuts --}}
            <section class="mt-4 mb-6 rounded-card border border-line bg-white p-4" aria-labelledby="track-statuses">
                <h2 id="track-statuses" class="font-serif text-lg text-ink">Que veut dire chaque statut ?</h2>
                <ul class="mt-2.5 space-y-2.5">
                    @foreach (\App\Enums\OrderStatus::cases() as $status)
                        <li class="flex flex-wrap items-start gap-x-2.5 gap-y-1">
                            <span class="inline-flex flex-none rounded-full px-2.5 py-1 text-xs font-semibold {{ $status->badgeClass() }}">
                                {{ $status->label() }}
                            </span>
                            <span class="min-w-0 flex-1 basis-48 text-xs leading-relaxed text-muted">{{ $status->explanation() }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
@endsection
