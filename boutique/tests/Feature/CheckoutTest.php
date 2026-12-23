<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Client\CheckoutController;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Zone;
use App\Support\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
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
     * Panier : crème 12 000 × 1 + savon 3 500 × 1 = 15 500.
     *
     * @return array<string, int>
     */
    private function cartSession(): array
    {
        return [
            Cart::SESSION_KEY => [
                $this->product('creme-eclat-visage')->id => 1,
                $this->product('savon-karite')->id => 1,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function infoPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Adjoa Sossou',
            'phone' => '01 97 00 00 00',
            'email' => 'Adjoa@Example.bj',
            'mode' => 'delivery',
            'zone_id' => $this->zone('Porto-Novo')->id,
            'address' => 'Quartier Djègan-Kpèvi, rue de l\'église',
            'landmark' => 'En face de la pharmacie',
            'notes' => 'Appeler à l\'arrivée',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function checkoutSession(array $overrides = []): array
    {
        return array_merge([
            Cart::SESSION_KEY => $this->cartSession()[Cart::SESSION_KEY],
            CheckoutController::SESSION_KEY => [
                'name' => 'Adjoa Sossou',
                'phone' => '0197000000',
                'email' => 'adjoa@example.bj',
                'mode' => 'delivery',
                'zone_id' => $this->zone('Porto-Novo')->id,
                'address' => 'Quartier Djègan-Kpèvi, rue de l\'église',
                'landmark' => 'En face de la pharmacie',
                'notes' => null,
            ],
        ], $overrides);
    }

    public function test_empty_cart_cannot_open_the_checkout(): void
    {
        $this->get(route('checkout.index'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('warning', 'Votre panier est vide.');

        $this->get(route('checkout.payment'))->assertRedirect(route('cart.index'));
        $this->get(route('checkout.review'))->assertRedirect(route('cart.index'));

        $this->post(route('checkout.info'), $this->infoPayload())->assertRedirect(route('cart.index'));
        $this->post(route('checkout.confirm'), ['payment_method' => 'mtn_momo'])->assertRedirect(route('cart.index'));
    }

    public function test_cart_with_only_unavailable_products_is_considered_empty_for_checkout(): void
    {
        $creme = $this->product('creme-eclat-visage');
        $creme->update(['stock' => 0]);

        $this->withSession([Cart::SESSION_KEY => [$creme->id => 1]])
            ->get(route('checkout.index'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('warning', 'Votre panier est vide.');
    }

    public function test_step_one_shows_the_form_stepper_and_summary(): void
    {
        $response = $this->withSession($this->cartSession())->get(route('checkout.index'));

        $response->assertOk();
        $response->assertSee('Commander');
        $response->assertSee('1. Infos');
        $response->assertSee('2. Paiement');
        $response->assertSee('3. Fin');
        $response->assertSee('Vos informations');
        $response->assertSee('Nom complet');
        $response->assertSee('Téléphone / WhatsApp');
        $response->assertSee('+229');
        $response->assertSee('Mode de réception');
        $response->assertSee('Livraison');
        $response->assertSee('Retrait magasin');
        $response->assertSee('Ville / zone de livraison');
        $response->assertSee('Quartier, adresse');
        $response->assertSee('Repère pour le livreur');
        $response->assertSee('Notes pour le livreur');
        $response->assertSee('Porto-Novo — 1 000 FCFA');
        $response->assertSee('Continuer vers le paiement');
        $response->assertSee('Retrait magasin : MIXORA');
        $response->assertSee(route('checkout.info'), false);

        // Récap sans zone choisie : sous-total seulement.
        $response->assertSee('Sous-total (2 articles)');
        $response->assertSee('15 500 FCFA');
        $response->assertSee(route('cart.index'), false);
    }

    public function test_step_one_prefills_from_the_session_when_coming_back(): void
    {
        $response = $this->withSession($this->checkoutSession())->get(route('checkout.index'));

        $response->assertOk();
        $response->assertSee('Adjoa Sossou');
        $response->assertSee('Quartier Djègan-Kpèvi, rue de l\'église');
        $response->assertSee('En face de la pharmacie');
        // Zone Porto-Novo présélectionnée : 1 000 FCFA de livraison → 16 500 FCFA.
        $response->assertSee('1 000 FCFA');
        $response->assertSee('16 500 FCFA');
    }

    public function test_step_one_requires_customer_information_and_delivery_details(): void
    {
        $this->withSession($this->cartSession())
            ->from(route('checkout.index'))
            ->post(route('checkout.info'), [])
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHasErrors(['name', 'phone', 'mode']);

        $this->withSession($this->cartSession())
            ->from(route('checkout.index'))
            ->post(route('checkout.info'), [
                'name' => 'A',
                'phone' => '123',
                'email' => 'pas-un-email',
                'mode' => 'delivery',
                'zone_id' => 999999,
            ])
            ->assertSessionHasErrors(['name', 'phone', 'email', 'zone_id', 'address', 'landmark']);

        $this->assertArrayNotHasKey(CheckoutController::SESSION_KEY, session()->all());
    }

    public function test_delivery_information_is_validated_and_stored_in_session(): void
    {
        $this->withSession($this->cartSession())
            ->post(route('checkout.info'), $this->infoPayload())
            ->assertRedirect(route('checkout.payment'))
            ->assertSessionHasNoErrors();

        $checkout = session(CheckoutController::SESSION_KEY);

        $this->assertSame('Adjoa Sossou', $checkout['name']);
        $this->assertSame('0197000000', $checkout['phone']);
        $this->assertSame('adjoa@example.bj', $checkout['email']);
        $this->assertSame('delivery', $checkout['mode']);
        $this->assertSame($this->zone('Porto-Novo')->id, $checkout['zone_id']);
        $this->assertSame('Quartier Djègan-Kpèvi, rue de l\'église', $checkout['address']);
        $this->assertSame('En face de la pharmacie', $checkout['landmark']);
        $this->assertSame('Appeler à l\'arrivée', $checkout['notes']);
    }

    public function test_phone_numbers_are_normalised(): void
    {
        foreach (['+229 01 97 00 00 00', '2290197000000', '002290197000000', '0197000000'] as $raw) {
            $this->withSession($this->cartSession())
                ->post(route('checkout.info'), $this->infoPayload(['phone' => $raw]))
                ->assertRedirect(route('checkout.payment'));

            $this->assertSame('0197000000', session(CheckoutController::SESSION_KEY)['phone'], $raw);
        }
    }

    public function test_pickup_mode_ignores_zone_address_and_landmark(): void
    {
        $this->withSession($this->cartSession())
            ->post(route('checkout.info'), [
                'name' => 'Adjoa Sossou',
                'phone' => '97 00 00 00',
                'email' => '',
                'mode' => 'pickup',
                'zone_id' => '',
                'address' => '',
                'landmark' => '',
                'notes' => '',
            ])
            ->assertRedirect(route('checkout.payment'))
            ->assertSessionHasNoErrors();

        $checkout = session(CheckoutController::SESSION_KEY);

        $this->assertSame('pickup', $checkout['mode']);
        $this->assertNull($checkout['zone_id']);
        $this->assertNull($checkout['address']);
        $this->assertNull($checkout['landmark']);
        $this->assertNull($checkout['email']);
        $this->assertNull($checkout['notes']);
        $this->assertSame('97000000', $checkout['phone']);
    }

    public function test_payment_step_requires_the_information_step(): void
    {
        $this->withSession($this->cartSession())
            ->get(route('checkout.payment'))
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHas('warning');
    }

    public function test_payment_step_for_delivery_lists_only_active_delivery_methods(): void
    {
        $response = $this->withSession($this->checkoutSession())->get(route('checkout.payment'));

        $response->assertOk();
        $response->assertSee('2. Paiement');
        $response->assertSee('Moyen de paiement');
        $response->assertSee('MTN MoMo');
        $response->assertSee('Celtis Money');
        $response->assertSee('À la livraison (espèces)');
        // PayPal inactif par défaut, paiement en magasin réservé au retrait.
        $response->assertDontSee('PayPal');
        $response->assertDontSee('Paiement en magasin');
        // Note maquette 06 + récap 15 500 + 1 000 = 16 500.
        $response->assertSee('Après validation, un bouton WhatsApp permet de confirmer le paiement avec le magasin.');
        $response->assertSee('Livraison — Porto-Novo');
        $response->assertSee('1 000 FCFA');
        $response->assertSee('16 500 FCFA');
        $response->assertSee('Valider la commande');
        $response->assertSee(route('checkout.confirm'), false);
        $response->assertSee('Adjoa Sossou');
        $response->assertSee('+229 01 97 00 00 00');
    }

    public function test_payment_step_for_pickup_proposes_in_store_payment_and_free_pickup(): void
    {
        $session = $this->checkoutSession();
        $session[CheckoutController::SESSION_KEY]['mode'] = 'pickup';
        $session[CheckoutController::SESSION_KEY]['zone_id'] = null;
        $session[CheckoutController::SESSION_KEY]['address'] = null;
        $session[CheckoutController::SESSION_KEY]['landmark'] = null;

        $response = $this->withSession($session)->get(route('checkout.payment'));

        $response->assertOk();
        $response->assertSee('MTN MoMo');
        $response->assertSee('Celtis Money');
        $response->assertSee('Paiement en magasin');
        $response->assertDontSee('À la livraison (espèces)');
        $response->assertDontSee('PayPal');
        $response->assertSee('Retrait en magasin');
        $response->assertSee('Gratuit');
        $response->assertSee('15 500 FCFA');
    }

    public function test_paypal_is_proposed_only_when_activated_in_settings(): void
    {
        Setting::set('payment_methods', [
            PaymentMethod::MtnMomo->value,
            PaymentMethod::Paypal->value,
            PaymentMethod::InStore->value,
        ]);

        $delivery = $this->withSession($this->checkoutSession())->get(route('checkout.payment'));
        $delivery->assertOk();
        $delivery->assertSee('MTN MoMo');
        $delivery->assertSee('PayPal');
        $delivery->assertDontSee('Celtis Money');
        $delivery->assertDontSee('À la livraison (espèces)');
    }

    public function test_free_shipping_is_applied_on_the_payment_step(): void
    {
        $session = $this->checkoutSession();
        $session[Cart::SESSION_KEY][$this->product('creme-eclat-visage')->id] = 2;

        // 2 × 12 000 + 3 500 = 27 500 ≥ 25 000.
        $response = $this->withSession($session)->get(route('checkout.payment'));

        $response->assertOk();
        $response->assertSee('Offerte');
        $response->assertSee('27 500 FCFA');
        $response->assertDontSee('1 000 FCFA');
    }

    public function test_an_inactive_zone_sends_the_customer_back_to_step_one(): void
    {
        $session = $this->checkoutSession();
        $this->zone('Porto-Novo')->update(['is_active' => false]);

        $this->withSession($session)
            ->get(route('checkout.payment'))
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHas('warning');
    }

    public function test_payment_method_is_validated_against_active_and_allowed_methods(): void
    {
        $session = $this->checkoutSession();

        // Sans choix.
        $this->withSession($session)
            ->from(route('checkout.payment'))
            ->post(route('checkout.confirm'), [])
            ->assertSessionHasErrors('payment_method');

        // En magasin impossible en livraison.
        $this->withSession($session)
            ->from(route('checkout.payment'))
            ->post(route('checkout.confirm'), ['payment_method' => 'in_store'])
            ->assertSessionHasErrors('payment_method');

        // PayPal inactif.
        $this->withSession($session)
            ->from(route('checkout.payment'))
            ->post(route('checkout.confirm'), ['payment_method' => 'paypal'])
            ->assertSessionHasErrors('payment_method');

        // À la livraison impossible en retrait.
        $pickup = $this->checkoutSession();
        $pickup[CheckoutController::SESSION_KEY]['mode'] = 'pickup';
        $pickup[CheckoutController::SESSION_KEY]['zone_id'] = null;

        $this->withSession($pickup)
            ->from(route('checkout.payment'))
            ->post(route('checkout.confirm'), ['payment_method' => 'cash_on_delivery'])
            ->assertSessionHasErrors('payment_method');

        $this->assertArrayNotHasKey('payment_method', session(CheckoutController::SESSION_KEY));
    }

    public function test_confirming_the_payment_method_leads_to_the_whatsapp_review(): void
    {
        $session = $this->checkoutSession();

        $this->withSession($session)
            ->post(route('checkout.confirm'), ['payment_method' => 'mtn_momo'])
            ->assertRedirect(route('checkout.review'))
            ->assertSessionHasNoErrors();

        $this->assertSame('mtn_momo', session(CheckoutController::SESSION_KEY)['payment_method']);

        $review = $this->get(route('checkout.review'));

        $review->assertOk();
        $review->assertSee('Merci Adjoa !');
        $review->assertSee('Votre commande n\'est pas encore enregistrée', false);
        $review->assertSee('Confirmer ma commande sur WhatsApp');
        $review->assertSee('wa.me/22990000000', false);
        $review->assertSee('Bonjour%20MIXORA', false);
        $review->assertSee('MTN MoMo');
        $review->assertSee('Livraison — Porto-Novo');
        $review->assertSee('16 500 FCFA');
        $review->assertSee('Retour à la boutique');
        $review->assertSee(route('checkout.payment'), false);
        $review->assertSee(route('checkout.index'), false);
        // Aucune commande n'est encore enregistrée en base (J6).
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_review_requires_a_payment_method_and_keeps_the_customer_name(): void
    {
        $session = $this->checkoutSession();

        $this->withSession($session)
            ->get(route('checkout.review'))
            ->assertRedirect(route('checkout.payment'))
            ->assertSessionHas('warning');

        $pickup = $this->checkoutSession();
        $pickup[CheckoutController::SESSION_KEY]['mode'] = 'pickup';
        $pickup[CheckoutController::SESSION_KEY]['zone_id'] = null;

        $this->withSession($pickup)
            ->post(route('checkout.confirm'), ['payment_method' => 'in_store'])
            ->assertRedirect(route('checkout.review'));

        $this->get(route('checkout.review'))
            ->assertOk()
            ->assertSee('Retrait%20en%20magasin%20%28Porto-Novo%2C%20B%C3%A9nin%29', false)
            ->assertSee('En magasin')
            ->assertSee('Gratuit')
            ->assertSee('15 500 FCFA');
    }
}
