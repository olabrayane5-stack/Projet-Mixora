<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCustomerTest extends TestCase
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

    private function customer(string $email = 'cliente@example.bj', string $name = 'Adjoa Sossou', ?string $phone = '0197000000'): User
    {
        return User::query()->create([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'password' => 'Mixora2026!',
            'role' => UserRole::Client,
            'is_active' => true,
        ]);
    }

    private function orderFor(User $customer, string $reference, int $total, OrderStatus $status = OrderStatus::Nouvelle): Order
    {
        $zone = Zone::query()->where('name', 'Porto-Novo')->firstOrFail();

        return Order::query()->create([
            'reference' => $reference,
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'phone' => $customer->phone ?? '0197000000',
            'mode' => 'delivery',
            'zone_id' => $zone->id,
            'subtotal' => $total - 1000,
            'delivery_fee' => 1000,
            'total' => $total,
            'payment_method' => 'mtn_momo',
            'payment_status' => 'en_attente',
            'status' => $status->value,
        ]);
    }

    public function test_customers_index_lists_only_client_accounts_with_totals(): void
    {
        $adjoa = $this->customer();
        $this->customer('blandine@example.bj', 'Blandine Houngbédji', '0197000001');

        $this->orderFor($adjoa, 'CMD-20261223-0001', 13000);
        $this->orderFor($adjoa, 'CMD-20261223-0002', 8000, OrderStatus::Annulee);

        $response = $this->actingAs($this->owner())->get(route('admin.customers.index'));

        $response->assertOk();
        $response->assertSee('Adjoa Sossou');
        $response->assertSee('Blandine Houngbédji');
        // Seule la commande non annulée compte.
        $response->assertSee('13 000 FCFA');
        $response->assertDontSee('21 000 FCFA');
        // Les admins ne sont pas des clientes.
        $response->assertDontSee('irene@mixora.bj');

        $this->actingAs($this->owner())
            ->get(route('admin.customers.index', ['q' => 'Blandine']))
            ->assertOk()
            ->assertSee('Blandine Houngbédji')
            ->assertDontSee('Adjoa Sossou');
    }

    public function test_customer_detail_shows_orders_and_total_spent(): void
    {
        $adjoa = $this->customer();
        $this->orderFor($adjoa, 'CMD-20261223-0001', 13000);
        $this->orderFor($adjoa, 'CMD-20261223-0002', 8000, OrderStatus::Annulee);

        $response = $this->actingAs($this->owner())->get(route('admin.customers.show', $adjoa));

        $response->assertOk();
        $response->assertSee('Adjoa Sossou');
        $response->assertSee('cliente@example.bj');
        $response->assertSee('CMD-20261223-0001');
        $response->assertSee('CMD-20261223-0002');
        $response->assertSee('13 000 FCFA');
        $response->assertSee('Commandes');
        $response->assertSee('Total dépensé');
    }

    public function test_admin_account_cannot_be_opened_as_a_customer(): void
    {
        $this->actingAs($this->owner())
            ->get(route('admin.customers.show', $this->owner()))
            ->assertNotFound();
    }

    public function test_reader_cannot_view_customers_but_manager_can(): void
    {
        $reader = User::query()->create([
            'name' => 'Lecteur Test',
            'email' => 'lecteur@mixora.bj',
            'password' => 'Mixora2026!',
            'role' => UserRole::Lecteur,
            'is_active' => true,
        ]);

        $manager = User::query()->where('email', 'gestion@mixora.bj')->firstOrFail();

        $this->actingAs($reader)->get(route('admin.customers.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.customers.index'))->assertOk();
    }

    public function test_guest_is_redirected(): void
    {
        $this->get(route('admin.customers.index'))->assertRedirect(route('admin.login'));
    }
}
