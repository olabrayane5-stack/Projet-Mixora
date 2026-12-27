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
    /**
     * Phrase courte présentée sur l'accueil pour chaque rayon connu
     * (mêmes textes que la page « Nos rayons » ; repli générique sinon).
     *
     * @var array<string, string>
     */
    private const CATEGORY_PHRASES = [
        'beaute' => 'Soins du visage et du corps, savons, huiles et petits secrets de beauté.',
        'maison' => 'Bougies, senteurs et objets doux pour se sentir bien chez soi.',
        'cuisine' => 'Ustensiles, vaisselle et accessoires pour les bons petits plats.',
        'electro' => 'Petits appareils pratiques, rechargeables et faciles à vivre.',
        'kids' => 'Pour les enfants : jeux, accessoires et attention.',
        'mode' => 'Sacs, vêtements et accessoires pour compléter un look.',
    ];

    public function index(): View
    {
        $categories = Category::query()
            ->visible()
            ->ordered()
            ->withCount(['products' => fn ($query) => $query->available()])
            ->get();

        // Illustration des rayons de l'accueil : image du rayon en priorité ;
        // à défaut, photo du premier produit disponible du rayon (une requête
        // limitée à 1 par rayon sans image, pour éviter les chargements en cascade).
        foreach ($categories as $category) {
            if ($category->image) {
                continue;
            }

            $category->setRelation('coverProduct', Product::query()
                ->available()
                ->where('category_id', $category->id)
                ->whereHas('images')
                ->with('images')
                ->oldest('id')
                ->first());
        }

        // Articles en promotion (ancien prix supérieur au prix actuel), les plus fortes remises d'abord.
        // Section affichée en premier sur l'accueil : ses produits sont ensuite
        // exclus des autres sections, pour ne pas les montrer deux fois à la cliente.
        $promoProducts = Product::query()
            ->available()
            ->whereNotNull('old_price')
            ->whereColumn('old_price', '>', 'price')
            ->whereHas('category', fn ($query) => $query->visible())
            ->with(['category', 'images'])
            ->get()
            ->sortByDesc(fn (Product $product) => $product->discountPercent() ?? 0)
            ->take(4)
            ->values();

        $shownProductIds = $promoProducts->pluck('id')->all();

        $featuredCategory = $this->featuredCategory($categories, $shownProductIds);

        if ($featuredCategory !== null) {
            $shownProductIds = array_merge(
                $shownProductIds,
                $featuredCategory['products']->pluck('id')->all()
            );
        }

        // Nouveautés de l'accueil : 4 maximum (une ligne complète sur ordinateur,
        // deux lignes sur mobile) ; les autres restent accessibles via « Tout voir »,
        // trié nouveautés d'abord. Départage par identifiant décroissant pour les
        // produits créés à la même seconde (même ordre que la boutique).
        $newProducts = Product::query()
            ->available()
            ->new()
            ->whereHas('category', fn ($query) => $query->visible())
            ->when($shownProductIds !== [], fn ($query) => $query->whereNotIn('id', $shownProductIds))
            ->with(['category', 'images'])
            ->latest()
            ->orderByDesc('id')
            ->take(4)
            ->get();

        $shownProductIds = array_merge($shownProductIds, $newProducts->pluck('id')->all());

        // Idées cadeaux à petit prix : 4 produits en stock à moins de 10 000 FCFA
        // pas déjà montrés sur l'accueil (même présentation que les nouveautés ;
        // section masquée si aucun).
        $giftProducts = Product::query()
            ->available()
            ->where('price', '<', 10000)
            ->whereHas('category', fn ($query) => $query->visible())
            ->when($shownProductIds !== [], fn ($query) => $query->whereNotIn('id', $shownProductIds))
            ->with(['category', 'images'])
            ->latest()
            ->orderByDesc('id')
            ->take(4)
            ->get();

        $zones = Zone::query()
            ->active()
            ->orderBy('fee')
            ->get();

        return view('client.home', [
            'categories' => $categories,
            'featuredCategory' => $featuredCategory,
            'newProducts' => $newProducts,
            'giftProducts' => $giftProducts,
            'promoProducts' => $promoProducts,
            'zones' => $zones,
            'recentProducts' => RecentlyViewed::products(),
        ]);
    }

    /**
     * « Zoom sur un rayon » : premier rayon visible (ordre d'affichage) comptant
     * au moins 2 produits disponibles, accompagné de jusqu'à 4 de ses produits
     * en stock. Null quand aucun rayon ne remplit la condition : la vue masque
     * alors la section.
     *
     * @param  \Illuminate\Database\Eloquent\Collection<int, Category>  $categories
     * @return array{category: Category, phrase: string, products: \Illuminate\Database\Eloquent\Collection<int, Product>}|null
     */
    private function featuredCategory($categories, array $excludeProductIds = []): ?array
    {
        $category = $categories->first(
            fn (Category $candidate) => ($candidate->products_count ?? 0) >= 2
        );

        if ($category === null) {
            return null;
        }

        $products = Product::query()
            ->available()
            ->where('category_id', $category->id)
            ->when($excludeProductIds !== [], fn ($query) => $query->whereNotIn('id', $excludeProductIds))
            ->with(['category', 'images'])
            ->orderByDesc('is_new')
            ->latest()
            ->orderByDesc('id')
            ->take(4)
            ->get();

        if ($products->count() < 2) {
            // Rayon presque uniquement composé de produits déjà montrés en
            // promotion : repli sur ses produits sans exclusion, plutôt que
            // une section « zoom » quasi vide.
            $products = Product::query()
                ->available()
                ->where('category_id', $category->id)
                ->with(['category', 'images'])
                ->orderByDesc('is_new')
                ->latest()
                ->orderByDesc('id')
                ->take(4)
                ->get();
        }

        if ($products->count() < 2) {
            return null;
        }

        $category->setRelation('featuredProducts', $products);

        return [
            'category' => $category,
            'phrase' => self::CATEGORY_PHRASES[$category->slug] ?? 'Découvrez les produits de cet univers.',
            'products' => $products,
        ];
    }
}
