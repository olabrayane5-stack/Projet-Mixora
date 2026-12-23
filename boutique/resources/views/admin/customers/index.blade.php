@extends('layouts.admin')

@section('title', 'Clientes')

@section('heading', 'Clientes')

@section('subheading')
    Les clientes ayant créé un compte. Les commandes invitées (sans compte) ne sont pas rattachées ici.
@endsection

@section('content')
    @php
        $fcfa = fn (int|float $amount) => \App\Support\Format::fcfa($amount);
    @endphp

    <form method="GET" action="{{ route('admin.customers.index') }}" class="rounded-card border border-line bg-white p-3 sm:p-4">
        <div class="flex flex-col gap-2 sm:flex-row">
            <div class="relative flex-1">
                <label for="customer-search" class="sr-only">Rechercher une cliente</label>
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted" />
                <input
                    id="customer-search"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Nom, email ou téléphone…"
                    class="form-input pl-9"
                >
            </div>
            <div class="flex gap-2">
                <x-ui.button type="submit" size="sm">
                    <x-icon name="search" class="h-4 w-4" />
                    Rechercher
                </x-ui.button>
                @if ($search !== '')
                    <x-ui.button href="{{ route('admin.customers.index') }}" variant="ghost" size="sm">
                        <x-icon name="close" class="h-4 w-4" />
                        Réinitialiser
                    </x-ui.button>
                @endif
            </div>
        </div>
    </form>

    @if ($customers->isEmpty())
        <div class="mt-4">
            <x-ui.empty-state
                icon="user"
                :title="$search !== '' ? 'Aucune cliente ne correspond' : 'Aucune cliente pour le moment'"
                :text="$search !== '' ? 'Essayez un autre nom, email ou téléphone.' : 'Les clientes apparaîtront ici dès qu\'un compte sera créé sur la boutique (facultatif pour commander).'"
            />
        </div>
    @else
        <div class="mt-4 rounded-card border border-line bg-white">
            {{-- Tableau (bureau) --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-line bg-[#efece3] text-[10px] font-bold tracking-[1px] text-muted uppercase">
                            <th class="px-4 py-3">Cliente</th>
                            <th class="px-4 py-3">Téléphone</th>
                            <th class="px-4 py-3">Commandes</th>
                            <th class="px-4 py-3">Total dépensé</th>
                            <th class="px-4 py-3">Inscrite le</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($customers as $customer)
                            <tr class="border-b border-line last:border-0 hover:bg-[#fbfaf6]">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-gold-soft font-serif text-sm font-bold text-emerald-brand">
                                            {{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-ink">{{ $customer->name }}</p>
                                            <p class="text-[11px] text-muted">{{ $customer->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-muted">
                                    {{ $customer->phone ? \App\Support\Format::phoneDisplay($customer->phone) : '—' }}
                                </td>
                                <td class="px-4 py-3">{{ $customer->orders_count }}</td>
                                <td class="px-4 py-3 font-semibold whitespace-nowrap text-ink">{{ $fcfa((int) ($customer->orders_total ?? 0)) }}</td>
                                <td class="px-4 py-3 text-muted">{{ $customer->created_at->format('d/m/Y') }}</td>
                                <td class="px-4 py-3 text-right">
                                    <x-ui.button href="{{ route('admin.customers.show', $customer) }}" variant="ghost" size="sm">
                                        Ouvrir
                                        <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                                    </x-ui.button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Cartes (mobile, maquette A8) --}}
            <ul class="divide-y divide-line md:hidden">
                @foreach ($customers as $customer)
                    <li>
                        <a href="{{ route('admin.customers.show', $customer) }}" class="flex items-center gap-3 p-4 hover:bg-cream">
                            <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-gold-soft font-serif text-sm font-bold text-emerald-brand">
                                {{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-ink">{{ $customer->name }}</p>
                                <p class="text-[11px] text-muted">
                                    {{ $customer->orders_count }} commande{{ $customer->orders_count > 1 ? 's' : '' }} · {{ $fcfa((int) ($customer->orders_total ?? 0)) }}
                                </p>
                            </div>
                            <x-icon name="chevron-right" class="h-4 w-4 flex-none text-muted" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>

        <x-ui.pagination :paginator="$customers" />
    @endif
@endsection
