<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Facades\Session;

/**
 * Panier en session : [product_id => quantité].
 * Disponible pour les invitées comme pour les clientes connectées.
 */
final class Cart
{
    public const SESSION_KEY = 'cart';

    /**
     * Lignes brutes du panier (identifiant produit => quantité).
     *
     * @return array<int, int>
     */
    public static function raw(): array
    {
        $items = Session::get(self::SESSION_KEY, []);

        if (! is_array($items)) {
            return [];
        }

        $clean = [];

        foreach ($items as $productId => $quantity) {
            $productId = (int) $productId;
            $quantity = (int) $quantity;

            if ($productId > 0 && $quantity > 0) {
                $clean[$productId] = $quantity;
            }
        }

        return $clean;
    }

    /**
     * Nombre total d'articles (somme des quantités), affiché dans le header.
     */
    public static function count(): int
    {
        return array_sum(self::raw());
    }

    /**
     * Ajoute une quantité au panier sans dépasser le stock disponible.
     *
     * @return int Quantité réellement ajoutée (0 si le stock est déjà atteint).
     */
    public static function add(Product $product, int $quantity = 1): int
    {
        $quantity = max(1, $quantity);
        $stock = max(0, (int) $product->stock);

        if ($stock === 0) {
            return 0;
        }

        $items = self::raw();
        $current = $items[$product->id] ?? 0;
        $newQuantity = min($current + $quantity, $stock);

        if ($newQuantity <= $current) {
            return 0;
        }

        $items[$product->id] = $newQuantity;
        Session::put(self::SESSION_KEY, $items);

        return $newQuantity - $current;
    }

    /**
     * Contenu détaillé du panier (produits chargés, quantités, totaux de ligne).
     *
     * @return list<array{product: Product, quantity: int, line_total: int}>
     */
    public static function items(): array
    {
        $raw = self::raw();

        if ($raw === []) {
            return [];
        }

        $products = Product::query()
            ->whereIn('id', array_keys($raw))
            ->with(['category', 'images'])
            ->get()
            ->keyBy('id');

        $lines = [];

        foreach ($raw as $productId => $quantity) {
            $product = $products->get($productId);

            if ($product === null) {
                continue;
            }

            $lines[] = [
                'product' => $product,
                'quantity' => $quantity,
                'line_total' => $product->price * $quantity,
            ];
        }

        return $lines;
    }

    /**
     * Sous-total du panier (hors frais de livraison).
     */
    public static function subtotal(): int
    {
        return array_sum(array_column(self::items(), 'line_total'));
    }

    public static function clear(): void
    {
        Session::forget(self::SESSION_KEY);
    }
}
