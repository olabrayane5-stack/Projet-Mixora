@extends('layouts.admin')

@section('title', 'Administrateurs')

@section('heading', 'Administrateurs')

@section('subheading')
    Les comptes qui accèdent à l'administration (propriétaire, gestionnaire, lecteur).
@endsection

@section('actions')
    <x-ui.button href="{{ route('admin.admins.create') }}" size="sm">
        <x-icon name="plus" class="h-4 w-4" />
        Inviter un administrateur
    </x-ui.button>
@endsection

@section('content')
    @php
        $currentUser = auth()->user();
        $roleColor = fn (\App\Enums\UserRole $role) => match ($role) {
            \App\Enums\UserRole::Proprietaire => 'gold',
            \App\Enums\UserRole::Gestionnaire => 'blue',
            default => 'gray',
        };
    @endphp

    <x-ui.alert type="info">
        <strong>Rôles :</strong>
        propriétaire = tout ; gestionnaire = commandes, produits, rayons, zones (sans réglages ni comptes) ;
        lecteur = consultation du tableau de bord, des commandes et des clientes.
    </x-ui.alert>

    <div class="mt-4 rounded-card border border-line bg-white">
        {{-- Tableau (bureau) --}}
        <div class="hidden overflow-x-auto md:block">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-line bg-[#efece3] text-[10px] font-bold tracking-[1px] text-muted uppercase">
                        <th class="px-4 py-3">Administrateur</th>
                        <th class="px-4 py-3">Rôle</th>
                        <th class="px-4 py-3">Statut</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($admins as $admin)
                        <tr class="border-b border-line last:border-0 hover:bg-[#fbfaf6]">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-gold-soft font-serif text-sm font-bold text-emerald-brand">
                                        {{ mb_strtoupper(mb_substr($admin->name, 0, 1)) }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="flex flex-wrap items-center gap-1.5 font-semibold text-ink">
                                            {{ $admin->name }}
                                            @if ($admin->is($currentUser))
                                                <x-ui.badge color="emerald">Vous</x-ui.badge>
                                            @endif
                                        </p>
                                        <p class="text-[11px] text-muted">{{ $admin->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <x-ui.badge :color="$roleColor($admin->role)">{{ $admin->role->label() }}</x-ui.badge>
                            </td>
                            <td class="px-4 py-3">
                                <x-ui.badge :color="$admin->is_active ? 'emerald' : 'red'">
                                    {{ $admin->is_active ? 'Actif' : 'Désactivé' }}
                                </x-ui.badge>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center justify-end gap-1.5">
                                    <x-ui.button href="{{ route('admin.admins.edit', $admin) }}" variant="ghost" size="sm">
                                        <x-icon name="edit" class="h-3.5 w-3.5" />
                                        Modifier
                                    </x-ui.button>

                                    @unless ($admin->is($currentUser))
                                        <form method="POST" action="{{ route('admin.admins.toggle', $admin) }}">
                                            @csrf
                                            <x-ui.button type="submit" :variant="$admin->is_active ? 'danger' : 'ghost'" size="sm">
                                                <x-icon :name="$admin->is_active ? 'close' : 'check'" class="h-3.5 w-3.5" />
                                                {{ $admin->is_active ? 'Désactiver' : 'Activer' }}
                                            </x-ui.button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Cartes (mobile) --}}
        <ul class="divide-y divide-line md:hidden">
            @foreach ($admins as $admin)
                <li class="p-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-gold-soft font-serif text-sm font-bold text-emerald-brand">
                            {{ mb_strtoupper(mb_substr($admin->name, 0, 1)) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <p class="font-semibold text-ink">{{ $admin->name }}</p>
                                @if ($admin->is($currentUser))
                                    <x-ui.badge color="emerald">Vous</x-ui.badge>
                                @endif
                                <x-ui.badge :color="$admin->is_active ? 'emerald' : 'red'">
                                    {{ $admin->is_active ? 'Actif' : 'Désactivé' }}
                                </x-ui.badge>
                            </div>
                            <p class="mt-0.5 text-[11px] text-muted">{{ $admin->email }}</p>
                            <p class="mt-0.5 text-[11px] text-muted">{{ $admin->role->label() }}</p>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-1.5">
                        <x-ui.button href="{{ route('admin.admins.edit', $admin) }}" variant="ghost" size="sm">
                            <x-icon name="edit" class="h-3.5 w-3.5" />
                            Modifier
                        </x-ui.button>
                        @unless ($admin->is($currentUser))
                            <form method="POST" action="{{ route('admin.admins.toggle', $admin) }}">
                                @csrf
                                <x-ui.button type="submit" :variant="$admin->is_active ? 'danger' : 'ghost'" size="sm">
                                    <x-icon :name="$admin->is_active ? 'close' : 'check'" class="h-3.5 w-3.5" />
                                    {{ $admin->is_active ? 'Désactiver' : 'Activer' }}
                                </x-ui.button>
                            </form>
                        @endunless
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
@endsection
