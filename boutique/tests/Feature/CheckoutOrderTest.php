<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\StockMoveType;
use App\Enums\UserRole;
use App\Http\Controllers\Client\CheckoutController;
use App\Mail\NewOrderMail;
use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMove;
use App\Models\User;
use App\Models\Zone;
use App\Support\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CheckoutOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Mail::fake();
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
     * Session prête pour l'étape paiement : crème 12 000 + savon 3 500 = 15 500.
     *
     * @param  array<string, mixed>  $cartOverrides  slug => quantité
     * @param  array<string, mixed>  $checkoutOverrides
     * @return array<string, mixed>
     */
    private function checkoutSession(array $cartOverrides = [], array $checkoutOverrides = []): array
    {
        $cart = [
            'creme-eclat-visage' => 1,
            'savon-karite' => 1,
        ];

        foreach ($cartOverrides as $slug => $quantity) {
            $cart[$slug] = $quantity;
        }

        $cartSession = [];

        foreach ($cart as $slug => $quantity) {
            if ($quantity <= 0) {
                continue;
            }

            $cartSession[$this->product($slug)->id] = $quantity;
        }

        return [
            Cart::SESSION_KEY => $cartSession,
            CheckoutController::SESSION_KEY => array_merge([
                'name' => 'Adjoa Sossou',
                'phone' => '0197000000',
                'email' => 'adjoa@example.bj',
                'mode' => 'delivery',
                'zone_id' => $this->zone('Porto-Novo')->id,
                'address' => 'Quartier Djègan-Kpèvi, rue de l\'église',
                'landmark' => 'En face de la pharmacie',
                'notes' => null,
            ], $checkoutOverrides),
        ];
    }

    public function test_payment_confirmation_creates_the_order_and_opens_the_confirmation(): void
    {
        $creme = $this->product('creme-eclat-visage');
        $savon = $this->product('savon-karite');
        $cremeStock = $creme->stock;
        $savonStock = $savon->stock;

        $this->withSession($this->checkoutSession())
            ->post(route('checkout.confirm'), ['payment_method' => 'mtn_momo'])
            ->assertRedirect(route('checkout.confirmation'))
            ->assertSessionHas('success');

        $order = Order::query()->with('items')->sole();

        // Référence du jour et statuts initiaux.
        $this->assertMatchesRegularExpression('/^CMD-\d{8}-0001$/', $order->reference);
        $this->assertSame('nouvelle', $order->status->value);
        $this->assertSame(PaymentStatus::EnAttente, $order->payment_status);
        $this->assertSame('mtn_momo', $order->payment_method->value);
        $this->assertNull($order->user_id);

        // Cliente et livraison.
        $this->assertSame('Adjoa Sossou', $order->customer_name);
        $this->assertSame('0197000000', $order->phone);
        $this->assertSame('adjoa@example.bj', $order->email);
        $this->assertSame('delivery', $order->mode->value);
        $this->assertSame($this->zone('Porto-Novo')->id, $order->zone_id);
        $this->assertSame('Quartier Djègan-Kpèvi, rue de l\'église', $order->address);
        $this->assertSame('En face de la pharmacie', $order->landmark);

        // Montants : 15 500 + 1 000 (Porto-Novo) = 16 500.
        $this->assertSame(15500, $order->subtotal);
        $this->assertSame(1000, $order->delivery_fee);
        $this->assertSame(16500, $order->total);

        // Lignes avec prix figés.
        $this->assertCount(2, $order->items);
        $cremeItem = $order->items->firstWhere('product_id', $creme->id);
        $this->assertSame('Crème éclat visage', $cremeItem->product_name);
        $this->assertSame(12000, $cremeItem->unit_price);
        $this->assertSame(1, $cremeItem->qty);
        $this->assertSame(12000, $cremeItem->line_total);

        // Stock décrémenté + mouvements de stock.
        $this->assertSame($cremeStock - 1, $creme->refresh()->stock);
        $this->assertSame($savonStock - 1, $savon->refresh()->stock);
        $this->assertDatabaseCount('stock_moves', 2);
        $move = StockMove::query()->where('product_id', $creme->id)->sole();
        $this->assertSame(-1, $move->qty);
        $this->assertSame(StockMoveType::SortieCommande, $move->type);
        $this->assertSame($order->id, $move->ref_order_id);

        // Historique initial.
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'from_status' => null,
            'to_status' => 'nouvelle',
        ]);

        // Panier et session de commande consommés.
        $this->assertSame([], Cart::raw());
        $this->assertArrayNotHasKey(CheckoutController::SESSION_KEY, session()->all());
        $this->assertSame($order->id, session(CheckoutController::LAST_ORDER_KEY));

        // Emails magasin + cliente.
        Mail::assertSent(NewOrderMail::class, fn (NewOrderMail $mail) => $mail->hasTo('contact@mixora.bj'));
        Mail::assertSent(OrderConfirmationMail::class, fn (OrderConfirmationMail $mail) => $mail->hasTo('adjoa@example.bj'));

        // Page de confirmation (maquette 07).
        $confirmation = $this->get(route('checkout.confirmation'));

        $confirmation->assertOk();
        $confirmation->assertSee('Merci Adjoa ! Commande enregistrée');
        $confirmation->assertSee($order->reference);
        $confirmation->assertSee('MTN MoMo');
        $confirmation->assertSee('16 500 FCFA');
        $confirmation->assertSee('Livraison - Porto-Novo');
        $confirmation->assertSee('Confirmer le paiement sur WhatsApp');
        $confirmation->assertSee('wa.me/22990000000', false);
        $confirmation->assertSee(rawurlencode($order->reference), false);
        $confirmation->assertSee(route('orders.track', ['reference' => $order->reference]), false);
        $confirmation->assertSee('Retour à la boutique');
        $confirmation->assertSee('Un email de confirmation vous a été envoyé à adjoa@example.bj');
    }

    public function test_order_prices_are_frozen_at_creation(): void
    {
        $creme = $this->product('creme-eclat-visage');

        $this->withSession($this->checkoutSession())
            ->post(route('checkout.confirm'), ['payment_method' => 'mtn_momo']);

        $creme->update(['price' => 99999]);

        $item = Order::query()->sole()->items()->where('product_id', $creme->id)->sole();
        $this->assertSame(12000, $item->unit_price);
        $this->assertSame(12000, $item->line_total);
    }

    public function test_reference_sequence_increments_per_day(): void
    {
        $this->withSession($this->checkoutSession())
            ->post(route('checkout.confirm'), ['payment_method' => 'mtn_momo'])
            ->assertRedirect(route('checkout.confirmation'));

        $this->withSession($this->checkoutSession())
            ->post(route('checkout.confirm'), ['payment_method' => 'mtn_momo'])
            ->assertRedirect(route('checkout.confirmation'));

        $references = Order::query()->orderBy('id')->pluck('reference')->all();

        $this->assertMatchesRegularExpression('/^CMD-\d{8}-0001$/', $references[0]);
        $this->assertMatchesRegularExpression('/^CMD-\d{8}-0002$/', $references[1]);
        $this->assertSame(substr($references[0], 0, -4), substr($references[1], 0, -4));
    }

    public function test_free_shipping_and_pickup_do_not_charge_delivery(): void
    {
        // 2 × 12 000 + 3 500 = 27 500 ≥ 25 000 : livraison offerte.
        $this->withSession($this->checkoutSession(['creme-eclat-visage' => 2]))
            ->post(route('checkout.confirm'), ['payment_method' => 'mtn_momo']);

        $this->assertSame(0, Order::query()->sole()->delivery_fee);

        // Retrait magasin : pas de zone, pas de frais.
        $this->withSession($this->checkoutSession([], [
            'mode' => 'pickup',
            'zone_id' => null,
            'address' => null,
            'landmark' => null,
        ]))
            ->post(route('checkout.confirm'), ['payment_method' => 'in_store']);

        $pickup = Order::query()->orderByDesc('id')->firstOrFail();
        $this->assertSame('pickup', $pickup->mode->value);
        $this->assertNull($pickup->zone_id);
        $this->assertSame(0, $pickup->delivery_fee);
        $this->assertSame(15500, $pickup->total);
    }

    public function test_quantity_is_adjusted_when_stock_dropped_since_the_cart(): void
    {
        // Ventilateur : 3 demandés, puis stock ramené à 1 avant la validation.
        $ventilo = $this->product('ventilateur-rechargeable');
        $session = [
            Cart::SESSION_KEY => [$ventilo->id => 3],
            CheckoutController::SESSION_KEY => [
                'name' => 'Adjoa Sossou',
                'phone' => '0197000000',
                'email' => null,
                'mode' => 'delivery',
                'zone_id' => $this->zone('Porto-Novo')->id,
                'address' => 'Quartier Djègan-Kpèvi',
                'landmark' => 'En face de la pharmacie',
                'notes' => null,
            ],
        ];

        $ventilo->update(['stock' => 1]);

        $this->withSession($session)
            ->post(route('checkout.confirm'), ['payment_method' => 'mtn_momo'])
            ->assertRedirect(route('checkout.confirmation'))
            ->assertSessionHas('warning');

        $order = Order::query()->with('items')->sole();
        $this->assertSame(1, $order->items->first()->qty);
        $this->assertSame(0, $ventilo->refresh()->stock);
        $this->assertSame(1000, $order->delivery_fee);
        $this->assertSame($order->items->first()->line_total + 1000, $order->total);
    }

    public function test_out_of_stock_lines_are_skipped_with_a_message(): void
    {
        // Baume à lèvres : stock 0.
        $this->withSession($this->checkoutSession(['baume-a-levres' => 1]))
            ->post(route('checkout.confirm'), ['payment_method' => 'mtn_momo'])
            ->assertRedirect(route('checkout.confirmation'))
            ->assertSessionHas('warning');

        $order = Order::query()->with('items')->sole();
        $this->assertCount(2, $order->items);
        $this->assertNull($order->items->firstWhere('product_name', 'Baume à lèvres'));
        $this->assertSame(16500, $order->total);
    }

    public function test_no_order_is_created_when_nothing_in_the_cart_is_available(): void
    {
        $baume = $this->product('baume-a-levres');

        $session = [
            Cart::SESSION_KEY => [$baume->id => 1],
            CheckoutController::SESSION_KEY => [
                'name' => 'Adjoa Sossou',
                'phone' => '0197000000',
                'email' => null,
                'mode' => 'delivery',
                'zone_id' => $this->zone('Porto-Novo')->id,
                'address' => 'Quartier Djègan-Kpèvi',
                'landmark' => 'En face de la pharmacie',
                'notes' => null,
            ],
        ];

        $this->withSession($session)
            ->post(route('checkout.confirm'), ['payment_method' => 'mtn_momo'])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('warning', 'Aucun produit de votre panier n\'est disponible pour le moment. Retirez les articles indisponibles avant de commander.');

        $this->assertDatabaseCount('orders', 0);
        // Le panier n'est pas vidé : la cliente peut retirer la ligne indisponible.
        $this->assertSame([$baume->id => 1], Cart::raw());
    }

    public function test_payment_method_must_be_active_to_create_the_order(): void
    {
        $this->withSession($this->checkoutSession())
            ->post(route('checkout.confirm'), ['payment_method' => 'paypal'])
            ->assertSessionHasErrors('payment_method');

        $this->assertDatabaseCount('orders', 0);
        Mail::assertNothingSent();
    }

    public function test_double_submission_does_not_create_two_orders(): void
    {
        $session = $this->checkoutSession();

        $this->withSession($session)
            ->post(route('checkout.confirm'), ['payment_method' => 'mtn_momo'])
            ->assertRedirect(route('checkout.confirmation'));

        // Le panier a été vidé : une seconde validation ramène au panier.
        $this->post(route('checkout.confirm'), ['payment_method' => 'mtn_momo'])
            ->assertRedirect(route('cart.index'));

        $this->assertDatabaseCount('orders', 1);
        $this->assertCount(1, Mail::sent(NewOrderMail::class));
    }

    public function test_order_is_confirmed_even_if_email_transport_fails(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP indisponible'));

        $this->withSession($this->checkoutSession())
            ->post(route('checkout.confirm'), ['payment_method' => 'mtn_momo'])
            ->assertRedirect(route('checkout.confirmation'))
            ->assertSessionHas('success')
            ->assertSessionHas('warning', 'Votre commande est bien enregistrée, mais l\'email de confirmation n\'a pas pu être envoyé : notez précieusement votre référence.');

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame([], Cart::raw());
    }

    public function test_logged_in_customer_is_attached_to_the_order(): void
    {
        $user = User::factory()->create(['role' => UserRole::Client->value]);

        $this->actingAs($user)
            ->withSession($this->checkoutSession())
            ->post(route('checkout.confirm'), ['payment_method' => 'mtn_momo']);

        $this->assertSame($user->id, Order::query()->sole()->user_id);
    }

    public function test_confirmation_requires_a_recent_order(): void
    {
        $this->get(route('checkout.confirmation'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('warning');
    }
}
