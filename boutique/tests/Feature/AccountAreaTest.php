<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\Order;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountAreaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function customer(array $overrides = []): User
    {
        return User::query()->create(array_merge([
            'name' => 'Adjoa Sossou',
            'email' => 'adjoa@example.bj',
            'phone' => '0197000000',
            'password' => 'Mixora2026!',
            'role' => UserRole::Client,
            'is_active' => true,
        ], $overrides));
    }

    private function orderFor(User $customer, string $reference = 'CMD-20261223-0001', OrderStatus $status = OrderStatus::Confirmee): Order
    {
        $zone = Zone::query()->where('name', 'Porto-Novo')->firstOrFail();

        $order = Order::query()->create([
            'reference' => $reference,
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'phone' => $customer->phone ?? '0197000001',
            'email' => $customer->email,
            'mode' => 'delivery',
            'zone_id' => $zone->id,
            'address' => 'Quartier Djègan-Kpèvi',
            'subtotal' => 12000,
            'delivery_fee' => 1000,
            'total' => 13000,
            'payment_method' => 'mtn_momo',
            'payment_status' => 'en_attente',
            'status' => $status->value,
        ]);

        $order->items()->create([
            'product_id' => null,
            'product_name' => 'Crème éclat visage',
            'unit_price' => 12000,
            'qty' => 1,
            'line_total' => 12000,
        ]);
        $order->statusHistories()->create(['from_status' => null, 'to_status' => OrderStatus::Nouvelle->value, 'note' => null]);
        $order->statusHistories()->create(['from_status' => 'nouvelle', 'to_status' => $status->value, 'note' => null]);

        return $order;
    }

    public function test_account_home_shows_menu_and_last_order(): void
    {
        $customer = $this->customer();
        $order = $this->orderFor($customer);

        $response = $this->actingAs($customer)->get(route('account.index'));

        $response->assertOk();
        $response->assertSee('Bonjour, Adjoa');
        $response->assertSee('Mes commandes');
        $response->assertSee('Mes adresses');
        $response->assertSee('Mes informations');
        $response->assertSee('Se déconnecter');
        $response->assertSee($order->reference);
        $response->assertSee('Voir le détail');
    }

    public function test_orders_list_only_shows_the_customer_own_orders(): void
    {
        $customer = $this->customer();
        $other = $this->customer(['email' => 'autre@example.bj', 'phone' => null]);

        $mine = $this->orderFor($customer);
        $theirs = $this->orderFor($other, 'CMD-20261223-0002');

        $response = $this->actingAs($customer)->get(route('account.orders'));

        $response->assertOk();
        $response->assertSee($mine->reference);
        $response->assertDontSee($theirs->reference);

        // Détail : la commande d'une autre cliente est introuvable.
        $this->actingAs($customer)->get(route('account.orders.show', $theirs))->assertNotFound();
    }

    public function test_order_detail_shows_timeline_items_and_receipt(): void
    {
        $customer = $this->customer();
        $order = $this->orderFor($customer);

        $response = $this->actingAs($customer)->get(route('account.orders.show', $order));

        $response->assertOk();
        $response->assertSee($order->reference);
        $response->assertSee('Crème éclat visage');
        $response->assertSee('Confirmée');
        $response->assertSee('Commande reçue');
        $response->assertSee('En livraison');
        $response->assertSee('En attente');
        $response->assertSee('13 000 FCFA');
        $response->assertSee('13 000 FCFA');
        $response->assertSee('Reçu (PDF)');
        $response->assertSee('signature=', false);
        $response->assertSee('Contacter le magasin');
    }

    public function test_guest_order_with_same_email_but_not_attached_is_not_visible_in_the_account(): void
    {
        $customer = $this->customer();

        $guestOrder = Order::query()->create([
            'reference' => 'CMD-20261223-0003',
            'customer_name' => 'Adjoa Sossou',
            'phone' => '0197000000',
            'email' => 'adjoa@example.bj',
            'mode' => 'pickup',
            'subtotal' => 3500,
            'delivery_fee' => 0,
            'total' => 3500,
            'payment_method' => 'in_store',
            'payment_status' => 'en_attente',
            'status' => 'nouvelle',
        ]);

        // Commande invitée non rattachée : le même email ne suffit pas.
        $this->actingAs($customer)
            ->get(route('account.orders.show', $guestOrder))
            ->assertNotFound();

        // Une fois rattachée au compte (email + téléphone vérifiés), elle est visible.
        $guestOrder->update(['user_id' => $customer->id]);

        $this->actingAs($customer)
            ->get(route('account.orders.show', $guestOrder))
            ->assertOk()
            ->assertSee($guestOrder->reference);
    }

    public function test_customer_can_update_their_information(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)
            ->put(route('account.info.update'), [
                'name' => 'Adjoa S. Dossou',
                'email' => 'adjoa.new@example.bj',
                'phone' => '+229 97 00 00 00',
            ])
            ->assertRedirect(route('account.info.edit'))
            ->assertSessionHas('success');

        $customer->refresh();
        $this->assertSame('Adjoa S. Dossou', $customer->name);
        $this->assertSame('adjoa.new@example.bj', $customer->email);
        $this->assertSame('97000000', $customer->phone);
    }

    public function test_customer_information_is_validated(): void
    {
        $customer = $this->customer();
        $this->customer(['email' => 'autre@example.bj', 'phone' => null]);

        $this->actingAs($customer)
            ->put(route('account.info.update'), ['name' => '', 'email' => 'pas-un-email'])
            ->assertSessionHasErrors(['name', 'email']);

        $this->actingAs($customer)
            ->put(route('account.info.update'), ['name' => 'Adjoa', 'email' => 'autre@example.bj'])
            ->assertSessionHasErrors('email');
    }

    public function test_customer_can_change_their_password(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)
            ->put(route('account.password.update'), [
                'current_password' => 'Mauvais!',
                'password' => 'Nouveau2026!',
                'password_confirmation' => 'Nouveau2026!',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($customer)
            ->put(route('account.password.update'), [
                'current_password' => 'Mixora2026!',
                'password' => 'Nouveau2026!',
                'password_confirmation' => 'Nouveau2026!',
            ])
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('Nouveau2026!', $customer->refresh()->password));
    }

    public function test_address_book_crud_and_ownership(): void
    {
        $customer = $this->customer();
        $other = $this->customer(['email' => 'autre@example.bj', 'phone' => null]);
        $zone = Zone::query()->where('name', 'Cotonou')->firstOrFail();

        $this->actingAs($customer)
            ->post(route('account.addresses.store'), [
                'label' => 'Maison',
                'street' => 'Quartier Djègan-Kpèvi, rue 12',
                'landmark' => 'En face de la pharmacie',
                'city' => 'Porto-Novo',
                'zone_id' => $zone->id,
                'phone' => '01 97 00 00 00',
            ])
            ->assertSessionHas('success');

        $address = Address::query()->where('user_id', $customer->id)->sole();
        $this->assertSame('Maison', $address->label);
        $this->assertSame($zone->id, $address->zone_id);

        // Validation.
        $this->actingAs($customer)
            ->post(route('account.addresses.store'), ['label' => '', 'street' => ''])
            ->assertSessionHasErrors(['label', 'street']);

        // Page d'édition.
        $this->actingAs($customer)
            ->get(route('account.addresses.edit', $address))
            ->assertOk()
            ->assertSee('Modifier « Maison »');

        $this->actingAs($customer)
            ->put(route('account.addresses.update', $address), [
                'label' => 'Bureau',
                'street' => 'Quartier Djègan-Kpèvi, rue 12',
            ])
            ->assertSessionHas('success');

        $this->assertSame('Bureau', $address->refresh()->label);

        // Une autre cliente ne peut ni voir ni modifier ni supprimer.
        $this->actingAs($other)->get(route('account.addresses.edit', $address))->assertNotFound();
        $this->actingAs($other)
            ->put(route('account.addresses.update', $address), ['label' => 'Vol', 'street' => 'X'])
            ->assertNotFound();
        $this->actingAs($other)->delete(route('account.addresses.destroy', $address))->assertNotFound();

        $this->actingAs($customer)
            ->delete(route('account.addresses.destroy', $address))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('addresses', ['id' => $address->id]);
    }
}
