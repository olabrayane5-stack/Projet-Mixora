<?php

namespace App\Http\Controllers\Client;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Zone;
use App\Support\Format;
use App\Support\RecentlyViewed;
use App\Support\Store;
use Illuminate\Contracts\View\View;

class ProductController extends Controller
{
    /**
     * Fiche produit (/produit/{slug}) : galerie, prix, stock, description, similaires.
     */
    public function show(Product $product): View
    {
        $product->load(['category', 'images']);

        // Un produit masqué, en rupture (stock 0), ou dont le rayon est masqué est introuvable côté cliente.
        abort_unless($product->is_visible && ! $product->isOutOfStock() && $product->category !== null && $product->category->is_visible, 404);

        // Mémoire de navigation (section « Vus récemment »).
        RecentlyViewed::push($product);

        $similarProducts = Product::query()
            ->available()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->whereHas('category', fn ($query) => $query->visible())
            ->with(['category', 'images'])
            ->orderByDesc('is_new')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(4)
            ->get();

        $store = Store::info();
        $pageUrl = route('product.show', $product);
        $whatsappMessage = 'Bonjour '.$store['name'].', je souhaite commander « '.$product->name.' » ('
            .Format::fcfa($product->price).'). '.$pageUrl;

        return view('client.products.show', [
            'product' => $product,
            'images' => $product->images->take(5),
            'similarProducts' => $similarProducts,
            'lowStockThreshold' => (int) Setting::get('low_stock_threshold', 5),
            'productWhatsappUrl' => Format::whatsapp($store['whatsapp'], $whatsappMessage),
            'zones' => Zone::query()->active()->orderBy('id')->get(),
            'paymentMethods' => array_values(array_filter(
                PaymentMethod::cases(),
                fn (PaymentMethod $method) => in_array($method->value, $store['payment_methods'], true)
            )),
            'recentProducts' => RecentlyViewed::products($product->id),
        ]);
    }
}
