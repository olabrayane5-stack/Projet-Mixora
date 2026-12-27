@props(['product', 'href' => null, 'quickAdd' => true])

@php
    $image = $product->images->first();
    $discount = $product->discountPercent();

    // Alerte stock faible (seuil des réglages, mis en cache : aucun coût supplémentaire).
    $lowStockThreshold = (int) \App\Models\Setting::get('low_stock_threshold', 5);
    $lowStock = $product->stock > 0 && $product->stock <= $lowStockThreshold;

    // Fond pastel doux derrière la photo, selon le rayon (repli crème MIXORA).
    $pastelByCategory = [
        'beaute' => 'bg-[#f9e8e4]',
        'maison' => 'bg-[#e8f0e9]',
        'cuisine' => 'bg-[#f6ecd9]',
        'electro' => 'bg-[#e6edf5]',
        'kids' => 'bg-[#fdeeda]',
        'mode' => 'bg-[#f3e6ee]',
    ];
    $pastelClass = $pastelByCategory[$product->category?->slug] ?? 'bg-[#efe9da]';
@endphp

<article {{ $attributes->merge(['class' => 'group relative flex flex-col overflow-hidden rounded-[22px] border border-line bg-white shadow-[0_2px_10px_rgba(30,42,38,0.05)] transition duration-300 motion-safe:hover:-translate-y-1 hover:border-emerald-brand/40 hover:shadow-soft motion-reduce:transition-none']) }}>
    <div class="relative aspect-[4/3] overflow-hidden {{ $pastelClass }}">
        @if ($image)
            @php $srcset = $image->srcset(); @endphp
            <img
                src="{{ $image->thumbUrl() }}"
                @if ($srcset)
                    srcset="{{ $srcset }}"
                    sizes="(min-width: 1024px) 280px, (min-width: 640px) 45vw, 50vw"
                @endif
                alt="{{ $product->name }}"
                width="800"
                height="600"
                loading="lazy"
                decoding="async"
                class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03] motion-reduce:transition-none"
            >
        @else
            <div class="flex h-full w-full flex-col items-center justify-center gap-1.5 text-[#a79f8b]" aria-hidden="true">
                <x-icon name="box" class="h-7 w-7" />
                <span class="text-xs font-semibold tracking-[1.5px] uppercase">Photo à venir</span>
            </div>
        @endif

        {{-- Badges regroupés en haut à gauche : « Nouveau », remise et stock faible ne se chevauchent jamais. --}}
        <div class="absolute top-2.5 right-2.5 left-2.5 flex flex-wrap gap-1.5">
            @if ($product->is_new)
                <span class="rounded-full bg-gold px-2.5 py-1 text-xs font-bold tracking-wide whitespace-nowrap text-[#2b2408] uppercase shadow-sm">Nouveau</span>
            @endif
            @if ($discount)
                <span class="rounded-full bg-[#a4462f] px-2.5 py-1 text-xs font-bold tracking-wide whitespace-nowrap text-white shadow-sm">-{{ $discount }} %</span>
            @endif
            @if ($lowStock)
                <span class="rounded-full bg-gold px-2.5 py-1 text-xs font-bold tracking-wide whitespace-nowrap text-[#2b2408] uppercase shadow-sm">
                    Plus que {{ $product->stock }}
                </span>
            @endif
        </div>

        {{-- Ajout rapide : bouton « + » rond, posé sur l'image (accessible dès le mobile). --}}
        @if ($quickAdd)
            <form method="POST" action="{{ route('cart.add') }}" class="absolute right-2.5 bottom-2.5 z-10">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="quantity" value="1">
                <button
                    type="submit"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-full bg-emerald-brand text-lg leading-none font-bold text-white shadow-soft transition hover:bg-emerald-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-brand/60 focus-visible:ring-offset-2 active:scale-95 motion-reduce:active:scale-100"
                    aria-label="Ajouter {{ $product->name }} au panier"
                >
                    +
                </button>
            </form>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-3.5 sm:p-4">
        <p class="text-xs font-bold tracking-[1.2px] text-[#7a6114] uppercase">{{ $product->category->name }}</p>

        <h3 class="mt-1 text-sm leading-snug font-semibold text-ink sm:text-[15px]">
            @if ($href)
                <a href="{{ $href }}" class="after:absolute after:inset-0 focus:outline-none">{{ $product->name }}</a>
            @else
                {{ $product->name }}
            @endif
        </h3>

        <div class="mt-1.5 flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
            <span class="text-base font-bold text-emerald-brand sm:text-lg">{{ \App\Support\Format::fcfa($product->price) }}</span>
            @if ($product->hasPromotion())
                <span class="text-xs text-muted line-through">{{ \App\Support\Format::fcfa($product->old_price) }}</span>
            @endif
        </div>

    </div>
</article>
