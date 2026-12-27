@extends('layouts.admin')

@section('title', 'Commandes')

@section('heading', 'Commandes')

@section('subheading')
    Toutes les commandes reçues sur le site : suivi, statuts, paiements et export.
@endsection

@section('actions')
    <x-ui.button href="{{ route('admin.orders.export', request()->query()) }}" variant="ghost" size="sm">
        <x-icon name="box" class="h-4 w-4" />
        Export CSV
    </x-ui.button>
    <x-ui.button href="{{ route('admin.sales.create') }}" size="sm">
        <x-icon name="shop" class="h-4 w-4" />
        Vente en magasin
    </x-ui.button>
@endsection

@section('content')
    @php
        $fcfa = fn (int|float $amount) => \App\Support\Format::fcfa($amount);
        $hasFilters = $search !== '' || $status !== '' || $from !== null || $to !== null;
    @endphp

    {{-- Filtres --}}
    <form method="GET" action="{{ route('admin.orders.index') }}" class="rounded-card border border-line bg-white p-3 sm:p-4">
        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_180px_150px_150px_auto]">
            <div class="relative sm:col-span-2 lg:col-span-1">
                <label for="order-search" class="sr-only">Rechercher une commande</label>
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted" />
                <input
                    id="order-search"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Référence, nom, téléphone…"
                    class="form-input pl-9"
                >
            </div>

            <div>
                <label for="order-status" class="sr-only">Statut</label>
                <select id="order-status" name="statut" class="form-input h-[42px] py-0">
                    <option value="">Tous les statuts</option>
                    @foreach ($statuses as $case)
                        <option value="{{ $case->value }}" @selected($status === $case->value)>{{ $case->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="order-from" class="sr-only">Du</label>
                <input id="order-from" type="date" name="du" value="{{ $from }}" class="form-input h-[42px] py-0" title="Du">
            </div>

            <div>
                <label for="order-to" class="sr-only">Au</label>
                <input id="order-to" type="date" name="au" value="{{ $to }}" class="form-input h-[42px] py-0" title="Au">
            </div>

            <div class="flex gap-2">
                <x-ui.button type="submit" size="sm" class="flex-1 lg:flex-none">
                    <x-icon name="search" class="h-4 w-4" />
                    Filtrer
                </x-ui.button>
                @if ($hasFilters)
                    <x-ui.button href="{{ route('admin.orders.index') }}" variant="ghost" size="sm">
                        <x-icon name="close" class="h-4 w-4" />
                        <span class="sr-only sm:not-sr-only">Réinitialiser</span>
                    </x-ui.button>
                @endif
            </div>
        </div>
    </form>

    @if ($orders->isEmpty())
        <div class="mt-4">
            <x-ui.empty-state
                icon="orders"
                :title="$hasFilters ? 'Aucune commande ne correspond' : 'Aucune commande pour le moment'"
                :text="$hasFilters ? 'Modifiez la recherche, le statut ou la période.' : 'Les commandes passées sur la boutique apparaîtront ici.'"
            >
                @if ($hasFilters)
                    <x-ui.button href="{{ route('admin.orders.index') }}" variant="ghost" size="sm">
                        <x-icon name="close" class="h-4 w-4" />
                        Réinitialiser les filtres
                    </x-ui.button>
                @endif
            </x-ui.empty-state>
        </div>
    @else
        <div class="mt-4 rounded-card border border-line bg-white">
            {{-- Tableau (bureau) --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-line bg-[#efece3] text-xs font-bold tracking-[1px] text-muted uppercase">
                            <th class="px-4 py-3">Commande</th>
                            <th class="px-4 py-3">Cliente</th>
                            <th class="px-4 py-3">Mode</th>
                            <th class="px-4 py-3">Paiement</th>
                            <th class="px-4 py-3">Total</th>
                            <th class="px-4 py-3">Statut</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr class="border-b border-line last:border-0 hover:bg-[#fbfaf6]">
                                <td class="px-4 py-3">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex min-h-[44px] items-center font-semibold text-emerald-brand hover:underline">
                                        {{ $order->reference }}
                                    </a>
                                    <p class="text-xs text-muted">
                                        {{ $order->created_at->format('d/m/Y H:i') }}
                                        @if ($order->channel === 'counter') · Comptoir @endif
                                    </p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-ink">{{ $order->customer_name }}</p>
                                    <p class="text-xs text-muted">{{ \App\Support\Format::phoneDisplay($order->phone) }}</p>
                                </td>
                                <td class="px-4 py-3 text-muted">
                                    {{ $order->mode->label() }}
                                    @if ($order->zone)
                                        <span class="block text-xs">{{ $order->zone->name }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <p class="text-xs">{{ $order->payment_method->label() }}</p>
                                    <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-xs font-bold {{ $order->payment_status->badgeClass() }}">
                                        {{ $order->payment_status->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-semibold whitespace-nowrap text-ink">{{ $fcfa($order->total) }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $order->status->badgeClass() }}">
                                        {{ $order->status->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <x-ui.button href="{{ route('admin.orders.show', $order) }}" variant="ghost" size="sm">
                                        Ouvrir
                                        <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                                    </x-ui.button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Cartes (mobile, maquette A3) --}}
            <ul class="divide-y divide-line md:hidden">
                @foreach ($orders as $order)
                    <li class="p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex min-h-[44px] items-center font-semibold text-emerald-brand">
                                {{ $order->reference }}
                            </a>
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $order->status->badgeClass() }}">
                                {{ $order->status->label() }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-muted">
                            {{ $order->created_at->format('d/m H:i') }} · {{ $order->customer_name }} · {{ $fcfa($order->total) }}
                            @if ($order->channel === 'counter') · Vente en magasin @endif
                        </p>
                        <p class="mt-0.5 text-xs text-muted">
                            {{ $order->mode->label() }}@if ($order->zone) - {{ $order->zone->name }}@endif · {{ $order->payment_method->label() }}
                            <span class="font-semibold {{ $order->payment_status->value === 'recu' ? 'text-emerald-brand' : 'text-[#7a6114]' }}">
                                ({{ $order->payment_status->label() }})
                            </span>
                        </p>
                        <x-ui.button href="{{ route('admin.orders.show', $order) }}" variant="ghost" size="sm" class="mt-2">
                            Ouvrir
                            <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                        </x-ui.button>
                    </li>
                @endforeach
            </ul>
        </div>

        <x-ui.pagination :paginator="$orders" />
    @endif
@endsection
