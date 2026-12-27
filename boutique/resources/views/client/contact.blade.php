@extends('layouts.client')

@section('title', 'Contact et magasin — '.$store['name'])
@section('meta_description', 'Contactez MIXORA à Porto-Novo, Bénin : adresse, horaires, téléphone, email, WhatsApp et réseaux sociaux.')

@php
    $mapUrl = 'https://maps.google.com/?q='.rawurlencode($store['address']);
    $socials = array_filter([
        'Instagram' => $store['social_instagram'],
        'Facebook' => $store['social_facebook'],
        'TikTok' => $store['social_tiktok'],
    ]);
@endphp

@section('content')
    <div class="mx-auto max-w-2xl px-4">
        <nav class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Fil d'Ariane">
            <a href="{{ route('home') }}" class="-mx-1 inline-flex min-h-[44px] items-center px-1 hover:text-emerald-brand">Accueil</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span class="text-ink" aria-current="page">Contact</span>
        </nav>

        <h1 class="mt-1 font-serif text-2xl text-ink sm:text-3xl">Nous contacter</h1>
        <p class="mt-0.5 text-sm text-muted">
            {{ $store['name'] }} vous répond sur WhatsApp ou au magasin, {{ $store['hours'] }}.
        </p>

        {{-- Carte (emplacement maquette 11) --}}
        <a
            href="{{ $mapUrl }}"
            target="_blank"
            rel="noopener"
            class="mt-4 flex h-40 items-center justify-center rounded-card border border-line bg-gradient-to-br from-[#e6efe9] to-cream text-center transition-colors hover:border-emerald-brand/50"
            aria-label="Ouvrir {{ $store['address'] }} dans Google Maps"
        >
            <span class="px-4">
                <x-icon name="pin" class="mx-auto h-8 w-8 text-emerald-brand" />
                <span class="mt-1 block font-serif text-lg text-ink">{{ $store['name'] }}</span>
                <span class="block text-xs text-muted">{{ $store['address'] }} · ouvrir la carte</span>
            </span>
        </a>

        {{-- Horaires d'ouverture --}}
        <section class="mt-4 flex items-start gap-3 rounded-card border border-[#e6d39a] bg-gold-soft p-4 text-[#5c4d18]" aria-labelledby="contact-hours">
            <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-white/70 text-emerald-brand">
                <x-icon name="clock" class="h-5 w-5" />
            </span>
            <div>
                <h2 id="contact-hours" class="font-serif text-base text-emerald-deep">Horaires d'ouverture</h2>
                <p class="mt-0.5 text-sm font-semibold text-emerald-deep">Ouvert {{ $store['hours'] }}</p>
                <p class="mt-0.5 text-xs">
                    {{ $store['address'] }} · {{ $store['is_open'] ? 'La boutique est ouverte.' : 'La boutique est fermée pour le moment.' }}
                </p>
            </div>
        </section>

        {{-- Coordonnées --}}
        <dl class="mt-4 overflow-hidden rounded-card border border-line bg-white text-sm">
            <div class="flex items-start justify-between gap-3 border-b border-line px-4 py-3.5">
                <dt class="inline-flex items-center gap-2 text-muted">
                    <x-icon name="pin" class="h-4 w-4 text-emerald-brand" />
                    Adresse
                </dt>
                <dd class="text-right font-semibold text-ink">{{ $store['address'] }}</dd>
            </div>
            <div class="flex items-start justify-between gap-3 border-b border-line px-4 py-3.5">
                <dt class="inline-flex items-center gap-2 text-muted">
                    <x-icon name="clock" class="h-4 w-4 text-emerald-brand" />
                    Horaires
                </dt>
                <dd class="text-right font-semibold text-ink">{{ $store['hours'] }}</dd>
            </div>
            @if ($store['phone'])
                <div class="flex items-start justify-between gap-3 border-b border-line px-4 py-3.5">
                    <dt class="inline-flex items-center gap-2 text-muted">
                        <x-icon name="phone" class="h-4 w-4 text-emerald-brand" />
                        Téléphone
                    </dt>
                    <dd class="text-right font-semibold">
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $store['phone']) }}" class="inline-flex min-h-[44px] items-center -my-3 text-emerald-brand hover:underline">{{ $store['phone'] }}</a>
                    </dd>
                </div>
            @endif
            @if ($store['email'])
                <div class="flex items-start justify-between gap-3 px-4 py-3.5">
                    <dt class="inline-flex items-center gap-2 text-muted">
                        <x-icon name="mail" class="h-4 w-4 text-emerald-brand" />
                        Email
                    </dt>
                    <dd class="text-right font-semibold">
                        <a href="mailto:{{ $store['email'] }}" class="inline-flex min-h-[44px] items-center -my-3 break-all text-emerald-brand hover:underline">{{ $store['email'] }}</a>
                    </dd>
                </div>
            @endif
        </dl>

        {{-- WhatsApp + appeler / email --}}
        @if ($store['whatsapp'] !== '')
            <x-ui.button href="{{ $whatsappUrl }}" target="_blank" rel="noopener" variant="whatsapp" size="lg" class="mt-4 w-full">
                <x-icon name="whatsapp" class="h-5 w-5" />
                Écrire sur WhatsApp
            </x-ui.button>
        @endif

        @if ($store['phone'] !== '' || $store['email'] !== '')
            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                @if ($store['phone'] !== '')
                    <x-ui.button href="tel:{{ preg_replace('/[^0-9+]/', '', $store['phone']) }}" variant="ghost">
                        <x-icon name="phone" class="h-4 w-4" />
                        Appeler
                    </x-ui.button>
                @endif
                @if ($store['email'] !== '')
                    <x-ui.button href="mailto:{{ $store['email'] }}" variant="ghost">
                        <x-icon name="mail" class="h-4 w-4" />
                        Email
                    </x-ui.button>
                @endif
            </div>
        @endif

        {{-- Livraison et paiement --}}
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <section class="rounded-card border border-line bg-white p-4" aria-labelledby="contact-shipping">
                <h2 id="contact-shipping" class="flex items-center gap-2 font-serif text-base text-ink">
                    <x-icon name="truck" class="h-4 w-4 text-emerald-brand" />
                    Livraison
                </h2>
                @if ($zones->isEmpty())
                    <p class="mt-1.5 text-xs text-muted">Zones en cours de mise à jour - écrivez-nous sur WhatsApp.</p>
                @else
                    <ul class="mt-1.5 space-y-1 text-xs text-muted">
                        @foreach ($zones as $zone)
                            <li class="flex items-baseline justify-between gap-3">
                                <span>{{ $zone->name }}</span>
                                <span class="flex-none font-semibold text-ink">{{ \App\Support\Format::fcfa($zone->fee) }}</span>
                            </li>
                        @endforeach
                        <li class="flex items-baseline justify-between gap-3">
                            <span>Retrait en magasin</span>
                            <span class="flex-none font-semibold text-emerald-brand">Gratuit</span>
                        </li>
                    </ul>
                    <p class="mt-1.5 text-xs text-muted">Offerte dès {{ \App\Support\Format::fcfa($store['free_shipping_threshold']) }} d'achat.</p>
                @endif
            </section>

            <section class="rounded-card border border-line bg-white p-4" aria-labelledby="contact-payment">
                <h2 id="contact-payment" class="flex items-center gap-2 font-serif text-base text-ink">
                    <x-icon name="lock" class="h-4 w-4 text-emerald-brand" />
                    Paiement
                </h2>
                @if ($paymentMethods === [])
                    <p class="mt-1.5 text-xs text-muted">Moyens de paiement en cours de mise à jour - écrivez-nous sur WhatsApp.</p>
                @else
                    <ul class="mt-1.5 flex flex-wrap gap-1.5">
                        @foreach ($paymentMethods as $method)
                            <li class="rounded-full bg-cream px-2.5 py-1 text-xs font-semibold text-ink">{{ $method->label() }}</li>
                        @endforeach
                    </ul>
                    <p class="mt-1.5 text-xs text-muted">Paiement confirmé avec le magasin sur WhatsApp après la commande.</p>
                @endif
            </section>
        </div>

        {{-- FAQ courte + liens utiles (masquée si la FAQ ne contient aucune réponse) --}}
        @if ($shortFaq !== [])
            <section class="mt-4 rounded-card border border-line bg-white p-4" aria-labelledby="contact-faq">
                <div class="flex items-baseline justify-between gap-3">
                    <h2 id="contact-faq" class="font-serif text-base text-ink">Questions fréquentes</h2>
                    <a href="{{ route('pages.show', 'faq') }}" class="link-emerald inline-flex min-h-[44px] items-center text-xs">Tout voir</a>
                </div>
                <div class="mt-0.5 divide-y divide-line">
                    @foreach ($shortFaq as $item)
                        <details class="group">
                            <summary class="flex min-h-[44px] cursor-pointer list-none items-center justify-between gap-3 py-2.5 text-sm font-semibold text-ink">
                                <span>{{ $item['question'] }}</span>
                                <x-icon name="chevron-right" class="h-4 w-4 flex-none text-muted transition-transform group-open:rotate-90" />
                            </summary>
                            <p class="pb-2.5 text-xs leading-relaxed text-muted">{{ $item['answer'] }}</p>
                        </details>
                    @endforeach
                </div>
                <ul class="mt-3 grid gap-0.5 border-t border-dashed border-line pt-3 text-xs sm:grid-cols-2">
                    <li><a href="{{ route('pages.show', 'faq') }}" class="link-emerald inline-flex min-h-[44px] items-center">Toutes les questions fréquentes</a></li>
                    <li><a href="{{ route('orders.track') }}" class="link-emerald inline-flex min-h-[44px] items-center">Suivre ma commande</a></li>
                    <li><a href="{{ route('pages.show', 'retours-remboursements') }}" class="link-emerald inline-flex min-h-[44px] items-center">Retours et remboursements</a></li>
                    <li><a href="{{ route('pages.show', 'cgv') }}" class="link-emerald inline-flex min-h-[44px] items-center">Conditions générales de vente</a></li>
                </ul>
            </section>
        @endif

        {{-- Réseaux sociaux --}}
        @if ($socials !== [])
            <h2 class="mt-5 text-xs font-bold tracking-[1.2px] text-muted uppercase">Réseaux sociaux</h2>
            <div class="mt-3 grid grid-cols-3 gap-2">
                @foreach ($socials as $label => $url)
                    <x-ui.button href="{{ $url }}" target="_blank" rel="noopener" variant="ghost">
                        {{ $label }}
                    </x-ui.button>
                @endforeach
            </div>
        @endif

        <div class="mt-5 rounded-[10px] border border-dashed border-line bg-white px-4 py-3 text-xs text-muted">
            <p class="flex items-start gap-2">
                <x-icon name="truck" class="mt-0.5 h-4 w-4 flex-none text-emerald-brand" />
                <span>Livraison Porto-Novo, Cotonou et autres villes du Bénin. Retrait gratuit au magasin.</span>
            </p>
            <p class="mt-2 flex items-start gap-2">
                <x-icon name="shop" class="mt-0.5 h-4 w-4 flex-none text-emerald-brand" />
                <span>Une question sur une commande ? Gardez votre référence sous la main : le suivi est aussi disponible en ligne.</span>
            </p>
        </div>

        <p class="mt-4 mb-6 text-center text-xs text-muted">{{ $store['name'] }} — {{ $store['tagline'] }}</p>
    </div>
@endsection
