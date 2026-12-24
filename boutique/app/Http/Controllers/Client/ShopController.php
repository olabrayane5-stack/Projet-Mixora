<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    /**
     * Tris proposés sur la boutique (clé = valeur du paramètre « tri »).
     *
     * @var array<string, string>
     */
    private const SORTS = [
        'nouveautes' => 'Nouveautés',
        'prix-asc' => 'Prix croissant',
        'prix-desc' => 'Prix décroissant',
        'remise' => 'Meilleures réductions',
    ];

    private const PER_PAGE = 20;

    /**
     * Boutique globale : tous les rayons, avec filtre éventuel par « ?rayon=slug ».
     */
    public function index(Request $request): View
    {
        $category = null;
        $rayon = trim((string) $request->query('rayon', ''));

        if ($rayon !== '') {
            $category = Category::query()->visible()->where('slug', $rayon)->first();
        }

        return $this->listing($request, $category);
    }

    /**
     * Page d'un rayon (/rayon/{slug}).
     */
    public function category(Request $request, Category $category): View
    {
        abort_unless($category->is_visible, 404);

        return $this->listing($request, $category);
    }

    /**
     * Tous les rayons (/rayons) : les six univers de la boutique, suivis des
     * nouveautés et des promotions (masqués lorsqu'il n'y en a pas).
     */
    public function categories(): View
    {
        $categories = Category::query()
            ->visible()
            ->ordered()
            ->withCount(['products' => fn (Builder $query) => $query->available()])
            ->get();

        $newProducts = Product::query()
            ->available()
            ->new()
            ->whereHas('category', fn (Builder $query) => $query->visible())
            ->with(['category', 'images'])
            ->latest()
            ->take(4)
            ->get();

        $promoProducts = Product::query()
            ->available()
            ->whereNotNull('old_price')
            ->whereColumn('old_price', '>', 'price')
            ->whereHas('category', fn (Builder $query) => $query->visible())
            ->with(['category', 'images'])
            ->latest()
            ->take(4)
            ->get();

        return view('client.shop.categories', [
            'categories' => $categories,
            'newProducts' => $newProducts,
            'promoProducts' => $promoProducts,
        ]);
    }

    private function listing(Request $request, ?Category $category): View
    {
        $q = trim((string) $request->query('q', ''));
        $q = mb_substr($q, 0, 80);

        $tri = (string) $request->query('tri', 'nouveautes');
        if (! array_key_exists($tri, self::SORTS)) {
            $tri = 'nouveautes';
        }

        $promo = $request->boolean('promo');
        $minPrice = $this->price((string) $request->query('prix_min', ''));
        $maxPrice = $this->price((string) $request->query('prix_max', ''));

        // Seuls les produits en ligne et en stock sont listés : un produit en rupture est masqué.
        $query = Product::query()
            ->available()
            ->whereHas('category', fn (Builder $sub) => $sub->visible())
            ->with(['category', 'images']);

        if ($category !== null) {
            $query->where('category_id', $category->id);
        }

        if ($q !== '') {
            $query->where(function (Builder $sub) use ($q): void {
                $sub->where('name', 'like', '%'.$q.'%')
                    ->orWhere('description', 'like', '%'.$q.'%');
            });
        }

        if ($promo) {
            $query->whereNotNull('old_price')->whereColumn('old_price', '>', 'price');
        }

        if ($minPrice !== null) {
            $query->where('price', '>=', $minPrice);
        }

        if ($maxPrice !== null) {
            $query->where('price', '<=', $maxPrice);
        }

        match ($tri) {
            'prix-asc' => $query->orderBy('price')->orderBy('name'),
            'prix-desc' => $query->orderByDesc('price')->orderBy('name'),
            'remise' => $query
                ->whereNotNull('old_price')
                ->whereColumn('old_price', '>', 'price')
                ->orderByRaw('(old_price - price) * 1.0 / old_price DESC')
                ->orderBy('name'),
            default => $query->orderByDesc('is_new')->orderByDesc('created_at')->orderByDesc('id'),
        };

        $products = $query
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $categories = Category::query()
            ->visible()
            ->ordered()
            ->withCount(['products' => fn (Builder $query) => $query->available()])
            ->get();

        // Nombre d'articles en promotion (dans le rayon courant le cas échéant).
        $promoCount = Product::query()
            ->available()
            ->whereNotNull('old_price')
            ->whereColumn('old_price', '>', 'price')
            ->whereHas('category', fn (Builder $sub) => $sub->visible())
            ->when($category !== null, fn (Builder $sub) => $sub->where('category_id', $category->id))
            ->count();

        return view('client.shop.index', [
            'category' => $category,
            'categories' => $categories,
            'products' => $products,
            'promoCount' => $promoCount,
            'q' => $q,
            'tri' => $tri,
            'sortOptions' => self::SORTS,
            'promo' => $promo,
            'minPrice' => $minPrice,
            'maxPrice' => $maxPrice,
            'hasActiveFilters' => $q !== '' || $promo || $minPrice !== null || $maxPrice !== null || $tri !== 'nouveautes',
        ]);
    }

    /**
     * Transforme une saisie de prix en entier positif (ou null si vide / invalide).
     */
    private function price(string $value): ?int
    {
        $value = trim($value);

        if ($value === '' || ! is_numeric($value)) {
            return null;
        }

        $amount = (int) round((float) $value);

        return $amount >= 0 ? $amount : null;
    }
}
