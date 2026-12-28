<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\StockMoveType;
use App\Enums\UserRole;
use App\Mail\OrderStatusMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Mail::fake();
    }

    private function owner(): User
    {
        return User::query()->where('email', 'irene@mixora.bj')->firstOrFail();
    }

    private function reader(): User
    {
        return User::query()->firstOrCreate(
            ['email' => 'lecteur@mixora.bj'],
            [
                'name' => 'Lecteur Test',
                'password' => 'Mixora2026!',
                'role' => UserRole::Lecteur,
                'is_active' => true,
            ]
        );
    }

    private function product(string $slug): Product
    {
        return Product::query()->where('slug', $slug)->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeOrder(array $attributes = [], ?Product $product = null, int $qty = 1): Order
    {
        $zone = Zone::query()->where('name', 'Porto-Novo')->firstOrFail();

        $order = Order::query()->create(array_merge([
            'reference' => 'CMD-20261223-0001',
            'customer_name' => 'Adjoa Sossou',
            'phone' => '0197000000',
            'email' => 'adjoa@example.bj',
            'mode' => 'delivery',
            'zone_id' => $zone->id,
            'address' => 'Quartier Djègan-Kpèvi',
            'landmark' => 'En face de la pharmacie',
            'notes' => 'Appeler à l\'arrivée',
            'subtotal' => 12000,
            'delivery_fee' => 1000,
            'total' => 13000,
            'payment_method' => 'mtn_momo',
            'payment_status' => PaymentStatus::EnAttente->value,
            'status' => OrderStatus::Nouvelle->value,
        ], $attributes));

        if ($product !== null) {
            $order->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'unit_price' => $product->price,
                'qty' => $qty,
                'line_total' => $product->price * $qty,
            ]);
        }

        $order->statusHistories()->create([
            'from_status' => null,
            'to_status' => $order->status->value,
            'note' => 'Commande créée depuis le site',
        ]);

        return $order;
    }

    public function test_orders_index_lists_and_filters_orders(): void
    {
        $first = $this->makeOrder(['reference' => 'CMD-20261223-0001', 'customer_name' => 'Adjoa Sossou']);
        $second = $this->makeOrder([
            'reference' => 'CMD-20261223-0002',
            'customer_name' => 'Blandine Houngbédji',
            'status' => OrderStatus::Confirmee->value,
        ]);

        $response = $this->actingAs($this->owner())->get(route('admin.orders.index'));

        $response->assertOk();
        $response->assertSee($first->reference);
        $response->assertSee($second->reference);
        $response->assertSee('Export CSV');
        $response->assertSee('Tous les statuts');

        // Recherche par nom.
        $this->actingAs($this->owner())
            ->get(route('admin.orders.index', ['q' => 'Blandine']))
            ->assertOk()
            ->assertSee($second->reference)
            ->assertDontSee($first->reference);

        // Filtre statut.
        $this->actingAs($this->owner())
            ->get(route('admin.orders.index', ['statut' => 'nouvelle']))
            ->assertOk()
            ->assertSee($first->reference)
            ->assertDontSee($second->reference);

        // Filtre période : demain → aucune commande.
        $this->actingAs($this->owner())
            ->get(route('admin.orders.index', ['du' => now()->addDay()->toDateString()]))
            ->assertOk()
            ->assertSee('Aucune commande ne correspond');

        // Filtre période : aujourd'hui → les deux.
        $this->actingAs($this->owner())
            ->get(route('admin.orders.index', ['du' => now()->toDateString(), 'au' => now()->toDateString()]))
            ->assertOk()
            ->assertSee($first->reference)
            ->assertSee($second->reference);
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.orders.index'))->assertRedirect(route('admin.login'));
    }

    public function test_reader_can_view_orders_but_not_act(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->reader())->get(route('admin.orders.index'))->assertOk();
        $this->actingAs($this->reader())->get(route('admin.orders.show', $order))->assertOk();

        $this->actingAs($this->reader())
            ->post(route('admin.orders.status', $order), ['status' => 'confirmee'])
            ->assertForbidden();
        $this->actingAs($this->reader())
            ->post(route('admin.orders.payment', $order))
            ->assertForbidden();
        $this->actingAs($this->reader())
            ->post(route('admin.orders.note', $order), ['internal_note' => 'Test'])
            ->assertForbidden();
        $this->actingAs($this->reader())
            ->post(route('admin.orders.cancel', $order), ['reason' => 'Test'])
            ->assertForbidden();
    }

    public function test_owner_changes_status_with_history_and_email(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->owner())
            ->post(route('admin.orders.status', $order), ['status' => 'confirmee', 'note' => 'Cliente appelée'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame(OrderStatus::Confirmee, $order->status);

        $history = $order->statusHistories()->firstOrFail();
        $this->assertSame('nouvelle', $history->from_status->value);
        $this->assertSame('confirmee', $history->to_status->value);
        $this->assertSame('Cliente appelée', $history->note);
        $this->assertSame($this->owner()->id, $history->user_id);

        Mail::assertSent(OrderStatusMail::class, fn (OrderStatusMail $mail) => $mail->hasTo('adjoa@example.bj'));

        // Transition non autorisée (nouvelle → livrée) refusée.
        $this->actingAs($this->owner())
            ->post(route('admin.orders.status', $order), ['status' => 'livree'])
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::Confirmee, $order->refresh()->status);
    }

    public function test_unpaid_prepaid_order_cannot_be_delivered_until_payment_received(): void
    {
        // Commande prépayée (MoMo) non encaissée : la livraison est bloquée.
        $order = $this->makeOrder(['status' => OrderStatus::Pret->value]);

        $this->actingAs($this->owner())
            ->post(route('admin.orders.status', $order), ['status' => 'livree'])
            ->assertSessionHas('error');

        $this->assertSame(OrderStatus::Pret, $order->refresh()->status);

        // Espèces à la livraison : la préparation et l'envoi restent possibles
        // sans encaissement, mais pas le passage à « Livrée ».
        $cashOnDelivery = $this->makeOrder([
            'reference' => 'CMD-20261223-0002',
            'status' => OrderStatus::Confirmee->value,
            'payment_method' => 'cash_on_delivery',
        ]);

        $this->actingAs($this->owner())
            ->post(route('admin.orders.status', $cashOnDelivery), ['status' => 'preparation'])
            ->assertSessionHas('success');

        $this->actingAs($this->owner())
            ->post(route('admin.orders.status', $cashOnDelivery), ['status' => 'pret'])
            ->assertSessionHas('success');

        $this->actingAs($this->owner())
            ->post(route('admin.orders.status', $cashOnDelivery), ['status' => 'livree'])
            ->assertSessionHas('error');

        $this->assertSame(OrderStatus::Pret, $cashOnDelivery->refresh()->status);

        // Paiement reçu : passage à « Livrée » autorisé.
        $paid = $this->makeOrder(['reference' => 'CMD-20261223-0003', 'status' => OrderStatus::Pret->value, 'payment_status' => PaymentStatus::Recu->value]);

        $this->actingAs($this->owner())
            ->post(route('admin.orders.status', $paid), ['status' => 'livree'])
            ->assertSessionHas('success')
            ->assertSessionMissing('error');

        $this->assertSame(OrderStatus::Livree, $paid->refresh()->status);
    }

    public function test_cancelling_restores_stock_and_traces_it(): void
    {
        $product = $this->product('savon-karite');
        $product->update(['stock' => 38]);

        $order = $this->makeOrder([], $product, 2);

        $this->actingAs($this->owner())
            ->post(route('admin.orders.cancel', $order), ['reason' => 'Cliente injoignable'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame(OrderStatus::Annulee, $order->status);
        $this->assertSame(40, $product->refresh()->stock);

        $move = \App\Models\StockMove::query()->where('ref_order_id', $order->id)->sole();
        $this->assertSame(2, $move->qty);
        $this->assertSame(StockMoveType::Annulation, $move->type);

        $history = $order->statusHistories()->firstOrFail();
        $this->assertSame('annulee', $history->to_status->value);
        $this->assertSame('Cliente injoignable', $history->note);

        Mail::assertSent(OrderStatusMail::class);

        // Deuxième annulation refusée.
        $this->actingAs($this->owner())
            ->post(route('admin.orders.cancel', $order), ['reason' => 'Encore'])
            ->assertSessionHas('error');

        $this->assertSame(40, $product->refresh()->stock);
    }

    public function test_cancel_requires_a_reason_and_is_rejected_when_order_is_completed(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->owner())
            ->post(route('admin.orders.cancel', $order), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $order->update(['status' => OrderStatus::Livree->value]);

        $this->actingAs($this->owner())
            ->post(route('admin.orders.cancel', $order), ['reason' => 'Trop tard'])
            ->assertSessionHas('error');

        $this->assertSame(OrderStatus::Livree, $order->refresh()->status);
    }

    public function test_payment_status_can_be_updated_manually(): void
    {
        $order = $this->makeOrder();

        // Statut obligatoire.
        $this->actingAs($this->owner())
            ->post(route('admin.orders.payment', $order))
            ->assertSessionHasErrors('payment_status');

        // Reçu.
        $this->actingAs($this->owner())
            ->post(route('admin.orders.payment', $order), ['payment_status' => 'recu'])
            ->assertSessionHas('success');

        $this->assertSame(PaymentStatus::Recu, $order->refresh()->payment_status);

        // Même statut : simple information.
        $this->actingAs($this->owner())
            ->post(route('admin.orders.payment', $order), ['payment_status' => 'recu'])
            ->assertSessionHas('info');

        // Échoué puis retour en attente.
        $this->actingAs($this->owner())
            ->post(route('admin.orders.payment', $order), ['payment_status' => 'echoue'])
            ->assertSessionHas('success');

        $this->assertSame(PaymentStatus::Echoue, $order->refresh()->payment_status);

        $this->actingAs($this->owner())
            ->post(route('admin.orders.payment', $order), ['payment_status' => 'en_attente'])
            ->assertSessionHas('success');

        $this->assertSame(PaymentStatus::EnAttente, $order->refresh()->payment_status);

        // Statut hors liste (remboursé géré autrement).
        $this->actingAs($this->owner())
            ->post(route('admin.orders.payment', $order), ['payment_status' => 'rembourse'])
            ->assertSessionHasErrors('payment_status');

        // Commande annulée : le paiement n'est plus modifiable.
        $order->update(['status' => OrderStatus::Annulee->value]);

        $this->actingAs($this->owner())
            ->post(route('admin.orders.payment', $order), ['payment_status' => 'recu'])
            ->assertSessionHas('error');
    }

    public function test_internal_note_is_saved_and_never_shown_to_the_customer(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->owner())
            ->post(route('admin.orders.note', $order), ['internal_note' => 'Colis fragile, prévenir avant livraison'])
            ->assertSessionHas('success');

        $this->assertSame('Colis fragile, prévenir avant livraison', $order->refresh()->internal_note);

        $this->actingAs($this->owner())
            ->get(route('admin.orders.show', $order))
            ->assertSee('Colis fragile, prévenir avant livraison');

        // Le suivi cliente ne montre jamais la note interne.
        $this->post(route('orders.track.search'), [
            'reference' => $order->reference,
            'phone' => $order->phone,
        ])
            ->assertOk()
            ->assertDontSee('Colis fragile, prévenir avant livraison');
    }

    public function test_orders_are_exported_as_csv(): void
    {
        $order = $this->makeOrder([], $this->product('savon-karite'), 2);

        $response = $this->actingAs($this->owner())->get(route('admin.orders.export'));

        $response->assertOk();
        $content = $response->streamedContent();

        $this->assertStringContainsString('référence,date,cliente,téléphone,email,mode,zone,adresse,articles,sous_total,livraison,total,paiement,statut', $content);
        $this->assertStringContainsString($order->reference, $content);
        $this->assertStringContainsString('Adjoa Sossou', $content);
        $this->assertStringContainsString('2 × Savon karité', $content);
        $this->assertStringContainsString('Porto-Novo', $content);
    }

    public function test_reader_cannot_export_orders(): void
    {
        $this->actingAs($this->reader())
            ->get(route('admin.orders.export'))
            ->assertForbidden();
    }

    public function test_dashboard_reflects_real_orders(): void
    {
        $order = $this->makeOrder(['reference' => 'CMD-20261223-0001', 'total' => 13000]);

        $response = $this->actingAs($this->owner())->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee($order->reference);
        $response->assertSee('13 000 FCFA');
        $response->assertSee(route('admin.orders.show', $order), false);
        $response->assertSee('Toutes les commandes');
    }

    public function test_admin_receipt_is_a_pdf(): void
    {
        $order = $this->makeOrder([], $this->product('savon-karite'), 1);

        $response = $this->actingAs($this->owner())->get(route('admin.orders.receipt', $order));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }
}
