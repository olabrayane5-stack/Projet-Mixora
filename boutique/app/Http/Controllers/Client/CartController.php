<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Zone;
use App\Support\Cart;
use App\Support\Format;
use App\Support\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    /**
     * Page panier : lignes, quantités, suppression avec annulation, sous-total, livraison estimée, total.
     */
    public function index(Request $request): View
    {
        $store = Store::info();
        $lines = Cart::items();

        $subtotal = array_sum(array_column($lines, 'line_total'));
        $itemCount = array_sum(array_map(
            fn (array $line) => $line['available'] ? $line['quantity'] : 0,
            $lines
        ));

        $zones = Zone::query()->active()->orderBy('id')->get();
        $requestedZone = (int) $request->query('zone', 0);
        $selectedZone = $zones->firstWhere('id', $requestedZone) ?? $zones->first();

        $threshold = max(0, (int) $store['free_shipping_threshold']);
        $freeShipping = $subtotal > 0 && ($threshold === 0 || $subtotal >= $threshold);
        $deliveryFee = ($selectedZone === null || $freeShipping) ? 0 : $selectedZone->fee;

        $remaining = $threshold > 0 ? max(0, $threshold - $subtotal) : 0;
        $progress = $threshold > 0
            ? ($subtotal > 0 ? min(100, (int) round($subtotal / $threshold * 100)) : 0)
            : 100;

        // Suggestions : produits en stock, hors panier.
        $suggestions = collect();

        if ($lines !== []) {
            $inCart = array_map(fn (array $line) => $line['product']->id, $lines);

            $suggestions = Product::query()
                ->available()
                ->whereHas('category', fn (Builder $query) => $query->visible())
                ->whereNotIn('id', $inCart)
                ->with(['category', 'images'])
                // Les promotions d'abord, puis les nouveautés.
                ->orderByRaw('CASE WHEN old_price IS NOT NULL AND old_price > price THEN 0 ELSE 1 END')
                ->orderByDesc('is_new')
                ->orderByDesc('id')
                ->take(4)
                ->get();
        }

        return view('client.cart.index', [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'itemCount' => $itemCount,
            'zones' => $zones,
            'selectedZone' => $selectedZone,
            'freeShipping' => $freeShipping,
            'deliveryFee' => $deliveryFee,
            'total' => $subtotal + $deliveryFee,
            'remaining' => $remaining,
            'progress' => $progress,
            'threshold' => $threshold,
            'suggestions' => $suggestions,
        ]);
    }

    /**
     * Ajoute un produit au panier (session).
     */
    public function store(Request $request): RedirectResponse|JsonResponse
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

        $product = $this->findVisibleProduct((int) $validated['product_id']);

        if ($product === null) {
            abort(404);
        }

        if ($product->isOutOfStock()) {
            return $this->respondQuickAdd($request, 'error', '« '.$product->name.' » est momentanément épuisé.');
        }

        $requested = (int) ($validated['quantity'] ?? 1);
        $added = Cart::add($product, $requested);

        if ($added === 0) {
            return $this->respondQuickAdd(
                $request,
                'warning',
                'Vous avez déjà tout le stock disponible de « '.$product->name.' » dans votre panier ('.$product->stock.' maximum).'
            );
        }

        if ($added < $requested) {
            return $this->respondQuickAdd(
                $request,
                'warning',
                'Quantité ajustée : '.$added.' '.($added > 1 ? 'unités ajoutées' : 'unité ajoutée').' pour « '.$product->name.' » (stock limité à '.$product->stock.').'
            );
        }

        return $this->respondQuickAdd($request, 'success', '« '.$product->name.' » a été ajouté à votre panier.');
    }

    /**
     * Modifie la quantité d'une ligne du panier (boutons − / + ou saisie directe), plafonnée au stock.
     * Une quantité à 0 retire le produit.
     */
    public function update(Request $request, int $product): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:9999'],
        ], [
            'quantity.required' => 'La quantité est manquante.',
            'quantity.integer' => 'La quantité doit être un nombre entier.',
            'quantity.min' => 'La quantité ne peut pas être négative.',
            'quantity.max' => 'La quantité est trop élevée.',
        ]);

        $model = $this->findVisibleProduct($product);

        if ($model === null) {
            abort(404);
        }

        if (! Cart::has($model->id)) {
            return back()->with('warning', 'Ce produit n\'est plus dans votre panier.');
        }

        $newQuantity = (int) $validated['quantity'];

        if ($newQuantity <= 0) {
            Cart::remove($model->id);

            return back()->with('info', '« '.$model->name.' » a été retiré de votre panier.');
        }

        if ($model->isOutOfStock()) {
            Cart::remove($model->id);

            return back()->with('warning', '« '.$model->name.' » est épuisé et a été retiré de votre panier.');
        }

        $effective = Cart::setQuantity($model, $newQuantity);

        if ($effective < $newQuantity) {
            return back()->with(
                'warning',
                'Quantité ajustée : « '.$model->name.' » est limité à '.$model->stock.' en stock.'
            );
        }

        return back();
    }

    /**
     * Retire une ligne du panier (l'annulation reste possible pendant la redirection suivante).
     */
    public function destroy(Request $request, int $product): RedirectResponse
    {
        $removed = Cart::remove($product);

        if ($removed === 0) {
            return back()->with('info', 'Ce produit n\'est plus dans votre panier.');
        }

        $name = (string) (Product::query()->whereKey($product)->value('name') ?? 'Produit');

        if (Cart::raw() === []) {
            $request->session()->forget(CheckoutController::SESSION_KEY);
        }

        // Conservé en session (et pas en flash) : le bouton « Annuler » reste
        // utilisable après l'affichage de la page panier qui suit la suppression.
        $request->session()->put('cart_undo', [
            'product_id' => $product,
            'quantity' => $removed,
            'name' => $name,
        ]);

        return back()->with('success', '« '.$name.' » a été retiré de votre panier.');
    }

    /**
     * Annule la dernière suppression (remet le produit et sa quantité dans le panier, dans la limite du stock).
     */
    public function restore(Request $request): RedirectResponse
    {
        $undo = $request->session()->get('cart_undo');
        $request->session()->forget('cart_undo');

        if (! is_array($undo) || empty($undo['product_id'])) {
            return redirect()->route('cart.index')->with('info', 'Il n\'y a plus de suppression à annuler.');
        }

        $product = $this->findVisibleProduct((int) $undo['product_id']);

        if ($product === null || $product->isOutOfStock()) {
            return redirect()->route('cart.index')->with('warning', 'Ce produit n\'est plus disponible.');
        }

        $wanted = max(1, (int) ($undo['quantity'] ?? 1));
        $added = Cart::add($product, $wanted);

        if ($added === 0) {
            return redirect()->route('cart.index')->with(
                'warning',
                'Vous avez déjà tout le stock disponible de « '.$product->name.' » dans votre panier.'
            );
        }

        if ($added < $wanted) {
            return redirect()->route('cart.index')->with(
                'warning',
                '« '.$product->name.' » remis dans votre panier : '.$added.' '.($added > 1 ? 'unités disponibles' : 'unité disponible').' (stock limité à '.$product->stock.').'
            );
        }

        return redirect()->route('cart.index')->with('success', '« '.$product->name.' » a été remis dans votre panier.');
    }

    /**
     * Réponse de l'ajout rapide : JSON pour l'appel JavaScript sans
     * rechargement (bouton « + » des cartes et de la fiche), redirection
     * classique sinon (sans JavaScript).
     */
    private function respondQuickAdd(Request $request, string $type, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'type' => $type,
                'message' => $message,
                'cartCount' => Cart::count(),
                'cartSubtotal' => Format::fcfa(Cart::subtotal()),
            ]);
        }

        return back()->with($type, $message);
    }

    private function findVisibleProduct(int $id): ?Product
    {
        return Product::query()
            ->visible()
            ->whereHas('category', fn (Builder $query) => $query->visible())
            ->find($id);
    }
}
