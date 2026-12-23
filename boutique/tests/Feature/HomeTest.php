<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_home_page_renders_with_store_information(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Mille envies, une seule adresse.');
        $response->assertSee('Nos rayons');
        $response->assertSee('Nouveautés');
        $response->assertSee('Ouvert 08h - 21h');
        $response->assertSee('Livraison offerte dès 25 000 FCFA');

        // Les 6 rayons sont affichés et pointent vers leur page.
        foreach (['Beauté', 'Maison', 'Cuisine', 'Électro', 'Kids', 'Mode'] as $name) {
            $response->assertSee($name);
        }
        $response->assertSee(route('shop.category', 'beaute'), false);
        $response->assertSee(route('shop.index'), false);

        // Les zones de livraison sont affichées.
        $response->assertSee('Porto-Novo');
        $response->assertSee('Cotonou');
        $response->assertSee('1 000 FCFA');
        $response->assertSee('1 500 FCFA');
        $response->assertSee('3 000 FCFA');
    }

    public function test_home_page_shows_promotions_and_how_to_order(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Promotions');
        // La crème a un ancien prix (12 000 au lieu de 15 000).
        $response->assertSee('Crème éclat visage');
        $response->assertSee('Comment commander ?');
        $response->assertSee('Choisissez vos articles');
        $response->assertSee('Livraison ou retrait');
        $response->assertSee('Payez et confirmez');
        $response->assertSee(route('shop.categories'), false);
        $response->assertSee('Livraison Bénin');
        $response->assertSee('Retrait gratuit');
        $response->assertSee('Confirmation WhatsApp');
        // Données structurées schema.org du magasin.
        $response->assertSee('"@type":"Store"', false);
    }

    public function test_home_page_only_shows_visible_new_products_and_visible_categories(): void
    {
        $hiddenCategory = Category::query()->create([
            'name' => 'Rayon Invisible',
            'slug' => 'rayon-invisible',
            'sort_order' => 99,
            'is_visible' => false,
        ]);

        Product::query()->create([
            'category_id' => $hiddenCategory->id,
            'name' => 'Produit caché',
            'slug' => 'produit-cache',
            'price' => 1000,
            'stock' => 3,
            'unit' => 'pièce',
            'is_visible' => true,
            'is_new' => true,
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertDontSee('Produit caché');
        $response->assertDontSee('Rayon Invisible');
        $response->assertDontSee(route('shop.category', 'rayon-invisible'), false);
        $response->assertSee('Crème éclat visage');
        $response->assertSee('Ventilateur rechargeable');
    }

    public function test_legal_pages_are_reachable(): void
    {
        $page = Page::query()->where('slug', 'cgv')->firstOrFail();

        $this->get(route('pages.show', $page))
            ->assertOk()
            ->assertSee($page->title)
            ->assertSee('Document de travail');
    }

    public function test_store_settings_are_cached_and_flushed_on_update(): void
    {
        $this->assertSame(25000, Setting::get('free_shipping_threshold'));

        Setting::set('free_shipping_threshold', 30000);

        $this->assertSame(30000, Setting::get('free_shipping_threshold'));
    }
}
