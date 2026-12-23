@extends('layouts.client')

@section('title', 'Mes commandes | '.$store['name'])
@section('meta_description', 'Retrouvez l\'historique de vos commandes MIXORA avec leur statut et leur détail.')

@php
    $fcfa = fn (int|float $amount) => \App\Support\Format::fcfa($amount);
@endphp

@section('content')
    <div class="mx-auto max-w-2xl px-4">
        <nav class="mt-4 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Fil d'Ariane">
            <a href="{{ route('account.index') }}" class="hover:text-emerald-brand">Mon compte</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span class="text-ink" aria-current="page">Mes commandes</span>
        </nav>

        <h1 class="mt-3 font-serif text-2xl text-ink sm:text-3xl">Mes commandes</h1>
        <p class="mt-0.5 text-sm text-muted">Toutes vos commandes, du plus récent au plus ancien.</p>

        @if ($orders->isEmpty())
            <div class="mt-5">
                <x-ui.empty-state icon="orders" title="Aucune commande pour le moment" text="Vos commandes apparaîtront ici après votre premier achat.">
                    <x-ui.button href="{{ route('shop.index') }}" size="sm">
                        <x-icon name="shop" class="h-4 w-4" />
                        Découvrir la boutique
                    </x-ui.button>
                </x-ui.empty-state>
            </div>
        @else
            <ul class="mt-4 space-y-3">
                @foreach ($orders as $order)
                    <li class="rounded-card border border-line bg-white p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-semibold text-ink">{{ $order->reference }}</p>
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $order->status->badgeClass() }}">
                                {{ $order->status->label() }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-muted">
                            {{ $order->created_at->format('d/m/Y à H:i') }} ·
                            {{ $order->items_count }} article{{ $order->items_count > 1 ? 's' : '' }} ·
                            {{ $fcfa($order->total) }}
                        </p>
                        <p class="mt-0.5 text-[11px] text-muted">
                            {{ $order->mode->label() }}@if ($order->zone) - {{ $order->zone->name }}@endif · {{ $order->payment_method->label() }}
                            ({{ $order->payment_status->label() }})
                        </p>

                        <x-ui.button href="{{ route('account.orders.show', $order) }}" variant="outline" size="sm" class="mt-2">
                            Voir le détail
                            <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                        </x-ui.button>
                    </li>
                @endforeach
            </ul>

            <x-ui.pagination :paginator="$orders" />
        @endif
    </div>
@endsection
