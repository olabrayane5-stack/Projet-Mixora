@php
    $cartCount = (int) ($cartCount ?? 0);
    $cartSubtotal = (int) ($cartSubtotal ?? 0);
    // Barre flottante panier : masquée sur le panier et le tunnel de commande (déjà visibles dans la page).
    $showCartBar = $cartCount > 0 && $cartSubtotal > 0
        && ! request()->routeIs('cart.*', 'checkout.*');
    $navLink = fn (bool $active) => $active
        ? 'font-semibold text-emerald-brand border-b-2 border-gold pb-1'
        : 'text-ink hover:text-emerald-brand border-b-2 border-transparent pb-1';

    // Données structurées schema.org du magasin (SEO).
    $storeSchema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Store',
        'name' => $store['name'],
        'description' => $store['tagline'],
        'url' => url('/'),
        'telephone' => $store['phone'] !== '' ? $store['phone'] : null,
        'email' => $store['email'] !== '' ? $store['email'] : null,
        'address' => $store['address'],
        'currenciesAccepted' => 'XOF',
        'sameAs' => array_values(array_filter([
            $store['social_instagram'],
            $store['social_facebook'],
            $store['social_tiktok'],
        ])) ?: null,
    ], fn ($value) => $value !== null);

    $activePaymentMethods = array_values(array_filter(
        \App\Enums\PaymentMethod::cases(),
        fn (\App\Enums\PaymentMethod $method) => in_array($method->value, $store['payment_methods'], true)
    ));
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $store['name'].' — '.$store['tagline'])</title>
    <meta name="description" content="@yield('meta_description', $store['name'].' à Porto-Novo : beauté, maison, cuisine, électro, kids et mode. Livraison au Bénin ou retrait en magasin.')">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:site_name" content="{{ $store['name'] }}">
    <meta property="og:locale" content="fr_FR">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('og_title', $store['name'].' — '.$store['tagline'])">
    <meta property="og:description" content="@yield('meta_description', $store['name'].' à Porto-Novo : beauté, maison, cuisine, électro, kids et mode. Livraison au Bénin ou retrait en magasin.')">
    <meta property="og:url" content="{{ url()->current() }}">
    @hasSection('og_image')
        <meta property="og:image" content="@yield('og_image')">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#0f6b5c">
    <script>document.documentElement.classList.add('js');</script>
    <noscript><style>[data-reveal]{opacity:1 !important;transform:none !important;}</style></noscript>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%230f6b5c'/%3E%3Ctext x='32' y='44' font-family='Georgia,serif' font-size='34' font-weight='700' fill='%23f3e8c6' text-anchor='middle'%3EM%3C/text%3E%3C/svg%3E">
    <script type="application/ld+json">{!! json_encode($storeSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @stack('structured_data')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-cream text-ink antialiased" x-data="{ drawer: false }" x-on:keydown.escape.window="drawer = false">
    <a href="#contenu" class="sr-only z-50 rounded-[10px] bg-emerald-brand px-4 py-2 text-sm font-semibold text-white focus:not-sr-only focus:fixed focus:top-3 focus:left-3">
        Aller au contenu
    </a>

    {{-- Boutique fermée : on peut naviguer, pas commander --}}
    @if (! $store['is_open'])
        <div class="border-b border-gold-soft bg-gold-soft/70 text-[#7a6114]">
            <div class="mx-auto max-w-6xl px-4 py-1.5 text-center text-[11px] sm:text-xs">
                Boutique fermée pour le moment : les commandes reprennent à l'ouverture ({{ $store['hours'] }}).
                Vous pouvez continuer à parcourir le catalogue ou nous écrire sur WhatsApp.
            </div>
        </div>
    @endif

    {{-- En-tête --}}
    <header class="sticky top-0 z-30 border-b border-line bg-white/95 backdrop-blur">
        <div class="mx-auto flex h-14 max-w-6xl items-center gap-3 px-4">
            <button
                type="button"
                class="inline-flex h-10 w-10 flex-none items-center justify-center rounded-[9px] border border-line bg-white text-ink hover:bg-cream md:hidden"
                x-on:click="drawer = true"
                aria-label="Ouvrir le menu"
                aria-controls="menu-mobile"
            >
                <x-icon name="menu" class="h-5 w-5" />
            </button>

            <a href="{{ route('home') }}" class="flex-1 text-center font-serif text-lg font-bold tracking-[4px] text-emerald-brand md:flex-none" aria-label="{{ $store['name'] }} — Accueil">
                {{ $store['name'] }}
            </a>

            <nav class="hidden flex-1 items-center justify-center gap-6 text-[14px] md:flex" aria-label="Navigation principale">
                <a href="{{ route('home') }}" class="{{ $navLink(request()->routeIs('home')) }}">Accueil</a>
                <a href="{{ route('shop.index') }}" class="{{ $navLink(request()->routeIs('shop.*')) }}">Boutique</a>
                <a href="{{ route('shop.categories') }}" class="{{ $navLink(request()->routeIs('shop.categories')) }}">Nos rayons</a>
                <a href="{{ route('orders.track') }}" class="{{ $navLink(request()->routeIs('orders.track')) }}">Suivre ma commande</a>
                <a href="{{ route('contact') }}" class="{{ $navLink(request()->routeIs('contact')) }}">Contact</a>
            </nav>

            <div class="flex flex-none items-center gap-2">
                <a
                    href="{{ route('shop.index') }}#recherche"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-[9px] border border-line bg-white text-ink hover:bg-cream md:hidden"
                    aria-label="Rechercher un produit"
                    title="Rechercher"
                >
                    <x-icon name="search" class="h-4 w-4" />
                </a>
                <a
                    href="{{ route('shop.index') }}#recherche"
                    class="hidden h-10 w-10 items-center justify-center rounded-[9px] border border-line bg-white text-ink hover:bg-cream md:inline-flex"
                    aria-label="Rechercher un produit"
                    title="Rechercher"
                >
                    <x-icon name="search" class="h-4 w-4" />
                </a>
                <a
                    href="{{ route('account.index') }}"
                    class="hidden h-10 w-10 items-center justify-center rounded-[9px] border border-line bg-white text-ink hover:bg-cream md:inline-flex"
                    aria-label="Mon compte"
                    title="Mon compte"
                >
                    <x-icon name="user" class="h-4 w-4" />
                </a>
                <a
                    href="{{ route('cart.index') }}"
                    class="relative inline-flex h-10 items-center gap-2 rounded-[9px] border border-line bg-white px-3 text-xs font-semibold text-ink hover:bg-cream"
                    aria-label="Voir mon panier{{ $cartCount > 0 ? ' ('.$cartCount.' article'.($cartCount > 1 ? 's' : '').')' : '' }}"
                >
                    <x-icon name="cart" class="h-4 w-4" />
                    <span class="hidden sm:inline">Panier</span>
                    @if ($cartCount > 0)
                        <span class="absolute -top-1.5 -right-1.5 min-w-[18px] rounded-full bg-gold px-1.5 text-center text-[10px] leading-[18px] font-bold text-white">{{ $cartCount }}</span>
                    @endif
                </a>
            </div>
        </div>
    </header>

    {{-- Menu latéral (mobile) --}}
    <div id="menu-mobile" x-cloak x-show="drawer" class="fixed inset-0 z-50 md:hidden" role="dialog" aria-modal="true" aria-label="Menu">
        <div
            x-show="drawer"
            x-transition.opacity.duration.200ms
            class="absolute inset-0 bg-ink/50"
            x-on:click="drawer = false"
        ></div>

        <aside
            x-show="drawer"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="-translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="-translate-x-full"
            class="absolute inset-y-0 left-0 flex w-[84%] max-w-xs flex-col overflow-y-auto bg-white shadow-soft"
        >
            <div class="relative overflow-hidden bg-emerald-brand px-5 pt-5 pb-6 text-white">
                <span class="pointer-events-none absolute -top-8 -right-8 h-28 w-28 rounded-full bg-gold/30" aria-hidden="true"></span>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-serif text-xl font-bold tracking-[4px]">{{ $store['name'] }}</p>
                        <p class="mt-1 text-xs text-white/80">{{ $store['tagline'] }}</p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 flex-none items-center justify-center rounded-[9px] border border-white/30 text-white hover:bg-white/10"
                        x-on:click="drawer = false"
                        aria-label="Fermer le menu"
                    >
                        <x-icon name="close" class="h-4 w-4" />
                    </button>
                </div>
            </div>

            <nav class="flex flex-col" aria-label="Menu mobile">
                @php
                    $pageParam = request()->route('page');
                    $currentPageSlug = is_object($pageParam) ? ($pageParam->slug ?? null) : $pageParam;

                    $drawerLinks = [
                        ['label' => 'Accueil', 'url' => route('home'), 'active' => request()->routeIs('home')],
                        ['label' => 'Boutique', 'url' => route('shop.index'), 'active' => request()->routeIs('shop.*')],
                        ['label' => 'Nos rayons', 'url' => route('shop.categories'), 'active' => request()->routeIs('shop.categories')],
                        ['label' => 'Suivre ma commande', 'url' => route('orders.track'), 'active' => request()->routeIs('orders.track')],
                        ['label' => 'Mon compte', 'url' => route('account.index'), 'active' => request()->routeIs('account.*')],
                        ['label' => 'Contact', 'url' => route('contact'), 'active' => request()->routeIs('contact')],
                        ['label' => 'À propos', 'url' => route('pages.show', 'a-propos'), 'active' => request()->routeIs('pages.show') && $currentPageSlug === 'a-propos'],
                        ['label' => 'FAQ', 'url' => route('pages.show', 'faq'), 'active' => request()->routeIs('pages.show') && $currentPageSlug === 'faq'],
                    ];
                @endphp

                @foreach ($drawerLinks as $link)
                    <a
                        href="{{ $link['url'] }}"
                        @if (! empty($link['external'])) target="_blank" rel="noopener" @endif
                        class="flex items-center justify-between border-b border-line px-5 py-3.5 text-sm {{ ! empty($link['active']) ? 'font-semibold text-emerald-brand' : 'text-ink' }} hover:bg-cream"
                    >
                        <span>{{ $link['label'] }}</span>
                        @if (! empty($link['external']))
                            <x-icon name="whatsapp" class="h-4 w-4 text-emerald-brand" />
                        @else
                            <x-icon name="chevron-right" class="h-4 w-4 text-muted" />
                        @endif
                    </a>
                @endforeach
            </nav>

            <div class="px-5 py-4">
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-[10px] bg-emerald-brand px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-deep">
                    <x-icon name="whatsapp" class="h-4 w-4" />
                    Commander sur WhatsApp
                </a>
            </div>

            <div class="mt-auto border-t border-line px-5 py-4 text-center text-[11px] leading-relaxed text-muted">
                <p>{{ $store['address'] }} — Ouvert {{ $store['hours'] }}</p>
                <p class="mt-1.5 flex flex-wrap justify-center gap-x-2 gap-y-1">
                    <a href="{{ route('pages.show', 'mentions-legales') }}" class="hover:text-emerald-brand">Mentions légales</a>
                    <span aria-hidden="true">·</span>
                    <a href="{{ route('pages.show', 'cgv') }}" class="hover:text-emerald-brand">CGV</a>
                    <span aria-hidden="true">·</span>
                    <a href="{{ route('pages.show', 'politique-confidentialite') }}" class="hover:text-emerald-brand">Confidentialité</a>
                </p>
            </div>
        </aside>
    </div>

    {{-- Contenu --}}
    <main id="contenu" class="flex-1 {{ $showCartBar ? 'pb-40 md:pb-24' : 'pb-20 md:pb-0' }}">
        {{-- Messages flash (panier, formulaires…) --}}
        @if (session('success') || session('error') || session('warning') || session('info'))
            <div class="mx-auto max-w-6xl space-y-2 px-4 pt-4">
                @foreach (['success', 'error', 'warning', 'info'] as $flashType)
                    @if (session($flashType))
                        <x-ui.alert
                            :type="$flashType"
                            x-data="{ show: true }"
                            x-show="show"
                            x-init="setTimeout(() => show = false, 8000)"
                            x-transition.opacity.duration.300ms
                        >
                            <div class="flex items-start justify-between gap-3">
                                <p>{{ session($flashType) }}</p>
                                <button
                                    type="button"
                                    class="flex-none opacity-70 transition-opacity hover:opacity-100"
                                    x-on:click="show = false"
                                    aria-label="Fermer le message"
                                >
                                    <x-icon name="close" class="h-4 w-4" />
                                </button>
                            </div>
                        </x-ui.alert>
                    @endif
                @endforeach
            </div>
        @endif

        @yield('content')
    </main>

    {{-- Barre flottante « Voir le panier » : au-dessus de la navigation mobile (ou du bas de page sur bureau), sans recouvrir le contenu (espace réservé sur main). --}}
    @if ($showCartBar)
        <div class="fixed inset-x-0 bottom-[76px] z-30 px-4 md:bottom-5 md:px-6" data-cart-bar>
            <div class="mx-auto w-full max-w-6xl">
                <a
                    href="{{ route('cart.index') }}"
                    class="flex min-h-[52px] w-full items-center justify-between gap-3 rounded-full bg-emerald-brand py-3 pr-5 pl-4 text-white shadow-soft transition hover:bg-emerald-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-brand/60 focus-visible:ring-offset-2 sm:mx-auto sm:w-auto sm:min-w-[340px]"
                    aria-label="Voir le panier, {{ $cartCount }} article{{ $cartCount > 1 ? 's' : '' }}, total {{ \App\Support\Format::fcfa($cartSubtotal) }}"
                >
                    <span class="inline-flex min-w-0 items-center gap-2.5">
                        <span class="relative flex-none">
                            <x-icon name="cart" class="h-5 w-5" />
                            <span class="absolute -top-2 -right-2.5 min-w-[18px] rounded-full bg-gold px-1 text-center text-[10px] leading-[18px] font-bold text-white">{{ $cartCount }}</span>
                        </span>
                        <span class="truncate text-sm font-semibold">Voir le panier</span>
                    </span>
                    <span class="flex-none text-sm font-bold">{{ \App\Support\Format::fcfa($cartSubtotal) }}</span>
                </a>
            </div>
        </div>
    @endif

    {{-- Bouton WhatsApp flottant --}}
    <a
        href="{{ $whatsappUrl }}"
        target="_blank"
        rel="noopener"
        class="fixed right-4 bottom-20 z-30 inline-flex h-12 w-12 items-center justify-center rounded-full bg-emerald-brand text-white shadow-soft ring-4 ring-white/70 transition-colors hover:bg-emerald-deep md:right-6 md:bottom-6"
        aria-label="Commander sur WhatsApp"
        title="Commander sur WhatsApp"
    >
        <x-icon name="whatsapp" class="h-6 w-6" />
    </a>

    {{-- Pied de page --}}
    <footer class="border-t border-line bg-white">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <p class="font-serif text-lg font-bold tracking-[4px] text-emerald-brand">{{ $store['name'] }}</p>
                <p class="mt-1 text-sm text-muted">{{ $store['tagline'] }}</p>
                <ul class="mt-4 space-y-2 text-sm text-muted">
                    <li class="flex items-start gap-2">
                        <x-icon name="pin" class="mt-0.5 h-4 w-4 flex-none text-emerald-brand" />
                        <span>{{ $store['address'] }}</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <x-icon name="clock" class="mt-0.5 h-4 w-4 flex-none text-emerald-brand" />
                        <span>Ouvert {{ $store['hours'] }}</span>
                    </li>
                    @if ($store['phone'])
                        <li class="flex items-start gap-2">
                            <x-icon name="phone" class="mt-0.5 h-4 w-4 flex-none text-emerald-brand" />
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $store['phone']) }}" class="hover:text-emerald-brand">{{ $store['phone'] }}</a>
                        </li>
                    @endif
                    @if ($store['email'])
                        <li class="flex items-start gap-2">
                            <x-icon name="mail" class="mt-0.5 h-4 w-4 flex-none text-emerald-brand" />
                            <a href="mailto:{{ $store['email'] }}" class="hover:text-emerald-brand">{{ $store['email'] }}</a>
                        </li>
                    @endif
                    @if ($activePaymentMethods !== [])
                        <li class="flex flex-wrap items-center gap-1.5 pt-1">
                            <x-icon name="lock" class="h-4 w-4 flex-none text-emerald-brand" />
                            @foreach ($activePaymentMethods as $method)
                                <span class="rounded-full bg-cream px-2 py-0.5 text-[10px] font-semibold text-muted">{{ $method->label() }}</span>
                            @endforeach
                        </li>
                    @endif
                </ul>
            </div>

            <div>
                <p class="text-xs font-bold tracking-[1.5px] text-ink uppercase">La boutique</p>
                <ul class="mt-3 space-y-2 text-sm text-muted">
                    <li><a href="{{ route('home') }}" class="hover:text-emerald-brand">Accueil</a></li>
                    <li><a href="{{ route('shop.index') }}" class="hover:text-emerald-brand">Boutique</a></li>
                    <li><a href="{{ route('shop.categories') }}" class="hover:text-emerald-brand">Nos rayons</a></li>
                    <li><a href="{{ route('home') }}#nouveautes" class="hover:text-emerald-brand">Nouveautés</a></li>
                </ul>
            </div>

            <div>
                <p class="text-xs font-bold tracking-[1.5px] text-ink uppercase">Aide</p>
                <ul class="mt-3 space-y-2 text-sm text-muted">
                    <li><a href="{{ route('orders.track') }}" class="hover:text-emerald-brand">Suivre ma commande</a></li>
                    <li><a href="{{ route('account.index') }}" class="hover:text-emerald-brand">Mon compte</a></li>
                    <li><a href="{{ route('pages.show', 'faq') }}" class="hover:text-emerald-brand">Questions fréquentes</a></li>
                    <li><a href="{{ route('contact') }}" class="hover:text-emerald-brand">Contact</a></li>
                    <li><a href="{{ route('pages.show', 'a-propos') }}" class="hover:text-emerald-brand">À propos</a></li>
                </ul>
            </div>

            <div>
                <p class="text-xs font-bold tracking-[1.5px] text-ink uppercase">Informations légales</p>
                <ul class="mt-3 space-y-2 text-sm text-muted">
                    <li><a href="{{ route('pages.show', 'mentions-legales') }}" class="hover:text-emerald-brand">Mentions légales</a></li>
                    <li><a href="{{ route('pages.show', 'cgv') }}" class="hover:text-emerald-brand">Conditions générales de vente</a></li>
                    <li><a href="{{ route('pages.show', 'politique-confidentialite') }}" class="hover:text-emerald-brand">Politique de confidentialité</a></li>
                    <li><a href="{{ route('pages.show', 'retours-remboursements') }}" class="hover:text-emerald-brand">Retours et remboursements</a></li>
                </ul>
            </div>
        </div>

        <div class="border-t border-line">
            <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-1 px-4 py-4 text-center text-[11px] text-muted sm:flex-row sm:text-left">
                <p>© {{ date('Y') }} {{ $store['name'] }} — {{ $store['address'] }}</p>
                <p>{{ $store['tagline'] }}</p>
            </div>
        </div>
    </footer>

    {{-- Navigation basse (mobile) --}}
    <nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-4 border-t border-line bg-white md:hidden" aria-label="Navigation rapide">
        @php
            $bottomLinks = [
                ['label' => 'Accueil', 'icon' => 'home', 'url' => route('home'), 'active' => request()->routeIs('home')],
                ['label' => 'Boutique', 'icon' => 'shop', 'url' => route('shop.index'), 'active' => request()->routeIs('shop.*')],
                ['label' => 'Panier', 'icon' => 'cart', 'url' => route('cart.index'), 'active' => request()->routeIs('cart.*')],
                ['label' => 'Compte', 'icon' => 'user', 'url' => route('account.index'), 'active' => request()->routeIs('account.*')],
            ];
        @endphp
        @foreach ($bottomLinks as $link)
            <a
                href="{{ $link['url'] }}"
                class="relative flex flex-col items-center gap-1 py-2 text-[10px] tracking-[0.3px] {{ $link['active'] ? 'font-bold text-emerald-brand' : 'text-muted' }}"
                @if ($link['active']) aria-current="page" @endif
            >
                <span class="relative">
                    <x-icon :name="$link['icon']" class="h-5 w-5" />
                    @if ($link['label'] === 'Panier' && $cartCount > 0)
                        <span class="absolute -top-1.5 -right-2.5 min-w-[16px] rounded-full bg-gold px-1 text-center text-[9px] leading-4 font-bold text-white">{{ $cartCount }}</span>
                    @endif
                </span>
                {{ $link['label'] }}
            </a>
        @endforeach
    </nav>

    {{-- Bandeau cookies --}}
    <div
        x-data="{ show: false }"
        x-init="$nextTick(() => { show = ! localStorage.getItem('mixora_cookies') })"
        x-cloak
        x-show="show"
        x-transition.opacity.duration.200ms
        class="fixed inset-x-3 {{ $showCartBar ? 'bottom-[148px] md:bottom-24' : 'bottom-36 md:bottom-6' }} z-40 mx-auto max-w-lg"
        role="region"
        aria-label="Cookies"
    >
        <div class="flex flex-col gap-3 rounded-card border border-line bg-white p-4 text-xs text-muted shadow-soft sm:flex-row sm:items-center">
            <p class="flex-1">
                Nous utilisons des cookies nécessaires au panier et à votre session.
                <a href="{{ route('pages.show', 'politique-confidentialite') }}" class="font-semibold text-emerald-brand underline">En savoir plus</a>
            </p>
            <div class="flex flex-none gap-2">
                <button type="button" class="min-h-[36px] rounded-[9px] border border-line bg-white px-3 text-xs font-semibold text-ink hover:bg-cream" x-on:click="localStorage.setItem('mixora_cookies', 'refuse'); show = false">
                    Refuser
                </button>
                <button type="button" class="min-h-[36px] rounded-[9px] bg-emerald-brand px-3 text-xs font-semibold text-white hover:bg-emerald-deep" x-on:click="localStorage.setItem('mixora_cookies', 'accepte'); show = false">
                    Accepter
                </button>
            </div>
        </div>
    </div>
</body>
</html>
