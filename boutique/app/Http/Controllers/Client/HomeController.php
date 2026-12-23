<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Zone;
use App\Support\RecentlyViewed;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->visible()
            ->ordered()
            ->withCount(['products' => fn ($query) => $query->visible()])
            ->get();

        // Un produit n'est affiché que si son rayon est lui aussi visible.
        $newProducts = Product::query()
            ->visible()
            ->new()
            ->whereHas('category', fn ($query) => $query->visible())
            ->with(['category', 'images'])
            ->latest()
            ->take(8)
            ->get();

        // Articles en promotion (ancien prix supérieur au prix actuel).
        $promoProducts = Product::query()
            ->visible()
            ->whereNotNull('old_price')
            ->whereColumn('old_price', '>', 'price')
            ->whereHas('category', fn ($query) => $query->visible())
            ->with(['category', 'images'])
            ->latest()
            ->take(4)
            ->get();

        $zones = Zone::query()
            ->active()
            ->orderBy('fee')
            ->get();

        return view('client.home', [
            'categories' => $categories,
            'newProducts' => $newProducts,
            'promoProducts' => $promoProducts,
            'zones' => $zones,
            'recentProducts' => RecentlyViewed::products(),
        ]);
    }
}
