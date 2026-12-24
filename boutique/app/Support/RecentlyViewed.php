<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;

/**
 * Produits consultés récemment (session, 8 maximum) : sert les sections
 * « Vus récemment » de l'accueil et des fiches produit.
 */
final class RecentlyViewed
{
    public const SESSION_KEY = 'recently_viewed';

    public const MAX = 8;

    public static function push(Product $product): void
    {
        $ids = array_values(array_unique(array_merge([$product->id], self::ids())));

        Session::put(self::SESSION_KEY, array_slice($ids, 0, self::MAX));
    }

    /**
     * @return list<int>
     */
    public static function ids(): array
    {
        $ids = Session::get(self::SESSION_KEY, []);

        if (! is_array($ids)) {
            return [];
        }

        return array_values(array_filter(array_map('intval', $ids), fn (int $id) => $id > 0));
    }

    /**
     * Produits encore visibles (rayon visible), dans l'ordre de consultation.
     *
     * @return Collection<int, Product>
     */
    public static function products(?int $excludeId = null, int $limit = 4): Collection
    {
        $ids = array_slice(array_values(array_filter(self::ids(), fn (int $id) => $id !== $excludeId)), 0, $limit);

        if ($ids === []) {
            return collect();
        }

        $products = Product::query()
            ->available()
            ->whereHas('category', fn ($query) => $query->visible())
            ->whereIn('id', $ids)
            ->with(['category', 'images'])
            ->get()
            ->keyBy('id');

        return collect($ids)
            ->map(fn (int $id) => $products->get($id))
            ->filter()
            ->values();
    }
}
