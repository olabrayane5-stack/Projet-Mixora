@props(['products'])

@if ($products->isNotEmpty())
    <section {{ $attributes->merge(['class' => '']) }} aria-label="Produits vus récemment">
        <div class="flex items-baseline justify-between gap-3">
            <h2 class="font-serif text-xl text-ink sm:text-2xl">Vus récemment</h2>
            <a href="{{ route('shop.index') }}" class="link-emerald text-xs">Continuer mes achats</a>
        </div>

        <div class="mt-3 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            @foreach ($products as $product)
                <x-product-card :product="$product" :href="route('product.show', $product)" :quick-add="false" />
            @endforeach
        </div>
    </section>
@endif
