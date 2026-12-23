@extends('layouts.admin')

@php
    $fcfa = fn (int|float $amount) => \App\Support\Format::fcfa($amount);
@endphp

@section('title', 'Cliente '.$customer->name)

@section('heading', $customer->name)

@section('subheading')
    {{ $customer->email }}@if ($customer->phone) · {{ \App\Support\Format::phoneDisplay($customer->phone) }}@endif
@endsection

@section('actions')
    <x-ui.button href="{{ route('admin.customers.index') }}" variant="ghost" size="sm">
        <x-icon name="arrow-left" class="h-4 w-4" />
        Toutes les clientes
    </x-ui.button>
    @if ($whatsappUrl)
        <x-ui.button href="{{ $whatsappUrl }}" target="_blank" rel="noopener" variant="whatsapp" size="sm">
            <x-icon name="whatsapp" class="h-4 w-4" />
            WhatsApp
        </x-ui.button>
    @endif
@endsection

@section('content')
    {{-- Indicateurs --}}
    <section class="grid grid-cols-3 gap-3" aria-label="Indicateurs de la cliente">
        <div class="rounded-card border border-line bg-white p-4">
            <p class="text-[10px] font-bold tracking-[1.2px] text-muted uppercase">Commandes</p>
            <p class="mt-1 font-serif text-xl text-ink">{{ $activeOrdersCount }}</p>
        </div>
        <div class="rounded-card border border-line bg-white p-4">
            <p class="text-[10px] font-bold tracking-[1.2px] text-muted uppercase">Total dépensé</p>
            <p class="mt-1 font-serif text-xl text-emerald-brand">{{ $fcfa($totalSpent) }}</p>
        </div>
        <div class="rounded-card border border-line bg-white p-4">
            <p class="text-[10px] font-bold tracking-[1.2px] text-muted uppercase">Panier moyen</p>
            <p class="mt-1 font-serif text-xl text-ink">{{ $fcfa($averageBasket) }}</p>
        </div>
    </section>

    <div class="mt-4 grid gap-4 lg:grid-cols-[minmax(0,1fr)_340px] lg:items-start">
        {{-- Historique --}}
        <section class="rounded-card border border-line bg-white p-4 sm:p-5" aria-labelledby="customer-orders">
            <h2 id="customer-orders" class="font-serif text-lg text-ink">Historique des commandes</h2>

            @if ($orders->isEmpty())
                <x-ui.empty-state
                    class="mt-3 border-0 bg-cream/60"
                    icon="orders"
                    title="Aucune commande"
                    text="Cette cliente n'a pas encore commandé avec son compte."
                />
            @else
                <ul class="mt-2 divide-y divide-line">
                    @foreach ($orders as $order)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                            <div class="min-w-0">
                                <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-emerald-brand hover:underline">
                                    {{ $order->reference }}
                                </a>
                                <p class="text-[11px] text-muted">
                                    {{ $order->created_at->format('d/m/Y H:i') }} · {{ $order->items_count }} article{{ $order->items_count > 1 ? 's' : '' }} ·
                                    {{ $order->mode->label() }}@if ($order->zone) - {{ $order->zone->name }}@endif
                                </p>
                            </div>
                            <div class="flex flex-none items-center gap-2">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $order->status->badgeClass() }}">
                                    {{ $order->status->label() }}
                                </span>
                                <span class="font-semibold whitespace-nowrap text-ink">{{ $fcfa($order->total) }}</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-2 text-[11px] text-muted">Les commandes annulées sont affichées mais exclues du total dépensé.</p>
            @endif
        </section>

        <div class="space-y-4">
            {{-- Coordonnées --}}
            <section class="rounded-card border border-line bg-white p-4 sm:p-5" aria-labelledby="customer-info">
                <h2 id="customer-info" class="font-serif text-lg text-ink">Coordonnées</h2>

                <dl class="mt-2 space-y-2 text-sm">
                    <div>
                        <dt class="text-[11px] font-bold tracking-[1.2px] text-muted uppercase">Nom</dt>
                        <dd class="text-ink">{{ $customer->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-bold tracking-[1.2px] text-muted uppercase">Email</dt>
                        <dd><a href="mailto:{{ $customer->email }}" class="break-all text-emerald-brand hover:underline">{{ $customer->email }}</a></dd>
                    </div>
                    @if ($customer->phone)
                        <div>
                            <dt class="text-[11px] font-bold tracking-[1.2px] text-muted uppercase">Téléphone</dt>
                            <dd><a href="tel:{{ $customer->phone }}" class="text-emerald-brand hover:underline">{{ \App\Support\Format::phoneDisplay($customer->phone) }}</a></dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-[11px] font-bold tracking-[1.2px] text-muted uppercase">Inscrite le</dt>
                        <dd class="text-ink">{{ $customer->created_at->format('d/m/Y') }}</dd>
                    </div>
                </dl>
            </section>

            {{-- Adresses --}}
            <section class="rounded-card border border-line bg-white p-4 sm:p-5" aria-labelledby="customer-addresses">
                <h2 id="customer-addresses" class="font-serif text-lg text-ink">Adresses</h2>

                @if ($customer->addresses->isEmpty())
                    <p class="mt-2 text-xs text-muted">Aucune adresse enregistrée.</p>
                @else
                    <ul class="mt-2 space-y-2">
                        @foreach ($customer->addresses as $address)
                            <li class="rounded-[10px] border border-line bg-cream/50 px-3 py-2 text-xs text-ink">
                                <p class="font-semibold">{{ $address->label ?: 'Adresse' }}</p>
                                <p class="text-muted">
                                    {{ $address->street }}
                                    @if ($address->landmark) · Repère : {{ $address->landmark }} @endif
                                    @if ($address->city) · {{ $address->city }} @endif
                                    @if ($address->zone) · {{ $address->zone->name }} @endif
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
@endsection
