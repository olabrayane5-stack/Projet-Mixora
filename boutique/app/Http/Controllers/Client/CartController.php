<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Cart;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    /**
     * Ajoute un produit au panier (session). La page panier complète arrive à J5.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:9999'],
        ], [
            'product_id.required' => 'Le produit est manquant.',
            'product_id.integer' => 'Le produit est invalide.',
            'quantity.integer' => 'La quantité doit être un nombre entier.',
            'quantity.min' => 'La quantité doit être au moins 1.',
        ]);

        $product = Product::query()
            ->visible()
            ->whereHas('category', fn (Builder $query) => $query->visible())
            ->find($validated['product_id']);

        if ($product === null) {
            abort(404);
        }

        if ($product->isOutOfStock()) {
            return back()->with('error', '« '.$product->name.' » est momentanément épuisé.');
        }

        $requested = (int) ($validated['quantity'] ?? 1);
        $added = Cart::add($product, $requested);

        if ($added === 0) {
            return back()->with(
                'warning',
                'Vous avez déjà tout le stock disponible de « '.$product->name.' » dans votre panier ('.$product->stock.' maximum).'
            );
        }

        if ($added < $requested) {
            return back()->with(
                'warning',
                'Quantité ajustée : '.$added.' '.($added > 1 ? 'unités ajoutées' : 'unité ajoutée').' pour « '.$product->name.' » (stock limité à '.$product->stock.').'
            );
        }

        return back()->with('success', '« '.$product->name.' » a été ajouté à votre panier.');
    }
}
