<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Support\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_product_can_be_added_to_the_session_cart(): void
    {
        $product = Product::query()->where('slug', 'creme-eclat-visage')->firstOrFail();
        $productUrl = route('product.show', $product);

        $response = $this->from($productUrl)->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $response->assertRedirect($productUrl);
        $response->assertSessionHas('success', '« Crème éclat visage » a été ajouté à votre panier.');

        $this->assertSame([$product->id => 2], session(Cart::SESSION_KEY));
        $this->assertSame(2, Cart::count());

        $items = Cart::items();
        $this->assertCount(1, $items);
        $this->assertSame(2, $items[0]['quantity']);
        $this->assertSame(24000, $items[0]['line_total']);
        $this->assertSame(24000, Cart::subtotal());
    }

    public function test_quick_add_via_json_adds_without_redirect(): void
    {
        $product = Product::query()->where('slug', 'creme-eclat-visage')->firstOrFail();

        $this->postJson(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])
            ->assertOk()
            ->assertJson([
                'type' => 'success',
                'message' => '« Crème éclat visage » a été ajouté à votre panier.',
                'cartCount' => 1,
                'cartSubtotal' => '12 000 FCFA',
            ]);

        $this->assertSame([$product->id => 1], session(Cart::SESSION_KEY));
    }

    public function test_cart_count_is_shown_in_the_header(): void
    {
        $product = Product::query()->where('slug', 'creme-eclat-visage')->firstOrFail();

        $this->from(route('product.show', $product))->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        // Session conservée entre les requêtes de test (cookie de session).
        $this->withSession([Cart::SESSION_KEY => [$product->id => 2]])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Voir mon panier (2 articles)');
    }

    public function test_floating_cart_bar_shows_count_and_total_outside_cart_and_checkout(): void
    {
        $product = Product::query()->where('slug', 'creme-eclat-visage')->firstOrFail();
        $session = [Cart::SESSION_KEY => [$product->id => 2]];

        // Sur l'accueil : « Voir le panier », 2 articles et total 24 000 FCFA.
        $this->withSession($session)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('data-cart-bar', false)
            ->assertSee('Voir le panier')
            ->assertSee('24 000 FCFA')
            ->assertSee('Voir le panier, 2 articles, total 24 000 FCFA');

        // Sur la boutique : même barre.
        $this->withSession($session)
            ->get(route('shop.index'))
            ->assertOk()
            ->assertSee('data-cart-bar', false);

        // Sur la page panier elle-même : masquée (le récap est déjà dans la page).
        $this->withSession($session)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertDontSee('aria-label="Voir le panier,', false);

        // Panier vide : la barre flottante ne doit pas apparaître
        // (même session de test : on vide le panier puis on vérifie l'accueil).
        $this->withSession([Cart::SESSION_KEY => []])
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('aria-label="Voir le panier,', false);
    }

    public function test_adding_again_merges_quantities_and_caps_at_stock(): void
    {
        // Ventilateur : stock 4.
        $product = Product::query()->where('slug', 'ventilateur-rechargeable')->firstOrFail();
        $productUrl = route('product.show', $product);

        $this->from($productUrl)->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 3,
        ])->assertSessionHas('success');

        $this->assertSame([$product->id => 3], session(Cart::SESSION_KEY));

        // 3 + 3 demandés, mais 4 en stock : quantité ajustée + avertissement.
        $second = $this->from($productUrl)->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 3,
        ]);

        $second->assertRedirect($productUrl);
        $second->assertSessionHas('warning');
        $this->assertSame([$product->id => 4], session(Cart::SESSION_KEY));

        // Le stock maximum est déjà dans le panier : rien n'est ajouté.
        $third = $this->from($productUrl)->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $third->assertSessionHas('warning');
        $this->assertSame([$product->id => 4], session(Cart::SESSION_KEY));
    }

    public function test_out_of_stock_product_cannot_be_added(): void
    {
        $product = Product::query()->where('slug', 'baume-a-levres')->firstOrFail();
        $productUrl = route('product.show', $product);

        $response = $this->from($productUrl)->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $response->assertRedirect($productUrl);
        $response->assertSessionHas('error', '« Baume à lèvres » est momentanément épuisé.');
        $this->assertSame([], Cart::raw());
    }

    public function test_hidden_or_unknown_products_cannot_be_added(): void
    {
        $beaute = Category::query()->where('slug', 'beaute')->firstOrFail();

        $hiddenProduct = Product::query()->create([
            'category_id' => $beaute->id,
            'name' => 'Produit masqué',
            'slug' => 'produit-masque',
            'price' => 5000,
            'stock' => 5,
            'unit' => 'pièce',
            'is_visible' => false,
            'is_new' => false,
        ]);

        $hiddenCategory = Category::query()->create([
            'name' => 'Rayon Invisible',
            'slug' => 'rayon-invisible',
            'sort_order' => 99,
            'is_visible' => false,
        ]);

        $productInHiddenCategory = Product::query()->create([
            'category_id' => $hiddenCategory->id,
            'name' => 'Produit caché',
            'slug' => 'produit-cache',
            'price' => 5000,
            'stock' => 5,
            'unit' => 'pièce',
            'is_visible' => true,
            'is_new' => false,
        ]);

        $this->post(route('cart.add'), ['product_id' => $hiddenProduct->id])->assertNotFound();
        $this->post(route('cart.add'), ['product_id' => $productInHiddenCategory->id])->assertNotFound();
        $this->post(route('cart.add'), ['product_id' => 999999])->assertNotFound();
        $this->assertSame([], Cart::raw());
    }

    public function test_quantity_and_product_are_validated(): void
    {
        $product = Product::query()->where('slug', 'savon-karite')->firstOrFail();

        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 0])
            ->assertSessionHasErrors('quantity');

        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 'beaucoup'])
            ->assertSessionHasErrors('quantity');

        $this->post(route('cart.add'), ['quantity' => 1])
            ->assertSessionHasErrors('product_id');

        $this->assertSame([], Cart::raw());
    }

    public function test_quantity_defaults_to_one_and_adding_from_shop_returns_to_the_same_page(): void
    {
        $product = Product::query()->where('slug', 'savon-karite')->firstOrFail();
        $shopUrl = route('shop.index', ['tri' => 'prix-asc']);

        $response = $this->from($shopUrl)->post(route('cart.add'), [
            'product_id' => $product->id,
        ]);

        $response->assertRedirect($shopUrl);
        $this->assertSame([$product->id => 1], session(Cart::SESSION_KEY));
    }

    public function test_product_cards_link_to_the_product_page_and_shop_cards_offer_quick_add(): void
    {
        // Maquette 02 : la grille boutique propose « Ajouter » et mène à la fiche (les produits en rupture sont masqués).
        $shop = $this->get(route('shop.index'));

        $shop->assertOk();
        $shop->assertSee(route('product.show', 'creme-eclat-visage'), false);
        $shop->assertSee(route('cart.add'), false);
        $shop->assertSee('Ajouter Crème éclat visage au panier');
        $shop->assertDontSee('Baume à lèvres');
        $shop->assertDontSee('Épuisé');

        // Maquette 01 : sur l'accueil, les cartes « Nouveautés » n'ont pas de bouton « Ajouter ».
        $home = $this->get(route('home'));

        $home->assertOk();
        $home->assertSee(route('product.show', 'ventilateur-rechargeable'), false);
        $home->assertDontSee('Ajouter Ventilateur rechargeable au panier');
    }
}
