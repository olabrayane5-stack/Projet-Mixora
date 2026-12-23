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

    public static function has(int $productId): bool
    {
        return isset(self::raw()[$productId]);
    }

    public static function quantity(int $productId): int
    {
        return self::raw()[$productId] ?? 0;
    }

    /**
     * Fixe la quantité d'un produit déjà présent au panier (plafonnée au stock).
     * Une quantité nulle ou négative retire le produit. Retourne la quantité retenue.
     */
    public static function setQuantity(Product $product, int $quantity): int
    {
        if ($quantity <= 0) {
            self::remove($product->id);

            return 0;
        }

        $stock = max(0, (int) $product->stock);

        if ($stock === 0) {
            self::remove($product->id);

            return 0;
        }

        $items = self::raw();
        $items[$product->id] = min($quantity, $stock);
        Session::put(self::SESSION_KEY, $items);

        return $items[$product->id];
    }

    /**
     * Retire un produit du panier. Retourne la quantité qui y était (0 s'il n'y était pas).
     */
    public static function remove(int $productId): int
    {
        $items = self::raw();
        $removed = $items[$productId] ?? 0;

        if ($removed > 0) {
            unset($items[$productId]);
            Session::put(self::SESSION_KEY, $items);
        }

        return $removed;
    }

    /**
     * Contenu détaillé du panier (produits chargés, quantités, totaux de ligne).
     * Un produit masqué, d'un rayon masqué ou épuisé reste listé avec available = false
     * (il n'entre pas dans le sous-total et ne peut pas être commandé).
     *
     * @return list<array{product: Product, quantity: int, requested_quantity: int, line_total: int, available: bool}>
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

        foreach ($raw as $productId => $requested) {
            $product = $products->get($productId);

            if ($product === null) {
                continue;
            }

            $available = $product->is_visible
                && $product->category !== null
                && $product->category->is_visible
                && $product->stock > 0;

            // Si le stock a baissé depuis l'ajout, la quantité utile est plafonnée au stock.
            $quantity = $available ? min($requested, (int) $product->stock) : $requested;

            $lines[] = [
                'product' => $product,
                'quantity' => $quantity,
                'requested_quantity' => $requested,
                'line_total' => $available ? $product->price * $quantity : 0,
                'available' => $available,
            ];
        }

        return $lines;
    }

    /**
     * Sous-total du panier (hors frais de livraison), lignes indisponibles exclues.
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
