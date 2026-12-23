@props(['product', 'href' => null, 'quickAdd' => true])

@php
    $image = $product->images->first();
    $imageUrl = $image?->url();
    $outOfStock = $product->isOutOfStock();
    $discount = $product->discountPercent();

    // Alerte stock faible (seuil des réglages, mis en cache : aucun coût supplémentaire).
    $lowStockThreshold = (int) \App\Models\Setting::get('low_stock_threshold', 5);
    $lowStock = ! $outOfStock && $product->stock <= $lowStockThreshold;
@endphp

<article {{ $attributes->merge(['class' => 'group relative flex flex-col overflow-hidden rounded-xl border border-line bg-white transition hover:border-emerald-brand/40 hover:shadow-soft']) }}>
    <div class="relative aspect-[4/3] overflow-hidden bg-gradient-to-br from-[#efe9da] to-cream">
        @if ($imageUrl)
            <img
                src="{{ $imageUrl }}"
                alt="{{ $product->name }}"
                loading="lazy"
                class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03] {{ $outOfStock ? 'opacity-60 grayscale-[35%]' : '' }}"
            >
        @else
            <div class="flex h-full w-full flex-col items-center justify-center gap-1.5 text-[#a79f8b]" aria-hidden="true">
                <x-icon name="box" class="h-7 w-7" />
                <span class="text-[10px] font-semibold tracking-[1.5px] uppercase">Photo à venir</span>
            </div>
        @endif

        <div class="absolute top-2 left-2 flex flex-wrap gap-1.5">
            @if ($product->is_new)
                <span class="rounded-full bg-gold px-2 py-0.5 text-[10px] font-bold tracking-wide text-white uppercase">Nouveau</span>
            @endif
            @if ($discount)
                <span class="rounded-full bg-[#a4462f] px-2 py-0.5 text-[10px] font-bold tracking-wide text-white">-{{ $discount }} %</span>
            @endif
        </div>

        @if ($outOfStock)
            <div class="absolute inset-0 flex items-end justify-start p-2">
                <span class="rounded-full bg-white/95 px-2.5 py-0.5 text-[10px] font-bold tracking-wide text-[#a4462f] uppercase shadow-sm">Épuisé</span>
            </div>
        @elseif ($lowStock)
            <span class="absolute top-2 right-2 rounded-full bg-gold px-2 py-0.5 text-[10px] font-bold tracking-wide text-white uppercase shadow-sm">
                Plus que {{ $product->stock }}
            </span>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-3">
        <p class="text-[10px] font-bold tracking-[1.2px] text-gold uppercase">{{ $product->category->name }}</p>

        <h3 class="mt-1 text-sm leading-snug font-semibold text-ink">
            @if ($href)
                <a href="{{ $href }}" class="after:absolute after:inset-0 focus:outline-none">{{ $product->name }}</a>
            @else
                {{ $product->name }}
            @endif
        </h3>

        <div class="mt-1.5 flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
            <span class="text-sm font-bold text-emerald-brand">{{ \App\Support\Format::fcfa($product->price) }}</span>
            @if ($product->hasPromotion())
                <span class="text-xs text-muted line-through">{{ \App\Support\Format::fcfa($product->old_price) }}</span>
            @endif
        </div>

        <p class="mt-0.5 text-[11px] text-muted">Unité : {{ $product->unit }}</p>

        @if ($quickAdd)
            <div class="relative z-10 mt-auto pt-2.5">
                @if ($outOfStock)
                    <span class="flex min-h-[36px] w-full items-center justify-center rounded-[9px] border border-line bg-cream px-3 py-1.5 text-xs font-semibold text-muted">
                        Épuisé
                    </span>
                @else
                    <form method="POST" action="{{ route('cart.add') }}">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <input type="hidden" name="quantity" value="1">
                        <button
                            type="submit"
                            class="inline-flex min-h-[36px] w-full items-center justify-center gap-1.5 rounded-[9px] bg-emerald-brand px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-emerald-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-brand/50"
                            aria-label="Ajouter {{ $product->name }} au panier"
                        >
                            <x-icon name="cart" class="h-3.5 w-3.5" />
                            Ajouter
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>
</article>
