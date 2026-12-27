@extends('layouts.client')

@section('title', $page->title.' — '.$store['name'])

@section('content')
    <div class="mx-auto max-w-3xl px-4">
        <nav class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Fil d'Ariane">
            <a href="{{ route('home') }}" class="-mx-1 inline-flex min-h-[44px] items-center px-1 hover:text-emerald-brand">Accueil</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span class="text-ink">{{ $page->title }}</span>
        </nav>

        <h1 class="mt-1 font-serif text-2xl text-ink sm:text-3xl">{{ $page->title }}</h1>

        @if ($isLegal && ! app()->environment('production'))
            <p class="mt-3 flex items-start gap-2 rounded-[10px] border border-[#e6d39a] bg-gold-soft px-3 py-2 text-xs text-[#7a6114]">
                <x-icon name="clock" class="mt-0.5 h-4 w-4 flex-none" />
                <span>Document de travail : ce texte doit être relu et validé par la cliente avant la mise en ligne (les informations non renseignées sont masquées).</span>
            </p>
        @endif

        @if ($page->slug === 'faq' && $faqSections !== [])
            {{-- FAQ : questions repliables, regroupées par thème --}}
            <div class="mt-4 space-y-4">
                @foreach ($faqSections as $section)
                    @php
                        $lower = mb_strtolower($section['title'], 'UTF-8');
                        $theme = mb_strtoupper(mb_substr($lower, 0, 1, 'UTF-8'), 'UTF-8').mb_substr($lower, 1, null, 'UTF-8');
                    @endphp
                    <section class="rounded-card border border-line bg-white p-4 sm:p-5" aria-labelledby="faq-theme-{{ $loop->index }}">
                        <h2 id="faq-theme-{{ $loop->index }}" class="font-serif text-lg text-ink">{{ $theme }}</h2>
                        <div class="mt-1.5 divide-y divide-line">
                            @foreach ($section['items'] as $item)
                                <details class="group">
                                    <summary class="flex min-h-[44px] cursor-pointer list-none items-center justify-between gap-3 py-3 text-sm font-semibold text-ink">
                                        <span>{{ $item['question'] }}</span>
                                        <x-icon name="chevron-right" class="h-4 w-4 flex-none text-muted transition-transform group-open:rotate-90" />
                                    </summary>
                                    <p class="pb-3 text-sm leading-relaxed text-muted">{{ $item['answer'] }}</p>
                                </details>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @elseif ($page->slug === 'a-propos')
            {{-- À propos : texte réel + les six univers + livraison/retrait + bouton boutique --}}
            @if ($content !== '')
                <article class="mt-4 rounded-card border border-line bg-white p-5 text-sm leading-relaxed text-ink sm:p-7">
                    <div class="space-y-4 whitespace-pre-line">{{ $content }}</div>
                </article>
            @endif

            @if ($categories->isNotEmpty())
                <section class="mt-6" aria-labelledby="about-univers">
                    <div class="flex items-baseline justify-between gap-3">
                        <h2 id="about-univers" class="font-serif text-xl text-ink sm:text-2xl">Nos six univers</h2>
                        <a href="{{ route('shop.categories') }}" class="link-emerald inline-flex min-h-[44px] items-center text-xs">Tous les rayons</a>
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach ($categories as $category)
                            <a
                                href="{{ route('shop.category', $category) }}"
                                class="group flex items-center gap-3 rounded-card border border-line bg-white p-3 transition hover:border-emerald-brand/50 hover:shadow-soft"
                            >
                                @if ($category->image)
                                    <img
                                        src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($category->image) }}"
                                        alt=""
                                        loading="lazy"
                                        class="h-11 w-11 flex-none rounded-full border border-line bg-cream object-contain"
                                    >
                                @else
                                    <span class="flex h-11 w-11 flex-none items-center justify-center rounded-full bg-gold-soft font-serif text-base font-bold text-emerald-brand" aria-hidden="true">
                                        {{ $category->monogram }}
                                    </span>
                                @endif
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-serif text-base text-ink group-hover:text-emerald-brand">{{ $category->name }}</span>
                                    <span class="block text-xs text-muted">
                                        {{ $category->products_count }} produit{{ $category->products_count > 1 ? 's' : '' }}
                                    </span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($zones->isNotEmpty())
                <section class="mt-6 rounded-card border border-line bg-white p-4 sm:p-5" aria-labelledby="about-livraison">
                    <h2 id="about-livraison" class="flex items-center gap-2 font-serif text-xl text-ink sm:text-2xl">
                        <x-icon name="truck" class="h-5 w-5 text-emerald-brand" />
                        Livraison et retrait
                    </h2>
                    <ul class="mt-2 space-y-1.5 text-sm text-muted">
                        @foreach ($zones as $zone)
                            <li class="flex items-baseline justify-between gap-3">
                                <span>Livraison {{ $zone->name }}</span>
                                <span class="flex-none font-semibold text-ink">{{ \App\Support\Format::fcfa($zone->fee) }}</span>
                            </li>
                        @endforeach
                        <li class="flex items-baseline justify-between gap-3">
                            <span>Retrait en magasin</span>
                            <span class="flex-none font-semibold text-emerald-brand">Gratuit</span>
                        </li>
                    </ul>
                    <p class="mt-2 rounded-[10px] bg-gold-soft px-3 py-2 text-xs font-semibold text-[#5c4d18]">
                        Livraison offerte dès {{ \App\Support\Format::fcfa($store['free_shipping_threshold']) }} d'achat · Ouvert {{ $store['hours'] }}
                    </p>
                </section>
            @endif

            <div class="mt-6 flex flex-col gap-2 sm:flex-row">
                <x-ui.button href="{{ route('shop.index') }}" class="w-full sm:w-auto">
                    <x-icon name="shop" class="h-4 w-4" />
                    Découvrir la boutique
                </x-ui.button>
                @if ($store['whatsapp'] !== '')
                    <x-ui.button href="{{ $whatsappUrl }}" target="_blank" rel="noopener" variant="whatsapp" class="w-full sm:w-auto">
                        <x-icon name="whatsapp" class="h-4 w-4" />
                        Écrire sur WhatsApp
                    </x-ui.button>
                @endif
            </div>
        @else
            @if ($content !== '')
                <article class="mt-4 rounded-card border border-line bg-white p-5 text-sm leading-relaxed text-ink sm:p-7">
                    <div class="space-y-4 whitespace-pre-line">{{ $content }}</div>
                </article>
            @endif
        @endif

        @if ($page->slug !== 'a-propos' && $store['whatsapp'] !== '')
            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-card border border-[#cfe6dd] bg-[#e2f3ec] p-4">
                <p class="text-sm text-emerald-deep">
                    Une question à propos de cette page ?
                </p>
                <x-ui.button href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="w-full sm:w-auto">
                    <x-icon name="whatsapp" class="h-4 w-4" />
                    Écrire sur WhatsApp
                </x-ui.button>
            </div>
        @endif

        @if ($isLegal)
            <nav class="mt-6 flex flex-wrap gap-2 text-xs" aria-label="Autres informations légales">
                @foreach (['mentions-legales' => 'Mentions légales', 'cgv' => 'CGV', 'politique-confidentialite' => 'Confidentialité', 'retours-remboursements' => 'Retours et remboursements'] as $slug => $label)
                    <a
                        href="{{ route('pages.show', $slug) }}"
                        class="inline-flex min-h-[44px] items-center rounded-full border px-3 py-1.5 font-semibold {{ $page->slug === $slug ? 'border-emerald-brand bg-emerald-brand text-white' : 'border-line bg-white text-muted hover:border-emerald-brand hover:text-emerald-brand' }}"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        @endif
    </div>
@endsection
