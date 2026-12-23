<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * @return list<string>
     */
    private function names(TestResponse $response): array
    {
        return $response->viewData('products')->pluck('name')->all();
    }

    public function test_shop_can_filter_promotions_and_sort_by_best_discount(): void
    {
        $response = $this->get(route('shop.index', ['promo' => 1]));

        $response->assertOk();
        $response->assertSee('En promotion');

        $names = $this->names($response);
        $this->assertContains('Crème éclat visage', $names);
        $this->assertContains('Coussin décoratif', $names);
        $this->assertNotContains('Savon karité', $names);

        foreach ($response->viewData('products') as $product) {
            $this->assertTrue($product->hasPromotion());
        }

        // Le filtre est conservé dans les liens de rayons.
        $response->assertSee('promo=1', false);

        // Tri par meilleure remise : la crème (-20 %) arrive en tête.
        $sorted = $this->get(route('shop.index', ['tri' => 'remise']));

        $sorted->assertOk();
        $this->assertSame('Crème éclat visage', $sorted->viewData('products')->first()->name);
    }

    public function test_low_stock_is_flagged_on_product_cards(): void
    {
        // Ventilateur rechargeable : stock 4, seuil 5.
        $this->get(route('shop.index'))
            ->assertOk()
            ->assertSee('Plus que 4');
    }

    public function test_rayons_page_lists_visible_categories_with_product_counts(): void
    {
        $response = $this->get(route('shop.categories'));

        $response->assertOk();
        $response->assertSee('Nos rayons');

        foreach (['Beauté', 'Maison', 'Cuisine', 'Électro', 'Kids', 'Mode'] as $name) {
            $response->assertSee($name);
        }

        $response->assertSee('produit');
        $response->assertSee(route('shop.category', 'beaute'), false);
        $response->assertSee(route('shop.index'), false);

        // Un rayon masqué (avec produit) n'apparaît pas.
        $hidden = Category::query()->create([
            'name' => 'Rayon Invisible',
            'slug' => 'rayon-invisible',
            'sort_order' => 99,
            'is_visible' => false,
        ]);

        Product::query()->create([
            'category_id' => $hidden->id,
            'name' => 'Produit caché',
            'slug' => 'produit-cache-rayons',
            'price' => 1000,
            'stock' => 3,
            'unit' => 'pièce',
            'is_visible' => true,
            'is_new' => false,
        ]);

        $this->get(route('shop.categories'))
            ->assertOk()
            ->assertDontSee('Rayon Invisible')
            ->assertDontSee(route('shop.category', 'rayon-invisible'), false);
    }

    public function test_shop_page_lists_visible_products_and_displays_out_of_stock(): void
    {
        $response = $this->get(route('shop.index'));

        $response->assertOk();
        $response->assertSee('La boutique');
        $response->assertSee('Trier par');
        $response->assertSee('En stock uniquement');
        $response->assertSee('Tous');
        $response->assertSee('Crème éclat visage');
        $response->assertSee('Épuisé');
        $response->assertSee('Baume à lèvres');
        $response->assertViewHas('products', fn ($products) => $products->total() === 14 && $products->perPage() === 20);
    }

    public function test_hidden_products_and_products_of_hidden_categories_are_not_listed(): void
    {
        $beaute = Category::query()->where('slug', 'beaute')->firstOrFail();

        Product::query()->create([
            'category_id' => $beaute->id,
            'name' => 'Masque secret',
            'slug' => 'masque-secret',
            'price' => 5000,
            'stock' => 5,
            'unit' => 'pot',
            'description' => 'Produit masqué au catalogue.',
            'is_visible' => false,
            'is_new' => false,
        ]);

        $hiddenCategory = Category::query()->create([
            'name' => 'Rayon Invisible',
            'slug' => 'rayon-invisible',
            'sort_order' => 99,
            'is_visible' => false,
        ]);

        Product::query()->create([
            'category_id' => $hiddenCategory->id,
            'name' => 'Produit du rayon caché',
            'slug' => 'produit-rayon-cache',
            'price' => 4000,
            'stock' => 8,
            'unit' => 'pièce',
            'description' => 'Visible mais son rayon est masqué.',
            'is_visible' => true,
            'is_new' => true,
        ]);

        $response = $this->get(route('shop.index'));

        $response->assertOk();
        $response->assertDontSee('Masque secret');
        $response->assertDontSee('Produit du rayon caché');
        $response->assertDontSee('Rayon Invisible');
        $response->assertViewHas('products', fn ($products) => $products->total() === 14);

        // La recherche ne contourne pas le masquage.
        $this->get(route('shop.index', ['q' => 'secret']))
            ->assertOk()
            ->assertSee('Aucun résultat pour')
            ->assertViewHas('products', fn ($products) => $products->total() === 0);
    }

    public function test_search_matches_name_and_description(): void
    {
        $byName = $this->get(route('shop.index', ['q' => 'ventilateur']));
        $byName->assertOk();
        $byName->assertSee('Ventilateur rechargeable');
        $this->assertSame(['Ventilateur rechargeable'], $this->names($byName));

        // « borosilicate » n'apparaît que dans la description de la théière.
        $byDescription = $this->get(route('shop.index', ['q' => 'borosilicate']));
        $byDescription->assertOk();
        $this->assertSame(['Théière en verre'], $this->names($byDescription));

        // Recherche sans résultat : état vide explicite.
        $empty = $this->get(route('shop.index', ['q' => 'introuvable']));
        $empty->assertOk();
        $empty->assertSee('Aucun résultat pour « introuvable »');
        $empty->assertSee('Voir tous les produits');
        $empty->assertViewHas('products', fn ($products) => $products->total() === 0);
    }

    public function test_sorting_by_price_and_by_newest(): void
    {
        $ascending = $this->names($this->get(route('shop.index', ['tri' => 'prix-asc'])));
        $this->assertSame('Baume à lèvres', $ascending[0]);
        $this->assertSame('Sac à main cuir', $ascending[count($ascending) - 1]);

        $descending = $this->names($this->get(route('shop.index', ['tri' => 'prix-desc'])));
        $this->assertSame('Sac à main cuir', $descending[0]);
        $this->assertSame('Baume à lèvres', $descending[count($descending) - 1]);

        // Tri par défaut : les nouveautés d'abord.
        $newest = $this->get(route('shop.index'))->viewData('products');
        $this->assertTrue($newest->first()->is_new);
        $flags = $newest->getCollection()->map(fn (Product $product) => $product->is_new ? 1 : 0)->all();
        $sorted = $flags;
        rsort($sorted);
        $this->assertSame($sorted, $flags);

        // Un tri inconnu retombe sur les nouveautés (pas d'erreur).
        $fallback = $this->get(route('shop.index', ['tri' => 'inconnu']));
        $fallback->assertOk();
        $this->assertSame('nouveautes', $fallback->viewData('tri'));
    }

    public function test_in_stock_and_price_filters(): void
    {
        $inStock = $this->get(route('shop.index', ['stock' => 1]));

        $inStock->assertOk();
        $inStock->assertViewHas('products', fn ($products) => $products->total() === 13);
        $this->assertNotContains('Baume à lèvres', $this->names($inStock));

        $prices = $this->get(route('shop.index', ['prix_min' => 10000, 'prix_max' => 15000]));

        $prices->assertOk();
        $names = $this->names($prices);
        sort($names);
        $this->assertSame(['Crème éclat visage', 'Ensemble de bols', 'Jeu de construction'], $names);

        // Filtres invalides ignorés (pas de 500).
        $invalid = $this->get(route('shop.index', ['prix_min' => 'abc', 'prix_max' => '-50']));
        $invalid->assertOk();
        $invalid->assertViewHas('products', fn ($products) => $products->total() === 14);
    }

    public function test_category_page_only_shows_its_products(): void
    {
        $response = $this->get(route('shop.category', 'beaute'));

        $response->assertOk();
        $response->assertSee('Beauté');
        $response->assertSee('Crème éclat visage');
        $response->assertSee('Baume à lèvres');
        $response->assertDontSee('Bougie vanille');
        $response->assertViewHas('products', fn ($products) => $products->total() === 4);

        // La recherche reste limitée au rayon courant.
        $search = $this->get(route('shop.category', ['category' => 'beaute', 'q' => 'karité']));
        $search->assertOk();
        $this->assertSame(['Savon karité'], $this->names($search));

        // Le paramètre ?rayon= de la boutique globale fonctionne aussi.
        $query = $this->get(route('shop.index', ['rayon' => 'kids']));
        $query->assertOk();
        $this->assertSame(2, $query->viewData('products')->total());
        $query->assertSee('Sac à dos enfant');

        // Un rayon inconnu ou masqué n'est pas appliqué.
        $this->get(route('shop.index', ['rayon' => 'inconnu']))
            ->assertOk()
            ->assertViewHas('products', fn ($products) => $products->total() === 14);
    }

    public function test_hidden_category_page_returns_404(): void
    {
        Category::query()->create([
            'name' => 'Rayon Invisible',
            'slug' => 'rayon-invisible',
            'sort_order' => 99,
            'is_visible' => false,
        ]);

        $this->get(route('shop.category', 'rayon-invisible'))->assertNotFound();
        $this->get(route('shop.index', ['rayon' => 'rayon-invisible']))
            ->assertOk()
            ->assertViewHas('products', fn ($products) => $products->total() === 14);
    }

    public function test_shop_paginates_twenty_products_per_page_and_keeps_filters_in_links(): void
    {
        $category = Category::query()->create([
            'name' => 'Divers',
            'slug' => 'divers',
            'sort_order' => 10,
            'is_visible' => true,
        ]);

        for ($i = 1; $i <= 25; $i++) {
            Product::query()->create([
                'category_id' => $category->id,
                'name' => 'Article '.$i,
                'slug' => 'article-'.$i,
                'price' => 1000 + $i,
                'stock' => 2,
                'unit' => 'pièce',
                'description' => 'Produit de test.',
                'is_visible' => true,
                'is_new' => false,
            ]);
        }

        $page1 = $this->get(route('shop.index', ['tri' => 'prix-asc']));
        $page1->assertOk();
        $page1->assertViewHas('products', fn ($products) => $products->total() === 39
            && $products->count() === 20
            && $products->lastPage() === 2);
        $this->assertStringContainsString('tri=prix-asc', $page1->viewData('products')->url(2));

        $page2 = $this->get(route('shop.index', ['tri' => 'prix-asc', 'page' => 2]));
        $page2->assertOk();
        $page2->assertViewHas('products', fn ($products) => $products->total() === 39 && $products->count() === 19);

        // Une page hors limites ne plante pas.
        $this->get(route('shop.index', ['page' => 99]))->assertOk();
    }
}
