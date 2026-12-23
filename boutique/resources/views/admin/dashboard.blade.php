@extends('layouts.admin')

@section('title', 'Tableau de bord')

@section('heading', 'Tableau de bord')

@section('subheading')
    Aperçu de l'activité — {{ ucfirst(now()->locale('fr')->translatedFormat('l d F Y')) }}
@endsection

@section('actions')
    <x-ui.button href="{{ route('home') }}" target="_blank" rel="noopener" variant="ghost" size="sm">
        <x-icon name="shop" class="h-4 w-4" />
        Voir la boutique
    </x-ui.button>
@endsection

@section('content')
    @php
        $fcfa = fn (int|float $amount): string => \App\Support\Format::fcfa($amount);

        $kpis = [
            ['label' => 'Nouvelles commandes', 'value' => $newOrdersCount, 'hint' => 'À confirmer avec la cliente', 'tone' => $newOrdersCount > 0 ? 'gold' : 'emerald'],
            ['label' => 'Commandes du jour', 'value' => $ordersTodayCount, 'hint' => 'Hors commandes annulées', 'tone' => 'emerald'],
            ['label' => 'CA du jour', 'value' => $fcfa($revenueToday), 'hint' => 'Hors commandes annulées', 'tone' => 'emerald'],
            ['label' => 'CA du mois', 'value' => $fcfa($revenueMonth), 'hint' => 'Mois en cours', 'tone' => 'emerald'],
        ];

        $secondaryKpis = [
            ['label' => 'Panier moyen', 'value' => $fcfa($averageBasket), 'hint' => 'Sur le mois en cours'],
            ['label' => 'Produits en ligne', 'value' => $visibleProductsCount.' / '.$productsCount, 'hint' => 'Visibles sur la boutique'],
            ['label' => 'Stock faible', 'value' => $lowStockProducts->count() > 0 ? (string) $lowStockProducts->count() : '0', 'hint' => 'Seuil : '.$lowStockThreshold.' unités ou moins'],
            ['label' => 'Ruptures de stock', 'value' => (string) $outOfStockCount, 'hint' => 'Produits à réapprovisionner'],
        ];
    @endphp

    @if (! $store['is_open'])
        <x-ui.alert type="warning" class="mb-5">
            La boutique est actuellement indiquée comme <strong>fermée</strong> dans les réglages. Les clientes voient l'information « Boutique fermée ».
        </x-ui.alert>
    @endif

    {{-- Indicateurs principaux --}}
    <section aria-label="Indicateurs principaux" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        @foreach ($kpis as $kpi)
            <div class="rounded-card border border-line bg-white p-4">
                <p class="text-[10px] font-bold tracking-[1.2px] text-muted uppercase">{{ $kpi['label'] }}</p>
                <p class="mt-1.5 font-serif text-xl leading-tight sm:text-2xl {{ $kpi['tone'] === 'gold' ? 'text-[#9a7b16]' : 'text-emerald-brand' }}">
                    {{ $kpi['value'] }}
                </p>
                <p class="mt-1 text-[11px] text-muted">{{ $kpi['hint'] }}</p>
            </div>
        @endforeach
    </section>

    {{-- Indicateurs secondaires --}}
    <section aria-label="Indicateurs complémentaires" class="mt-3 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        @foreach ($secondaryKpis as $kpi)
            <div class="rounded-card border border-line bg-white/70 p-4">
                <p class="text-[10px] font-bold tracking-[1.2px] text-muted uppercase">{{ $kpi['label'] }}</p>
                <p class="mt-1 font-serif text-lg leading-tight text-ink">{{ $kpi['value'] }}</p>
                <p class="mt-0.5 text-[11px] text-muted">{{ $kpi['hint'] }}</p>
            </div>
        @endforeach
    </section>

    <div class="mt-5 grid gap-4 lg:grid-cols-2">
        {{-- Dernières commandes --}}
        <section class="rounded-card border border-line bg-white p-4 sm:p-5">
            <div class="flex items-baseline justify-between gap-3">
                <h2 class="font-serif text-lg text-ink">Dernières commandes</h2>
                <a href="{{ route('admin.orders.index') }}" class="link-emerald text-xs">Toutes les commandes</a>
            </div>

            @if ($recentOrders->isEmpty())
                <x-ui.empty-state
                    class="mt-3 border-0 bg-cream/60"
                    icon="orders"
                    title="Aucune commande pour le moment"
                    text="Les commandes passées sur la boutique apparaîtront ici avec leur statut et leur moyen de paiement."
                />
            @else
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-line text-[10px] tracking-[1px] text-muted uppercase">
                                <th class="py-2 pr-3 font-bold">Référence</th>
                                <th class="py-2 pr-3 font-bold">Cliente</th>
                                <th class="py-2 pr-3 font-bold">Total</th>
                                <th class="py-2 font-bold">Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentOrders as $order)
                                <tr class="border-b border-line/70 last:border-0">
                                    <td class="py-2.5 pr-3 font-semibold whitespace-nowrap">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="text-emerald-brand hover:underline">{{ $order->reference }}</a>
                                    </td>
                                    <td class="py-2.5 pr-3">{{ $order->customer_name }}</td>
                                    <td class="py-2.5 pr-3 whitespace-nowrap">{{ $fcfa($order->total) }}</td>
                                    <td class="py-2.5">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold whitespace-nowrap {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <div class="flex flex-col gap-4">
            {{-- Stock à surveiller --}}
            <section class="rounded-card border border-line bg-white p-4 sm:p-5">
                <div class="flex items-baseline justify-between gap-3">
                    <h2 class="font-serif text-lg text-ink">Stock à surveiller</h2>
                    <span class="text-[11px] text-muted">Seuil : {{ $lowStockThreshold }}</span>
                </div>

                @if ($lowStockProducts->isEmpty() && $outOfStockCount === 0)
                    <x-ui.empty-state
                        class="mt-3 border-0 bg-cream/60"
                        icon="box"
                        title="Tous les stocks sont confortables"
                        text="Aucun produit sous le seuil d'alerte pour le moment."
                    />
                @else
                    <ul class="mt-2 divide-y divide-line">
                        @foreach ($lowStockProducts as $product)
                            <li class="flex items-center justify-between gap-3 py-2.5">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-ink">{{ $product->name }}</p>
                                    <p class="text-[11px] text-muted">{{ $fcfa($product->price) }} · {{ $product->unit }}</p>
                                </div>
                                <x-ui.badge color="gold">{{ $product->stock }} en stock</x-ui.badge>
                            </li>
                        @endforeach
                        @if ($outOfStockCount > 0)
                            <li class="flex items-center justify-between gap-3 py-2.5">
                                <p class="text-sm font-semibold text-ink">Produits en rupture</p>
                                <x-ui.badge color="red">{{ $outOfStockCount }} épuisé{{ $outOfStockCount > 1 ? 's' : '' }}</x-ui.badge>
                            </li>
                        @endif
                    </ul>
                @endif
            </section>

            {{-- Produits les plus vendus --}}
            <section class="rounded-card border border-line bg-white p-4 sm:p-5">
                <h2 class="font-serif text-lg text-ink">Produits les plus vendus</h2>

                @if ($topProducts->isEmpty())
                    <x-ui.empty-state
                        class="mt-3 border-0 bg-cream/60"
                        icon="star"
                        title="Pas encore de ventes"
                        text="Le classement des produits les plus vendus s'affichera dès les premières commandes."
                    />
                @else
                    <ol class="mt-2 divide-y divide-line">
                        @foreach ($topProducts as $index => $row)
                            <li class="flex items-center justify-between gap-3 py-2.5">
                                <span class="flex min-w-0 items-center gap-2.5 text-sm">
                                    <span class="flex h-6 w-6 flex-none items-center justify-center rounded-full bg-gold-soft font-serif text-xs font-bold text-emerald-deep">{{ $index + 1 }}</span>
                                    <span class="truncate font-semibold text-ink">{{ $row->product_name }}</span>
                                </span>
                                <span class="flex-none text-xs text-muted">{{ $row->sold_qty }} vendu{{ $row->sold_qty > 1 ? 's' : '' }} · {{ $fcfa($row->revenue) }}</span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>
    </div>

    {{-- Raccourcis --}}
    <section class="mt-5 rounded-card border border-line bg-white p-4 sm:p-5">
        <h2 class="font-serif text-lg text-ink">Raccourcis</h2>
        <div class="mt-3 flex flex-wrap gap-2">
            @if (auth()->user()->hasPermission('manage-categories'))
                <x-ui.button href="{{ route('admin.categories.index') }}" variant="outline" size="sm">
                    <x-icon name="grid" class="h-4 w-4" />
                    Gérer les rayons
                </x-ui.button>
            @endif
            @if (auth()->user()->hasPermission('manage-settings'))
                <x-ui.button href="{{ route('admin.settings.edit') }}" variant="outline" size="sm">
                    <x-icon name="settings" class="h-4 w-4" />
                    Réglages du magasin
                </x-ui.button>
            @endif
            <x-ui.button href="{{ $whatsappUrl }}" target="_blank" rel="noopener" variant="ghost" size="sm">
                <x-icon name="whatsapp" class="h-4 w-4" />
                WhatsApp du magasin
            </x-ui.button>
        </div>
        <p class="mt-3 text-xs text-muted">
            Prochaines étapes du plan : gestion des produits (J8), des commandes et du stock (J9-J10), puis des clientes (J11).
        </p>
    </section>
@endsection
