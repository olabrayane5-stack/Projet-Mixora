<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\StockMoveType;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMove;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCounterSaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function owner(): User
    {
        return User::query()->where('email', 'irene@mixora.bj')->firstOrFail();
    }

    private function product(string $slug): Product
    {
        return Product::query()->where('slug', $slug)->firstOrFail();
    }

    public function test_counter_sale_form_lists_in_stock_products_and_payment_methods(): void
    {
        $response = $this->actingAs($this->owner())->get(route('admin.sales.create'));

        $response->assertOk();
        $response->assertSee('Vente en magasin');
        // Produits passés au composant Alpine (JSON échappé dans l'attribut).
        $response->assertSee('counterSale(', false);
        $response->assertSee('Savon karit', false);
        // Produit épuisé : absent de la vente au comptoir.
        $response->assertDontSee('Baume', false);
        // Moyens actifs au comptoir : pas de paiement à la livraison.
        $response->assertSee('MTN MoMo');
        $response->assertSee('Celtis Money');
        $response->assertSee('En magasin');
        $response->assertDontSee('À la livraison');
    }

    public function test_counter_sale_creates_an_order_and_decrements_stock(): void
    {
        $savon = $this->product('savon-karite');
        $creme = $this->product('creme-eclat-visage');
        $savonStock = $savon->stock;
        $cremeStock = $creme->stock;

        $response = $this->actingAs($this->owner())->post(route('admin.sales.store'), [
            'items' => [
                ['product_id' => $savon->id, 'qty' => 2],
                ['product_id' => $creme->id, 'qty' => 1],
            ],
            'customer_name' => 'Awa Bio',
            'phone' => '01 97 00 00 00',
            'payment_method' => 'in_store',
            'handover' => 'now',
        ]);

        $order = Order::query()->sole();

        $response->assertRedirect(route('admin.orders.show', $order));
        $response->assertSessionHas('success');

        $this->assertSame('counter', $order->channel);
        $this->assertSame('pickup', $order->mode->value);
        $this->assertSame(OrderStatus::Livree, $order->status);
        $this->assertSame(PaymentStatus::Recu, $order->payment_status);
        $this->assertSame('Awa Bio', $order->customer_name);
        $this->assertSame('0197000000', $order->phone);
        $this->assertSame(19000, $order->total);
        $this->assertCount(2, $order->items);

        // Stock décrémenté et tracé.
        $this->assertSame($savonStock - 2, $savon->refresh()->stock);
        $this->assertSame($cremeStock - 1, $creme->refresh()->stock);
        $this->assertSame(2, StockMove::query()->count());
        $this->assertSame(StockMoveType::SortieCommande, StockMove::query()->first()->type);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'to_status' => OrderStatus::Livree->value,
        ]);

        // Reçu imprimable.
        $this->actingAs($this->owner())
            ->get(route('admin.orders.receipt', $order))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_counter_sale_defaults_for_anonymous_customer(): void
    {
        $savon = $this->product('savon-karite');

        $this->actingAs($this->owner())->post(route('admin.sales.store'), [
            'items' => [['product_id' => $savon->id, 'qty' => 1]],
            'payment_method' => 'mtn_momo',
            'handover' => 'now',
        ])->assertRedirect();

        $order = Order::query()->sole();
        $this->assertSame('Client magasin', $order->customer_name);
        $this->assertNull($order->phone);
    }

    public function test_counter_sale_refuses_insufficient_stock(): void
    {
        $savon = $this->product('savon-karite');
        $stock = $savon->stock;

        $this->actingAs($this->owner())
            ->from(route('admin.sales.create'))
            ->post(route('admin.sales.store'), [
                'items' => [['product_id' => $savon->id, 'qty' => $stock + 1]],
                'payment_method' => 'in_store',
                'handover' => 'now',
            ])
            ->assertRedirect(route('admin.sales.create'))
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame($stock, $savon->refresh()->stock);
    }

    public function test_counter_sale_is_validated(): void
    {
        $savon = $this->product('savon-karite');

        $this->actingAs($this->owner())
            ->post(route('admin.sales.store'), [])
            ->assertSessionHasErrors(['items', 'payment_method', 'handover']);

        // Le paiement à la livraison n'a pas de sens au comptoir.
        $this->actingAs($this->owner())
            ->post(route('admin.sales.store'), [
                'items' => [['product_id' => $savon->id, 'qty' => 1]],
                'payment_method' => 'cash_on_delivery',
                'handover' => 'now',
            ])
            ->assertSessionHasErrors('payment_method');

        $this->actingAs($this->owner())
            ->post(route('admin.sales.store'), [
                'items' => [['product_id' => $savon->id, 'qty' => 0]],
                'payment_method' => 'in_store',
                'handover' => 'now',
            ])
            ->assertSessionHasErrors('items.0.qty');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_deferred_pickup_stays_ready_until_the_customer_comes_back(): void
    {
        $savon = $this->product('savon-karite');

        $this->actingAs($this->owner())->post(route('admin.sales.store'), [
            'items' => [['product_id' => $savon->id, 'qty' => 1]],
            'customer_name' => 'Awa Bio',
            'phone' => '0197000000',
            'payment_method' => 'in_store',
            'handover' => 'deferred_unpaid',
        ])->assertSessionHas('success');

        $order = Order::query()->sole();

        // Marchandise non remise : la commande reste « Prête », paiement en attente.
        $this->assertSame(OrderStatus::Pret, $order->status);
        $this->assertSame(PaymentStatus::EnAttente, $order->payment_status);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'to_status' => OrderStatus::Pret->value,
        ]);

        // Au retour du client avec le reçu : vérification (nom, téléphone) puis remise.
        $this->actingAs($this->owner())
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Retrait en cours')
            ->assertSee('Awa Bio');

        // Tant que le paiement au retrait n'est pas encaissé, la remise est bloquée.
        $this->actingAs($this->owner())
            ->post(route('admin.orders.status', $order), ['status' => 'livree', 'note' => 'Remis contre le reçu'])
            ->assertSessionHas('error');

        // La cliente règle au retrait : la vendeuse marque le paiement « Reçu »,
        // puis seulement remet la marchandise (« Livrée / retirée »).
        $this->actingAs($this->owner())
            ->post(route('admin.orders.payment', $order), ['payment_status' => 'recu'])
            ->assertSessionHas('success');

        $this->actingAs($this->owner())
            ->post(route('admin.orders.status', $order), ['status' => 'livree', 'note' => 'Remis contre le reçu'])
            ->assertSessionHas('success');

        $this->assertSame(OrderStatus::Livree, $order->refresh()->status);
        // Le reçu resservirait : la commande est désormais livrée, le magasin le voit.
        $this->actingAs($this->owner())
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Livrée / retirée')
            ->assertDontSee('Retrait en cours');
    }

    public function test_reader_cannot_make_a_counter_sale(): void
    {
        $reader = User::query()->create([
            'name' => 'Lecteur Test',
            'email' => 'lecteur@mixora.bj',
            'password' => 'Mixora2026!',
            'role' => UserRole::Lecteur,
            'is_active' => true,
        ]);

        $savon = $this->product('savon-karite');

        $this->actingAs($reader)->get(route('admin.sales.create'))->assertForbidden();
        $this->actingAs($reader)->post(route('admin.sales.store'), [
            'items' => [['product_id' => $savon->id, 'qty' => 1]],
            'payment_method' => 'in_store',
        ])->assertForbidden();
    }
}
