@php
    $user = auth()->user();
    $storeName = \App\Models\Setting::get('store_name', 'MIXORA');

    $links = [
        ['label' => 'Tableau de bord', 'icon' => 'dashboard', 'route' => 'admin.dashboard', 'active' => request()->routeIs('admin.dashboard'), 'ability' => null],
        ['label' => 'Commandes', 'icon' => 'orders', 'route' => 'admin.orders.index', 'active' => request()->routeIs('admin.orders.*'), 'ability' => 'view-orders'],
        ['label' => 'Vente en magasin', 'icon' => 'shop', 'route' => 'admin.sales.create', 'active' => request()->routeIs('admin.sales.*'), 'ability' => 'manage-orders'],
        ['label' => 'Produits', 'icon' => 'box', 'route' => 'admin.products.index', 'active' => request()->routeIs('admin.products.*'), 'ability' => 'manage-products'],
        ['label' => 'Rayons', 'icon' => 'grid', 'route' => 'admin.categories.index', 'active' => request()->routeIs('admin.categories.*'), 'ability' => 'manage-categories'],
        ['label' => 'Zones de livraison', 'icon' => 'truck', 'route' => 'admin.zones.index', 'active' => request()->routeIs('admin.zones.*'), 'ability' => 'manage-zones'],
        ['label' => 'Clientes', 'icon' => 'user', 'route' => 'admin.customers.index', 'active' => request()->routeIs('admin.customers.*'), 'ability' => 'view-customers'],
        ['label' => 'Administrateurs', 'icon' => 'lock', 'route' => 'admin.admins.index', 'active' => request()->routeIs('admin.admins.*'), 'ability' => 'manage-admins'],
        ['label' => 'Réglages du magasin', 'icon' => 'settings', 'route' => 'admin.settings.edit', 'active' => request()->routeIs('admin.settings.*'), 'ability' => 'manage-settings'],
    ];
@endphp

<div class="flex h-full flex-col text-white" style="background-color: #0B4F43">
    <div class="px-5 pt-6 pb-5">
        <a href="{{ route('admin.dashboard') }}" class="inline-flex min-h-[44px] items-center font-serif text-lg font-bold tracking-[4px] text-white" aria-label="MIXORA Administration — Tableau de bord">
            {{ $storeName }}
        </a>
        <p class="mt-0.5 text-xs font-semibold tracking-[2px] text-gold-soft uppercase">Administration</p>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-3" aria-label="Navigation administration">
        @foreach ($links as $link)
            @if (! $link['ability'] || $user?->hasPermission($link['ability']))
                <a
                    href="{{ route($link['route']) }}"
                    class="flex min-h-[44px] items-center gap-2.5 rounded-[10px] border-l-4 px-3 py-2.5 text-sm transition-colors {{ $link['active'] ? 'border-[#C99A2E] bg-white font-bold text-[#0B4F43] shadow-sm' : 'border-transparent text-white hover:bg-[#14705f] hover:text-white' }}"
                    @if ($link['active']) aria-current="page" @endif
                >
                    <x-icon :name="$link['icon']" class="h-[18px] w-[18px] flex-none" />
                    {{ $link['label'] }}
                </a>
            @endif
        @endforeach
    </nav>

    <div class="border-t border-white/15 px-4 py-4">
        <div class="flex items-center gap-3">
            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-gold-soft font-serif text-sm font-bold text-emerald-deep" aria-hidden="true">
                {{ $user ? mb_strtoupper(mb_substr($user->name, 0, 1)) : 'M' }}
            </span>
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold">{{ $user?->name }}</p>
                <p class="truncate text-xs text-white">{{ $user?->role?->label() }}</p>
                <a href="{{ route('admin.password.edit') }}" class="mt-0.5 inline-flex min-h-[44px] items-center gap-1 text-xs text-white hover:text-white">
                    <x-icon name="lock" class="h-3 w-3" />
                    Changer mon mot de passe
                </a>
            </div>
        </div>

        <div class="mt-3 flex items-center gap-2">
            <a
                href="{{ route('home') }}"
                target="_blank"
                rel="noopener"
                class="flex min-h-[44px] flex-1 items-center justify-center gap-1.5 rounded-[9px] border border-white/40 px-2 py-2 text-xs font-semibold text-white hover:bg-[#14705f]"
            >
                <x-icon name="shop" class="h-3.5 w-3.5" />
                Boutique
            </a>
            <form method="POST" action="{{ route('admin.logout') }}" class="flex-1">
                @csrf
                <button type="submit" class="flex min-h-[44px] w-full items-center justify-center gap-1.5 rounded-[9px] border border-white/40 px-2 py-2 text-xs font-semibold text-white hover:bg-[#14705f]">
                    <x-icon name="logout" class="h-3.5 w-3.5" />
                    Déconnexion
                </button>
            </form>
        </div>
    </div>
</div>
