<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<OrderStatus>  $reached
     */
    private function makeOrder(array $attributes = [], array $reached = [OrderStatus::Nouvelle, OrderStatus::Confirmee]): Order
    {
        $zone = Zone::query()->where('name', 'Porto-Novo')->firstOrFail();

        $order = Order::query()->create(array_merge([
            'reference' => 'CMD-20261223-0001',
            'customer_name' => 'Adjoa Sossou',
            'phone' => '0197000000',
            'email' => null,
            'mode' => 'delivery',
            'zone_id' => $zone->id,
            'address' => 'Quartier Djègan-Kpèvi',
            'landmark' => 'En face de la pharmacie',
            'notes' => null,
            'subtotal' => 15500,
            'delivery_fee' => 1000,
            'total' => 16500,
            'payment_method' => 'mtn_momo',
            'payment_status' => 'en_attente',
            'status' => OrderStatus::Nouvelle->value,
        ], $attributes));

        $previous = null;

        foreach ($reached as $status) {
            $order->statusHistories()->create([
                'from_status' => $previous?->value,
                'to_status' => $status->value,
                'note' => null,
            ]);
            $previous = $status;
        }

        return $order;
    }

    public function test_tracking_form_is_displayed(): void
    {
        $this->get(route('orders.track'))
            ->assertOk()
            ->assertSee('Suivre ma commande')
            ->assertSee('Référence de commande')
            ->assertSee('Téléphone utilisé')
            ->assertSee('Rechercher')
            ->assertSee(route('orders.track.search'), false);
    }

    public function test_order_is_found_with_reference_and_phone(): void
    {
        $order = $this->makeOrder();

        $response = $this->post(route('orders.track.search'), [
            'reference' => strtolower($order->reference),
            'phone' => '+229 01 97 00 00 00',
        ]);

        $response->assertOk();
        $response->assertSee($order->reference);
        $response->assertSee('Commande reçue');
        $response->assertSee('Confirmée');
        $response->assertSee('En préparation');
        $response->assertSee('En livraison');
        $response->assertSee('Livrée');
        $response->assertSee('En attente');
        $response->assertSee('Contacter le magasin');
        $response->assertSee('wa.me/22990000000', false);
        $response->assertSee('16 500 FCFA');
        $response->assertSee('MTN MoMo');
    }

    public function test_wrong_phone_or_unknown_reference_shows_the_same_message(): void
    {
        $order = $this->makeOrder();

        $wrongPhone = $this->post(route('orders.track.search'), [
            'reference' => $order->reference,
            'phone' => '97000000',
        ]);

        $wrongPhone->assertOk();
        $wrongPhone->assertSee('Aucune commande ne correspond à cette référence et ce téléphone.');
        $wrongPhone->assertDontSee('Commande reçue');

        $unknownReference = $this->post(route('orders.track.search'), [
            'reference' => 'CMD-20261223-9999',
            'phone' => '0197000000',
        ]);

        $unknownReference->assertOk();
        $unknownReference->assertSee('Aucune commande ne correspond à cette référence et ce téléphone.');
        $unknownReference->assertDontSee('Commande reçue');
    }

    public function test_reference_and_phone_are_required(): void
    {
        $this->post(route('orders.track.search'), [])
            ->assertSessionHasErrors(['reference', 'phone']);
    }

    public function test_pickup_order_uses_pickup_labels(): void
    {
        $order = $this->makeOrder([
            'mode' => 'pickup',
            'zone_id' => null,
            'address' => null,
            'landmark' => null,
            'delivery_fee' => 0,
            'total' => 15500,
            'payment_method' => 'in_store',
        ]);

        $this->post(route('orders.track.search'), [
            'reference' => $order->reference,
            'phone' => '01 97 00 00 00',
        ])
            ->assertOk()
            ->assertSee('Retrait en magasin')
            ->assertSee('Prête au retrait')
            ->assertSee('Retirée')
            ->assertDontSee('En livraison');
    }

    public function test_cancelled_order_shows_the_cancellation(): void
    {
        $order = $this->makeOrder(
            ['status' => OrderStatus::Annulee->value],
            [OrderStatus::Nouvelle, OrderStatus::Annulee]
        );

        $this->post(route('orders.track.search'), [
            'reference' => $order->reference,
            'phone' => $order->phone,
        ])
            ->assertOk()
            ->assertSee('Commande annulée')
            ->assertSee('Annulée');
    }

    public function test_tracking_page_does_not_list_status_explanations(): void
    {
        $this->get(route('orders.track'))
            ->assertOk()
            ->assertSee('Référence de commande')
            ->assertDontSee('Que veut dire chaque statut ?')
            ->assertDontSee('Votre commande est enregistrée ; le magasin la vérifie avant de la confirmer.')
            ->assertDontSee("Commande prête : elle est en cours d'acheminement ou vous attend au magasin pour le retrait.");
    }

    public function test_found_order_shows_its_status_without_explanation_paragraph(): void
    {
        $order = $this->makeOrder(
            ['status' => OrderStatus::Preparation->value],
            [OrderStatus::Nouvelle, OrderStatus::Confirmee, OrderStatus::Preparation]
        );

        $this->post(route('orders.track.search'), [
            'reference' => $order->reference,
            'phone' => $order->phone,
        ])
            ->assertOk()
            ->assertSee('En préparation')
            ->assertDontSee('Vos articles sont en cours de préparation.');
    }

    public function test_tracking_page_hides_whatsapp_help_when_number_is_missing(): void
    {
        Setting::set('store_whatsapp', '');

        $this->get(route('orders.track'))
            ->assertOk()
            ->assertDontSee('Écrire sur WhatsApp')
            ->assertDontSee('wa.me/22990000000', false);
    }
}
