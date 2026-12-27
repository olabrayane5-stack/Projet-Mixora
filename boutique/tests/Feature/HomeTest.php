<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductImage;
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
        $response->assertSee(route('shop.index', ['promo' => 1]), false);
        $response->assertDontSee(route('shop.index', ['tri' => 'prix-asc']), false);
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

    public function test_home_shows_active_payment_methods_and_order_tracking_shortcuts(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSeeInOrder(['Comment commander ?', 'Paiement simple, suivi facile', 'Une question, une commande ?']);
        // Moyens de paiement actifs des réglages par défaut (PayPal désactivé).
        $response->assertSee('MTN MoMo');
        $response->assertSee('Celtis Money');
        $response->assertSee('À la livraison');
        $response->assertSee('En magasin');
        $response->assertDontSee('PayPal');

        // Raccourcis vers le suivi de commande et la FAQ.
        $response->assertSee(route('orders.track'), false);
        $response->assertSee(route('pages.show', 'faq'), false);
        $response->assertSee('Questions fréquentes');
    }

    public function test_home_payment_section_follows_settings_and_hides_when_no_method_is_active(): void
    {
        // Activer PayPal dans les réglages : il apparaît sur l'accueil.
        Setting::set('payment_methods', ['mtn_momo', 'paypal']);

        $response = $this->get(route('home'));
        $response->assertOk();
        $response->assertSee('PayPal');
        $response->assertDontSee('Celtis Money');

        // Aucun moyen de paiement actif : la section « Paiement et suivi » est masquée.
        Setting::set('payment_methods', []);

        $response = $this->get(route('home'));
        $response->assertOk();
        $response->assertDontSee('Paiement simple, suivi facile');
        $response->assertDontSee('Moyens de paiement acceptés');
    }

    public function test_home_page_uses_a_photo_banner_and_shows_promotions_above_rayons(): void
    {
        $this->assertFileExists(public_path('images/accueil-banniere.webp'));
        $this->assertFileExists(public_path('images/accueil-banniere-800.webp'));

        $response = $this->get(route('home'));

        $response->assertOk();
        // Grande bannière visuelle avec photo, accroche et bouton principal.
        $response->assertSee('images/accueil-banniere.webp', false);
        $response->assertSee('images/accueil-banniere-800.webp', false);
        $response->assertSee('id="home-hero-title"', false);
        $response->assertSee('Découvrir la boutique');
        $response->assertSee('fetchpriority="high"', false);

        // Animations d'apparition et de survol.
        $response->assertSee('data-reveal', false);

        // Les promotions sont remontées juste sous la bannière, avant les rayons et les nouveautés.
        $response->assertSeeInOrder(['Promotions', 'Nos rayons', 'Nouveautés']);
        $response->assertSee('Crème éclat visage');
    }

    public function test_home_page_promotions_are_sorted_by_best_discount(): void
    {
        $category = Category::query()->where('slug', 'beaute')->firstOrFail();

        Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Produit forte remise',
            'slug' => 'produit-forte-remise',
            'price' => 5000,
            'old_price' => 10000,
            'stock' => 5,
            'unit' => 'pièce',
            'is_visible' => true,
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $promos = $response->viewData('promoProducts')->pluck('name')->all();
        $this->assertSame('Produit forte remise', $promos[0]);
        $this->assertLessThanOrEqual(4, count($promos));
    }

    public function test_home_nouveautes_shows_at_most_four_and_tout_voir_lists_newest_first(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $newProducts = $response->viewData('newProducts');
        $this->assertCount(4, $newProducts);
        foreach ($newProducts as $product) {
            $this->assertTrue($product->is_new);
        }

        // « Tout voir » demande explicitement le tri nouveautés d'abord.
        $response->assertSee(route('shop.index', ['tri' => 'nouveautes']), false);

        $shop = $this->get(route('shop.index', ['tri' => 'nouveautes']));
        $shop->assertOk();

        $first = $shop->viewData('products')->first();
        $this->assertNotNull($first);
        $this->assertTrue($first->is_new);

        // Les nouveautés au-delà des 4 de l'accueil restent en tête de boutique.
        $shop->assertSee('Crème éclat visage');
    }

    public function test_home_gift_ideas_show_only_new_cheap_products_not_already_shown(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();

        // En données de démonstration, la plupart des produits à moins de
        // 10 000 FCFA sont déjà montrés en promotion, dans le zoom Beauté ou
        // en nouveautés : seule la bougie vanille, encore inédite sur la page,
        // apparaît dans les idées cadeaux.
        $response->assertSee('Idées cadeaux à petit prix');
        $this->assertSame(
            ['Bougie vanille'],
            $response->viewData('giftProducts')->pluck('name')->all()
        );

        // Borne stricte : 9 999 FCFA est inclus, 10 000 FCFA est exclu. Réunion
        // dans un rayon absent du zoom, ni en promotion ni en nouveauté.
        $categoryId = Category::query()->where('slug', 'cuisine')->value('id');
        $included = Product::query()->create([
            'category_id' => $categoryId,
            'name' => 'Cadeau juste sous le seuil',
            'slug' => 'cadeau-juste-sous-le-seuil',
            'price' => 9999,
            'stock' => 3,
            'unit' => 'pièce',
            'is_visible' => true,
        ]);
        $excluded = Product::query()->create([
            'category_id' => $categoryId,
            'name' => 'Cadeau au seuil exclu',
            'slug' => 'cadeau-au-seuil-exclu',
            'price' => 10000,
            'stock' => 3,
            'unit' => 'pièce',
            'is_visible' => true,
        ]);

        $response = $this->get(route('home'));
        $response->assertOk();
        // La section suit immédiatement les nouveautés sur l'accueil.
        $response->assertSeeInOrder(['Nouveautés', 'Idées cadeaux à petit prix', 'Comment commander ?']);
        // « Tout voir » filtre la boutique sur prix strictement inférieur à 10 000 FCFA.
        $response->assertSee(route('shop.index', ['prix_max' => 9999]), false);

        $giftProducts = $response->viewData('giftProducts');
        foreach ($giftProducts as $product) {
            $this->assertLessThan(10000, $product->price);
            $this->assertGreaterThan(0, $product->stock);
            $this->assertTrue($product->is_visible);
        }

        $giftIds = $giftProducts->pluck('id')->all();
        $this->assertContains($included->id, $giftIds);
        $this->assertNotContains($excluded->id, $giftIds);

        // Aucun produit à petit prix n'apparaît deux fois sur l'accueil.
        $alreadyShownIds = array_merge(
            $response->viewData('promoProducts')->pluck('id')->all(),
            $response->viewData('newProducts')->pluck('id')->all(),
            $response->viewData('featuredCategory')['products']->pluck('id')->all(),
        );
        $this->assertEmpty(array_intersect($giftIds, $alreadyShownIds));

        // Aucun produit sous le seuil : la section est masquée.
        Product::query()->update(['price' => 10000]);

        $response = $this->get(route('home'));
        $response->assertOk();
        $response->assertDontSee('Idées cadeaux à petit prix');
        $this->assertEmpty($response->viewData('giftProducts'));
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

    public function test_home_rayons_use_category_image_then_product_photo(): void
    {
        // Rayon avec image propre : elle prime sur la photo d'un produit du rayon.
        $withImage = Category::query()->create([
            'name' => 'Rayon Avec Image',
            'slug' => 'rayon-avec-image',
            'image' => 'categories/rayon-test.webp',
            'sort_order' => 50,
            'is_visible' => true,
        ]);
        $priorityProduct = Product::query()->create([
            'category_id' => $withImage->id,
            'name' => 'Produit prioritaire ignore',
            'slug' => 'produit-prioritaire-ignore',
            'price' => 15000,
            'stock' => 3,
            'unit' => 'pièce',
            'is_visible' => true,
        ]);
        ProductImage::query()->create([
            'product_id' => $priorityProduct->id,
            'path' => 'products/produit-ignore.webp',
            'sort_order' => 0,
        ]);

        // Rayon sans image : repli sur la photo d'un produit disponible du rayon.
        $fallbackCategory = Category::query()->create([
            'name' => 'Rayon Sans Image',
            'slug' => 'rayon-sans-image',
            'sort_order' => 51,
            'is_visible' => true,
        ]);
        $fallbackProduct = Product::query()->create([
            'category_id' => $fallbackCategory->id,
            'name' => 'Produit repli visible',
            'slug' => 'produit-repli-visible',
            'price' => 15000,
            'stock' => 3,
            'unit' => 'pièce',
            'is_visible' => true,
        ]);
        ProductImage::query()->create([
            'product_id' => $fallbackProduct->id,
            'path' => 'products/fallback-test.webp',
            'sort_order' => 0,
        ]);

        // Rayon sans image ni produit photographié : placeholder, aucune lettre.
        Category::query()->create([
            'name' => 'Rayon Vide',
            'slug' => 'rayon-vide',
            'sort_order' => 52,
            'is_visible' => true,
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('categories/rayon-test.webp', false);
        $response->assertDontSee('products/produit-ignore.webp', false);
        $response->assertSee('products/fallback-test.webp', false);
        $response->assertSee('Photo à venir');
        // Les rayons seedés n'ont pas d'image propre : leurs photos produits
        // de démonstration font office de repli, sans monogramme en lettre.
        $response->assertSee('demo-', false);
        $response->assertDontSee('>B<', false);
    }

    public function test_home_zoom_on_first_rayon_with_at_least_two_available_products(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSeeInOrder(['Nos rayons', 'Zoom sur un rayon', 'Nouveautés']);
        $response->assertSee('Voir le rayon');

        // Premier rayon visible (ordre d'affichage) avec au moins 2 produits
        // disponibles : Beauté en données de démonstration (3 en stock, 1 épuisé).
        // La crème est déjà montrée en promotion (section du dessus) : le zoom
        // ne répète que les 2 autres produits du rayon.
        $featured = $response->viewData('featuredCategory');
        $this->assertNotNull($featured);
        $this->assertSame('beaute', $featured['category']->slug);
        $this->assertSame('Soins du visage et du corps, savons, huiles et petits secrets de beauté.', $featured['phrase']);
        $this->assertCount(2, $featured['products']);
        foreach ($featured['products'] as $product) {
            $this->assertSame($featured['category']->id, $product->category_id);
            $this->assertGreaterThan(0, $product->stock);
            $this->assertTrue($product->is_visible);
        }
        $response->assertSee(route('shop.category', 'beaute'), false);
        $response->assertSee('Crème éclat visage');
        $response->assertSee('Savon karité');
        $response->assertSee('Huile de coco');
        $response->assertDontSee('Baume à lèvres');
    }

    public function test_home_zoom_hides_when_no_visible_rayon_has_two_available_products(): void
    {
        // Plus qu'un seul produit disponible au total, dans le premier rayon :
        // la section est masquée.
        Product::query()
            ->where('slug', '!=', 'creme-eclat-visage')
            ->update(['stock' => 0]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertDontSee('Zoom sur un rayon', false);
        $response->assertDontSee('Voir le rayon');
        $this->assertNull($response->viewData('featuredCategory'));
    }

    public function test_home_zoom_skips_rayons_with_fewer_than_two_available_products(): void
    {
        // Le premier rayon n'a plus qu'un produit disponible : le zoom bascule
        // sur le rayon suivant qui en compte au moins deux (Maison).
        $beauteId = Category::query()->where('slug', 'beaute')->value('id');
        Product::query()
            ->where('category_id', $beauteId)
            ->where('slug', '!=', 'creme-eclat-visage')
            ->update(['stock' => 0]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $featured = $response->viewData('featuredCategory');
        $this->assertNotNull($featured);
        $this->assertSame('maison', $featured['category']->slug);
        $this->assertSame('Bougies, senteurs et objets doux pour se sentir bien chez soi.', $featured['phrase']);
        $this->assertCount(2, $featured['products']);
        $response->assertSee(route('shop.category', 'maison'), false);
    }

    public function test_home_zoom_limits_to_four_products_and_ignores_out_of_stock(): void
    {
        $categoryId = Category::query()->where('slug', 'maison')->value('id');

        foreach (['Zoom A', 'Zoom B', 'Zoom C'] as $index => $name) {
            Product::query()->create([
                'category_id' => $categoryId,
                'name' => $name,
                'slug' => 'zoom-'.strtolower($name),
                'price' => 1000 + $index,
                'stock' => 3,
                'unit' => 'pièce',
                'is_visible' => true,
            ]);
        }
        Product::query()->create([
            'category_id' => $categoryId,
            'name' => 'Zoom épuisé',
            'slug' => 'zoom-epuise',
            'price' => 1000,
            'stock' => 0,
            'unit' => 'pièce',
            'is_visible' => true,
        ]);

        // Beauté tombe à un seul produit disponible : le zoom passe à Maison,
        // plafonné à 4 produits et sans le produit épuisé.
        $beauteId = Category::query()->where('slug', 'beaute')->value('id');
        Product::query()
            ->where('category_id', $beauteId)
            ->where('slug', '!=', 'savon-karite')
            ->update(['stock' => 0]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $featured = $response->viewData('featuredCategory');
        $this->assertNotNull($featured);
        $this->assertSame('maison', $featured['category']->slug);
        $this->assertCount(4, $featured['products']);
        $this->assertNotContains('zoom-epuise', $featured['products']->pluck('slug')->all());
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
