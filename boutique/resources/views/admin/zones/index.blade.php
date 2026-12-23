@extends('layouts.admin')

@section('title', 'Zones de livraison')

@section('heading', 'Zones de livraison')

@section('subheading')
    Les villes desservies et leurs frais de livraison, appliqués au panier et à la commande.
@endsection

@section('actions')
    <x-ui.button href="{{ route('admin.zones.create') }}" size="sm">
        <x-icon name="plus" class="h-4 w-4" />
        Nouvelle zone
    </x-ui.button>
@endsection

@section('content')
    @php
        $fcfa = fn (int|float $amount) => \App\Support\Format::fcfa($amount);
    @endphp

    {{-- Seuil de livraison offerte (réglage global du magasin) --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-card border border-line bg-white p-4">
        <div class="flex items-start gap-3">
            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-gold-soft text-emerald-brand">
                <x-icon name="truck" class="h-4 w-4" />
            </span>
            <div>
                <p class="text-sm font-semibold text-ink">Livraison offerte dès {{ $fcfa($threshold) }}</p>
                <p class="text-xs text-muted">Ce seuil s'applique à toutes les zones. Le retrait en magasin reste toujours gratuit.</p>
            </div>
        </div>

        @if ($canManageSettings)
            <x-ui.button href="{{ route('admin.settings.edit') }}" variant="ghost" size="sm">
                <x-icon name="settings" class="h-4 w-4" />
                Modifier dans les réglages
            </x-ui.button>
        @endif
    </div>

    @if ($zones->isEmpty())
        <div class="mt-4">
            <x-ui.empty-state
                icon="truck"
                title="Aucune zone de livraison"
                text="Ajoutez au moins une zone (ex. Porto-Novo) pour proposer la livraison à la commande."
            >
                <x-ui.button href="{{ route('admin.zones.create') }}" size="sm">
                    <x-icon name="plus" class="h-4 w-4" />
                    Créer une zone
                </x-ui.button>
            </x-ui.empty-state>
        </div>
    @else
        <div class="mt-4 rounded-card border border-line bg-white">
            {{-- Tableau (bureau) --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-line bg-[#efece3] text-[10px] font-bold tracking-[1px] text-muted uppercase">
                            <th class="px-4 py-3">Zone</th>
                            <th class="px-4 py-3">Frais de livraison</th>
                            <th class="px-4 py-3">Commandes</th>
                            <th class="px-4 py-3">Statut</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($zones as $zone)
                            <tr class="border-b border-line last:border-0 hover:bg-[#fbfaf6]">
                                <td class="px-4 py-3 font-semibold text-ink">{{ $zone->name }}</td>
                                <td class="px-4 py-3">{{ $fcfa($zone->fee) }}</td>
                                <td class="px-4 py-3 text-muted">{{ $zone->orders_count }}</td>
                                <td class="px-4 py-3">
                                    <x-ui.badge :color="$zone->is_active ? 'emerald' : 'gray'">
                                        {{ $zone->is_active ? 'Active' : 'Désactivée' }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        <x-ui.button href="{{ route('admin.zones.edit', $zone) }}" variant="ghost" size="sm">
                                            <x-icon name="edit" class="h-3.5 w-3.5" />
                                            Modifier
                                        </x-ui.button>

                                        <form method="POST" action="{{ route('admin.zones.toggle', $zone) }}">
                                            @csrf
                                            <x-ui.button type="submit" variant="ghost" size="sm">
                                                <x-icon :name="$zone->is_active ? 'close' : 'check'" class="h-3.5 w-3.5" />
                                                {{ $zone->is_active ? 'Désactiver' : 'Activer' }}
                                            </x-ui.button>
                                        </form>

                                        <x-ui.button
                                            type="button"
                                            variant="danger"
                                            size="sm"
                                            x-on:click="$dispatch('open-modal', 'delete-zone-{{ $zone->id }}')"
                                        >
                                            <x-icon name="trash" class="h-3.5 w-3.5" />
                                            Supprimer
                                        </x-ui.button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Cartes (mobile) --}}
            <ul class="divide-y divide-line md:hidden">
                @foreach ($zones as $zone)
                    <li class="p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-semibold text-ink">{{ $zone->name }}</p>
                            <x-ui.badge :color="$zone->is_active ? 'emerald' : 'gray'">
                                {{ $zone->is_active ? 'Active' : 'Désactivée' }}
                            </x-ui.badge>
                        </div>
                        <p class="mt-0.5 text-[11px] text-muted">
                            {{ $fcfa($zone->fee) }} · {{ $zone->orders_count }} commande{{ $zone->orders_count > 1 ? 's' : '' }}
                        </p>

                        <div class="mt-3 flex flex-wrap gap-1.5">
                            <x-ui.button href="{{ route('admin.zones.edit', $zone) }}" variant="ghost" size="sm">
                                <x-icon name="edit" class="h-3.5 w-3.5" />
                                Modifier
                            </x-ui.button>

                            <form method="POST" action="{{ route('admin.zones.toggle', $zone) }}">
                                @csrf
                                <x-ui.button type="submit" variant="ghost" size="sm">
                                    <x-icon :name="$zone->is_active ? 'close' : 'check'" class="h-3.5 w-3.5" />
                                    {{ $zone->is_active ? 'Désactiver' : 'Activer' }}
                                </x-ui.button>
                            </form>

                            <x-ui.button
                                type="button"
                                variant="danger"
                                size="sm"
                                x-on:click="$dispatch('open-modal', 'delete-zone-{{ $zone->id }}')"
                            >
                                <x-icon name="trash" class="h-3.5 w-3.5" />
                            </x-ui.button>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>

        {{-- Modales de suppression --}}
        @foreach ($zones as $zone)
            <x-ui.modal name="delete-zone-{{ $zone->id }}" title="Supprimer la zone ?">
                @if ($zone->orders_count > 0)
                    <p>
                        La zone « <strong class="text-ink">{{ $zone->name }}</strong> » est rattachée à
                        {{ $zone->orders_count }} commande{{ $zone->orders_count > 1 ? 's' : '' }} :
                        elle ne peut pas être supprimée.
                    </p>
                    <p class="mt-2 text-xs">Désactivez-la : elle ne sera plus proposée à la commande, mais les commandes existantes gardent leur zone.</p>

                    <x-slot:footer>
                        <x-ui.button type="button" variant="ghost" size="sm" x-on:click="$dispatch('close-modal', 'delete-zone-{{ $zone->id }}')">
                            Fermer
                        </x-ui.button>
                        <form method="POST" action="{{ route('admin.zones.toggle', $zone) }}">
                            @csrf
                            <x-ui.button type="submit" size="sm">
                                <x-icon name="close" class="h-4 w-4" />
                                Désactiver la zone
                            </x-ui.button>
                        </form>
                    </x-slot:footer>
                @else
                    <p>
                        La zone « <strong class="text-ink">{{ $zone->name }}</strong> » sera définitivement supprimée.
                        Cette action est irréversible.
                    </p>

                    <x-slot:footer>
                        <x-ui.button type="button" variant="ghost" size="sm" x-on:click="$dispatch('close-modal', 'delete-zone-{{ $zone->id }}')">
                            Annuler
                        </x-ui.button>
                        <form method="POST" action="{{ route('admin.zones.destroy', $zone) }}">
                            @csrf
                            @method('DELETE')
                            <x-ui.button type="submit" variant="danger" size="sm">
                                <x-icon name="trash" class="h-4 w-4" />
                                Supprimer définitivement
                            </x-ui.button>
                        </form>
                    </x-slot:footer>
                @endif
            </x-ui.modal>
        @endforeach
    @endif
@endsection
