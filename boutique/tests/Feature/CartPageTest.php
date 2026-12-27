<?php

namespace Tests\Feature;

use App\Http\Controllers\Client\CheckoutController;
use App\Models\Product;
use App\Models\Zone;
use App\Support\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function product(string $slug): Product
    {
        return Product::query()->where('slug', $slug)->firstOrFail();
    }

    private function zone(string $name): Zone
    {
        return Zone::query()->where('name', $name)->firstOrFail();
    }

    /**
     * @param  array<string, int>  $lines  slug => quantité
     */
    private function withCart(array $lines): static
    {
        $session = [];

        foreach ($lines as $slug => $quantity) {
            $session[$this->product($slug)->id] = $quantity;
        }

        return $this->withSession([Cart::SESSION_KEY => $session]);
    }

    public function test_empty_cart_shows_an_empty_state_and_a_shop_link(): void
    {
        $response = $this->get(route('cart.index'));

        $response->assertOk();
        $response->assertSee('Mon panier');
        $response->assertSee('Votre panier est vide');
        $response->assertSee('Découvrir la boutique');
        $response->assertSee(route('shop.index'), false);
        $response->assertDontSee('Valider la commande');
    }

    public function test_cart_page_lists_lines_with_totals_estimated_shipping_and_reserved_promo_code(): void
    {
        $response = $this->withCart([
            'creme-eclat-visage' => 1,
            'savon-karite' => 1,
        ])->get(route('cart.index'));

        $response->assertOk();

        // Lignes (maquette 04)
        $response->assertSee('Crème éclat visage');
        $response->assertSee('Savon karité');
        $response->assertSee('Beauté');
        $response->assertSee('12 000 FCFA');
        $response->assertSee('3 500 FCFA');

        // Totaux : 12 000 + 3 500 = 15 500 ; Porto-Novo 1 000 → 16 500.
        $response->assertSee('(2)');
        $response->assertSee('Sous-total (2 articles)');
        $response->assertSee('15 500 FCFA');
        $response->assertSee('1 000 FCFA');
        $response->assertSee('16 500 FCFA');
        $response->assertSee('Porto-Novo');

        // Barre livraison offerte : il reste 9 500 FCFA pour atteindre 25 000.
        $response->assertSee('livraison offerte');
        $response->assertSee('9 500 FCFA');
        $response->assertSee('role="progressbar"', false);

        // Aucun champ de code promo tant que l'offre n'est pas active (V2) :
        // la cliente ne doit pas voir un encadré désactivé.
        $response->assertDontSee('Code promo');
        $response->assertDontSee('Bientôt disponible');

        // Actions
        $response->assertSee('Commander');
        $response->assertSee('Continuer mes achats');
        $response->assertSee(route('checkout.index'), false);
        $response->assertSee(route('cart.update', $this->product('creme-eclat-visage')->id), false);
        $response->assertSee(route('cart.remove', $this->product('creme-eclat-visage')->id), false);
    }

    public function test_shipping_estimate_follows_the_selected_zone(): void
    {
        $cotonou = $this->zone('Cotonou');

        $response = $this->withCart([
            'creme-eclat-visage' => 1,
            'savon-karite' => 1,
        ])->get(route('cart.index', ['zone' => $cotonou->id]));

        $response->assertOk();
        $response->assertSee('1 500 FCFA');
        $response->assertSee('17 000 FCFA');
        $response->assertSee('selected', false);
    }

    public function test_shipping_is_free_from_the_threshold(): void
    {
        // 2 × 12 000 + 3 500 = 27 500 ≥ 25 000.
        $response = $this->withCart([
            'creme-eclat-visage' => 2,
            'savon-karite' => 1,
        ])->get(route('cart.index'));

        $response->assertOk();
        $response->assertSee('Livraison offerte débloquée');
        $response->assertSee('Offerte');
        $response->assertSee('27 500 FCFA');
        $response->assertSee('aria-valuenow="100"', false);
    }

    public function test_quantity_can_be_updated_and_is_capped_at_stock(): void
    {
        // Ventilateur : stock 4.
        $product = $this->product('ventilateur-rechargeable');
        $url = route('cart.index');

        $this->withSession([Cart::SESSION_KEY => [$product->id => 1]])
            ->from($url)
            ->patch(route('cart.update', $product->id), ['quantity' => 10])
            ->assertRedirect($url)
            ->assertSessionHas('warning');

        $this->assertSame([$product->id => 4], session(Cart::SESSION_KEY));

        $this->withSession([Cart::SESSION_KEY => [$product->id => 4]])
            ->from($url)
            ->patch(route('cart.update', $product->id), ['quantity' => 2])
            ->assertRedirect($url)
            ->assertSessionMissing('warning');

        $this->assertSame([$product->id => 2], session(Cart::SESSION_KEY));

        // Quantité 0 : le produit est retiré.
        $this->withSession([Cart::SESSION_KEY => [$product->id => 2]])
            ->from($url)
            ->patch(route('cart.update', $product->id), ['quantity' => 0])
            ->assertRedirect($url)
            ->assertSessionHas('info');

        $this->assertArrayNotHasKey($product->id, Cart::raw());
    }

    public function test_quantity_update_requires_a_valid_quantity_and_an_existing_line(): void
    {
        $product = $this->product('savon-karite');

        $this->withSession([Cart::SESSION_KEY => [$product->id => 1]])
            ->patch(route('cart.update', $product->id), ['quantity' => -3])
            ->assertSessionHasErrors('quantity');

        $this->withSession([Cart::SESSION_KEY => [$product->id => 1]])
            ->patch(route('cart.update', $product->id), ['quantity' => 'deux'])
            ->assertSessionHasErrors('quantity');

        // Produit absent du panier : rien n'est ajouté.
        $this->withSession([Cart::SESSION_KEY => []])
            ->from(route('cart.index'))
            ->patch(route('cart.update', $product->id), ['quantity' => 2])
            ->assertSessionHas('warning');

        $this->assertSame([], Cart::raw());
    }

    public function test_removing_a_line_can_be_undone(): void
    {
        $creme = $this->product('creme-eclat-visage');
        $savon = $this->product('savon-karite');
        $url = route('cart.index');

        $this->withSession([Cart::SESSION_KEY => [$creme->id => 2, $savon->id => 1]])
            ->from($url)
            ->delete(route('cart.remove', $creme->id))
            ->assertRedirect($url)
            ->assertSessionHas('success', '« Crème éclat visage » a été retiré de votre panier.')
            ->assertSessionHas('cart_undo', [
                'product_id' => $creme->id,
                'quantity' => 2,
                'name' => 'Crème éclat visage',
            ]);

        $this->assertSame([$savon->id => 1], session(Cart::SESSION_KEY));

        $undo = session('cart_undo');
        $this->assertIsArray($undo);

        // La page panier propose d'annuler la suppression.
        $page = $this->withSession([
            Cart::SESSION_KEY => [$savon->id => 1],
            'cart_undo' => $undo,
        ])->get($url);

        $page->assertOk();
        $page->assertSee('Annuler la suppression');
        $page->assertSee(route('cart.restore'), false);

        $this->withSession([
            Cart::SESSION_KEY => [$savon->id => 1],
            'cart_undo' => $undo,
        ])
            ->post(route('cart.restore'))
            ->assertRedirect($url)
            ->assertSessionHas('success', '« Crème éclat visage » a été remis dans votre panier.');

        $this->assertSame([$savon->id => 1, $creme->id => 2], Cart::raw());
    }

    public function test_undo_without_pending_removal_shows_a_message(): void
    {
        $this->post(route('cart.restore'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('info');
    }

    public function test_emptying_the_cart_clears_the_checkout_session(): void
    {
        $product = $this->product('savon-karite');

        $this->withSession([
            Cart::SESSION_KEY => [$product->id => 1],
            CheckoutController::SESSION_KEY => ['name' => 'Adjoa Sossou', 'phone' => '0197000000', 'mode' => 'delivery'],
        ])
            ->delete(route('cart.remove', $product->id));

        $this->assertArrayNotHasKey(CheckoutController::SESSION_KEY, session()->all());
        $this->assertSame([], Cart::raw());
    }

    public function test_cart_suggests_products_not_already_in_the_cart(): void
    {
        $response = $this->withCart(['savon-karite' => 1])->get(route('cart.index'));

        $response->assertOk();
        $response->assertSee('Vous aimerez aussi');
        $response->assertSee('Crème éclat visage');

        $suggested = $response->viewData('suggestions')->pluck('name')->all();
        $this->assertNotContains('Savon karité', $suggested);
        $this->assertContains('Crème éclat visage', $suggested);
    }

    public function test_quantity_validation_errors_are_displayed_on_the_cart_page(): void
    {
        $product = $this->product('savon-karite');

        $this->withSession([Cart::SESSION_KEY => [$product->id => 1]])
            ->from(route('cart.index'))
            ->patch(route('cart.update', $product->id), ['quantity' => 'deux'])
            ->assertSessionHasErrors('quantity');

        // Les erreurs flash sont affichées au retour sur la page panier.
        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('La quantité doit être un nombre entier.');
    }

    public function test_hidden_products_are_listed_without_a_link_to_their_page(): void
    {
        $creme = $this->product('creme-eclat-visage');
        $creme->update(['is_visible' => false]);

        $response = $this->withSession([Cart::SESSION_KEY => [$creme->id => 1]])->get(route('cart.index'));

        $response->assertOk();
        $response->assertSee('Crème éclat visage');
        $response->assertDontSee(route('product.show', $creme), false);
    }

    public function test_unavailable_products_stay_listed_but_are_excluded_from_the_total(): void
    {
        $creme = $this->product('creme-eclat-visage');
        $savon = $this->product('savon-karite');

        // Le produit est masqué après ajout au panier.
        $creme->update(['is_visible' => false]);

        $response = $this->withSession([
            Cart::SESSION_KEY => [$creme->id => 1, $savon->id => 1],
        ])->get(route('cart.index'));

        $response->assertOk();
        $response->assertSee('Crème éclat visage');
        $response->assertSee('plus disponible');
        $response->assertSee('Plus disponible — à retirer');
        // Seul le savon compte : 3 500 + 1 000 = 4 500.
        $response->assertSee('Sous-total (1 article)');
        $response->assertSee('3 500 FCFA');
        $response->assertSee('4 500 FCFA');
        $response->assertDontSee('16 500 FCFA');
    }
}
