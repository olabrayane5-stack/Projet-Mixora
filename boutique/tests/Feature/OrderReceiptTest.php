<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Http\Controllers\Client\CheckoutController;
use App\Models\Order;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class OrderReceiptTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function makeOrder(): Order
    {
        $zone = Zone::query()->where('name', 'Porto-Novo')->firstOrFail();

        $order = Order::query()->create([
            'reference' => 'CMD-20261223-0001',
            'customer_name' => 'Adjoa Sossou',
            'phone' => '0197000000',
            'email' => 'adjoa@example.bj',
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
        ]);

        $order->items()->create([
            'product_id' => null,
            'product_name' => 'Crème éclat visage',
            'unit_price' => 12000,
            'qty' => 1,
            'line_total' => 12000,
        ]);
        $order->items()->create([
            'product_id' => null,
            'product_name' => 'Savon karité',
            'unit_price' => 3500,
            'qty' => 1,
            'line_total' => 3500,
        ]);

        return $order;
    }

    public function test_signed_url_downloads_the_pdf_receipt(): void
    {
        $order = $this->makeOrder();
        $url = URL::temporarySignedRoute('orders.receipt', now()->addDay(), ['order' => $order->reference]);

        $response = $this->get($url);

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
        $this->assertStringContainsString(
            'attachment; filename=recu-'.$order->reference.'.pdf',
            (string) $response->headers->get('content-disposition')
        );
    }

    public function test_receipt_requires_a_valid_signature(): void
    {
        $order = $this->makeOrder();

        $this->get(route('orders.receipt', ['order' => $order->reference]))->assertForbidden();

        $url = URL::temporarySignedRoute('orders.receipt', now()->addDay(), ['order' => $order->reference]);
        $this->get($url.'&tampered=1')->assertForbidden();
    }

    public function test_expired_receipt_url_is_rejected(): void
    {
        $order = $this->makeOrder();
        $url = URL::temporarySignedRoute('orders.receipt', now()->addMinute(), ['order' => $order->reference]);

        $this->travel(2)->minutes();

        $this->get($url)->assertForbidden();
    }

    public function test_unknown_order_reference_returns_404_even_when_signed(): void
    {
        $url = URL::temporarySignedRoute('orders.receipt', now()->addDay(), ['order' => 'CMD-20261223-9999']);

        $this->get($url)->assertNotFound();
    }

    public function test_receipt_link_is_available_on_the_confirmation_and_tracking_pages(): void
    {
        $order = $this->makeOrder();

        $this->withSession([CheckoutController::LAST_ORDER_KEY => $order->id])
            ->get(route('checkout.confirmation'))
            ->assertOk()
            ->assertSee('Télécharger le reçu (PDF)')
            ->assertSee('signature=', false);

        $this->post(route('orders.track.search'), [
            'reference' => $order->reference,
            'phone' => '01 97 00 00 00',
        ])
            ->assertOk()
            ->assertSee('Télécharger le reçu (PDF)')
            ->assertSee('signature=', false);
    }
}
