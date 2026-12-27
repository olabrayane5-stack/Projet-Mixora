@extends('layouts.admin')

@section('title', 'Tableau de bord')

@section('content')
    @php
        $fcfa = fn (int|float $amount): string => \App\Support\Format::fcfa($amount);

        $kpis = [
            [
                'label' => 'CA du mois',
                'value' => $fcfa($revenueMonth),
                'hint' => 'Aujourd’hui : '.$fcfa($revenueToday),
                'icon' => 'cart',
                'chip' => 'bg-[#e2f3ec] text-[#0F6B5C]',
            ],
            [
                'label' => 'Nouvelles commandes',
                'value' => (string) $newOrdersCount,
                'hint' => 'Commandes du jour : '.$ordersTodayCount,
                'icon' => 'orders',
                'chip' => 'text-white',
                'chipStyle' => 'background-color: #C99A2E',
            ],
            [
                'label' => 'Ruptures de stock',
                'value' => (string) $outOfStockCount,
                'hint' => 'Stock faible : '.$lowStockProducts->count().' produit'.($lowStockProducts->count() > 1 ? 's' : ''),
                'icon' => 'box',
                'chip' => 'bg-[#f6e7e4] text-[#a4462f]',
            ],
            [
                'label' => 'Produits en ligne',
                'value' => $visibleProductsCount.' / '.$productsCount,
                'hint' => 'Panier moyen : '.$fcfa($averageBasket),
                'icon' => 'shop',
                'chip' => 'bg-[#e2f3ec] text-[#0F6B5C]',
            ],
        ];

        $maxSalesDay = (int) ($salesLast7Days->max('total') ?? 0);
    @endphp

    {{-- Bannière d’accueil : image de la boutique sous un voile vert (remplacer
         public/images/admin-dashboard.webp par la vraie photo, libres de droits). --}}
    <section class="relative overflow-hidden rounded-[20px] bg-emerald-deep text-white shadow-soft" aria-labelledby="dashboard-banner-title">
        <img
            src="{{ asset('images/admin-dashboard.webp') }}"
            alt=""
            aria-hidden="true"
            class="absolute inset-0 h-full w-full object-cover"
            loading="eager"
            decoding="async"
        >
        <div class="absolute inset-0" style="background-color: rgba(10, 79, 68, 0.72); background-image: linear-gradient(90deg, rgba(10, 79, 68, 0.95), rgba(15, 107, 92, 0.85) 55%, rgba(15, 107, 92, 0.62));" aria-hidden="true"></div>

        <div class="relative flex flex-wrap items-end justify-between gap-4 p-5 sm:p-8">
            <div>
                <p class="text-xs font-bold tracking-[2px] text-[#f3e8c6] uppercase">{{ $store['name'] }} Administration</p>
                <h1 id="dashboard-banner-title" class="mt-1 font-serif text-3xl text-white">Tableau de bord</h1>
                <p class="mt-1.5 text-sm text-white/85">
                    {{ ucfirst(now()->locale('fr')->translatedFormat('l d F Y')) }} · Aperçu de l’activité de la boutique
                </p>
            </div>
            <x-ui.button href="{{ route('home') }}" target="_blank" rel="noopener" variant="gold" size="sm" class="flex-none">
                <x-icon name="shop" class="h-4 w-4" />
                Voir la boutique
            </x-ui.button>
        </div>
    </section>

    @if (! $store['is_open'])
        <x-ui.alert type="warning" class="mt-5">
            La boutique est actuellement indiquée comme <strong>fermée</strong> dans les réglages. Les clientes voient l'information « Boutique fermée ».
        </x-ui.alert>
    @endif

    {{-- Cartes statistiques --}}
    <section aria-label="Indicateurs principaux" class="mt-5 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        @foreach ($kpis as $kpi)
            <div class="rounded-card border border-line bg-white p-4 shadow-[0_2px_10px_rgba(30,42,38,0.05)] transition duration-300 hover:-translate-y-0.5 hover:shadow-soft sm:p-5">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-xs font-bold tracking-[1.2px] text-muted uppercase">{{ $kpi['label'] }}</p>
                    <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full {{ $kpi['chip'] }}" style="{{ $kpi['chipStyle'] ?? '' }}" aria-hidden="true">
                        <x-icon :name="$kpi['icon']" class="h-5 w-5" />
                    </span>
                </div>
                <p class="mt-2 font-serif text-lg leading-tight text-ink sm:text-2xl">{{ $kpi['value'] }}</p>
                <p class="mt-1 text-xs text-muted">{{ $kpi['hint'] }}</p>
            </div>
        @endforeach
    </section>

    {{-- Ventes des 7 derniers jours --}}
    <section class="mt-4 rounded-card border border-line bg-white p-4 shadow-[0_2px_10px_rgba(30,42,38,0.05)] sm:p-5" aria-labelledby="dashboard-sales-title">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <div>
                <h2 id="dashboard-sales-title" class="font-serif text-lg text-ink">Ventes des 7 derniers jours</h2>
                <p class="mt-0.5 text-xs text-muted">Chiffre d’affaires par jour, hors commandes annulées.</p>
            </div>
            <p class="text-sm text-muted">Total 7 jours : <span class="font-bold text-emerald-brand">{{ $fcfa($salesLast7DaysTotal) }}</span></p>
        </div>

        <div class="mt-4 flex gap-2 sm:gap-3" role="img" aria-label="Graphique des ventes des 7 derniers jours : total {{ $fcfa($salesLast7DaysTotal) }}">
            @foreach ($salesLast7Days as $day)
                @php
                    $barHeight = $maxSalesDay > 0 ? max(4, (int) round($day['total'] / $maxSalesDay * 100)) : 4;
                    $showValue = $day['isToday'] || ($maxSalesDay > 0 && $day['total'] === $maxSalesDay);
                    $barColor = $day['total'] === 0 ? '#e4e0d6' : ($day['isToday'] ? '#C99A2E' : '#0F6B5C');
                @endphp
                <div class="flex min-w-0 flex-1 flex-col items-center gap-2">
                    @if ($showValue)
                        <span class="h-5 text-xs font-semibold whitespace-nowrap text-ink">{{ $fcfa($day['total']) }}</span>
                    @else
                        <span class="h-5" aria-hidden="true"></span>
                    @endif
                    <div class="flex h-28 w-full items-end justify-center">
                        <div
                            class="w-full max-w-[44px] rounded-t-[8px]"
                            style="height: {{ $barHeight }}%; background-color: {{ $barColor }}"
                            title="{{ $day['label'] }} : {{ $fcfa($day['total']) }}"
                        ></div>
                    </div>
                    <span class="text-xs whitespace-nowrap {{ $day['isToday'] ? 'font-bold text-ink' : 'text-muted' }}">{{ $day['label'] }}</span>
                </div>
            @endforeach
        </div>

        <ul class="sr-only">
            @foreach ($salesLast7Days as $day)
                <li>{{ $day['label'] }} : {{ $fcfa($day['total']) }}</li>
            @endforeach
        </ul>

        @if ($maxSalesDay === 0)
            <p class="mt-3 text-center text-xs text-muted">Aucune vente sur les 7 derniers jours pour le moment.</p>
        @endif
    </section>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        {{-- Dernières commandes --}}
        <section class="min-w-0 self-start rounded-card border border-line bg-white p-4 shadow-[0_2px_10px_rgba(30,42,38,0.05)] sm:p-5">
            <div class="flex items-baseline justify-between gap-3">
                <h2 class="font-serif text-lg text-ink">Dernières commandes</h2>
                <a href="{{ route('admin.orders.index') }}" class="link-emerald inline-flex min-h-[44px] items-center text-xs">Toutes les commandes</a>
            </div>

            @if ($recentOrders->isEmpty())
                <x-ui.empty-state
                    class="mt-3 border-0 bg-cream/60"
                    icon="orders"
                    title="Aucune commande pour le moment"
                    text="Les commandes passées sur la boutique apparaîtront ici avec leur statut et leur moyen de paiement."
                />
            @else
                <div class="mt-2 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-line text-xs tracking-[1px] text-muted uppercase">
                                <th class="py-2.5 pr-3 font-bold">Référence</th>
                                <th class="py-2.5 pr-3 font-bold">Cliente</th>
                                <th class="py-2.5 pr-3 font-bold">Total</th>
                                <th class="py-2.5 font-bold">Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentOrders as $order)
                                <tr class="border-b border-line/70 last:border-0">
                                    <td class="py-3.5 pr-3 font-semibold whitespace-nowrap">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex min-h-[44px] items-center text-emerald-brand hover:underline">{{ $order->reference }}</a>
                                    </td>
                                    <td class="py-3.5 pr-3">{{ $order->customer_name }}</td>
                                    <td class="py-3.5 pr-3 whitespace-nowrap">{{ $fcfa($order->total) }}</td>
                                    <td class="py-3.5">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold whitespace-nowrap {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <div class="flex min-w-0 flex-col gap-4">
            {{-- Stock à surveiller --}}
            <section class="min-w-0 rounded-card border border-line bg-white p-4 shadow-[0_2px_10px_rgba(30,42,38,0.05)] sm:p-5">
                <div class="flex items-baseline justify-between gap-3">
                    <h2 class="font-serif text-lg text-ink">Stock à surveiller</h2>
                    <span class="text-xs text-muted">Seuil : {{ $lowStockThreshold }}</span>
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
                            @php $image = $product->images->first(); @endphp
                            <li class="flex items-center justify-between gap-3 py-2.5">
                                <span class="flex min-w-0 items-center gap-3">
                                    @if ($image)
                                        <img src="{{ $image->thumbUrl() }}" alt="" loading="lazy" decoding="async" class="h-11 w-11 flex-none rounded-[9px] border border-line object-cover">
                                    @else
                                        <span class="flex h-11 w-11 flex-none items-center justify-center rounded-[9px] bg-gold-soft text-emerald-brand" aria-hidden="true">
                                            <x-icon name="box" class="h-5 w-5" />
                                        </span>
                                    @endif
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-semibold text-ink">{{ $product->name }}</span>
                                        <span class="block text-xs text-muted">{{ $fcfa($product->price) }} · {{ $product->unit }}</span>
                                    </span>
                                </span>
                                <x-ui.badge color="gold">{{ $product->stock }} en stock</x-ui.badge>
                            </li>
                        @endforeach
                        @if ($outOfStockCount > 0)
                            <li class="flex items-center justify-between gap-3 py-2.5">
                                <p class="text-sm font-semibold text-ink">Produits en rupture</p>
                                <x-ui.badge color="red">{{ $outOfStockCount }} en rupture</x-ui.badge>
                            </li>
                        @endif
                    </ul>
                @endif
            </section>

            {{-- Produits les plus vendus --}}
            <section class="min-w-0 rounded-card border border-line bg-white p-4 shadow-[0_2px_10px_rgba(30,42,38,0.05)] sm:p-5">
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
                            @php $image = $row->product?->images->first(); @endphp
                            <li class="flex items-center justify-between gap-3 py-2.5">
                                <span class="flex min-w-0 items-center gap-2.5 text-sm">
                                    <span class="flex h-6 w-6 flex-none items-center justify-center rounded-full bg-gold-soft font-serif text-xs font-bold text-emerald-deep">{{ $index + 1 }}</span>
                                    @if ($image)
                                        <img src="{{ $image->thumbUrl() }}" alt="" loading="lazy" decoding="async" class="h-11 w-11 flex-none rounded-[9px] border border-line object-cover">
                                    @else
                                        <span class="flex h-11 w-11 flex-none items-center justify-center rounded-[9px] bg-gold-soft text-emerald-brand" aria-hidden="true">
                                            <x-icon name="box" class="h-5 w-5" />
                                        </span>
                                    @endif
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
    <section class="mt-4 rounded-card border border-line bg-white p-4 shadow-[0_2px_10px_rgba(30,42,38,0.05)] sm:p-5">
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
    </section>
@endsection
