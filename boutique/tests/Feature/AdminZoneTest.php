<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminZoneTest extends TestCase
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

    private function zone(string $name): Zone
    {
        return Zone::query()->where('name', $name)->firstOrFail();
    }

    public function test_zones_index_lists_zones_and_the_free_shipping_threshold(): void
    {
        $response = $this->actingAs($this->owner())->get(route('admin.zones.index'));

        $response->assertOk();
        $response->assertSee('Porto-Novo');
        $response->assertSee('Cotonou');
        $response->assertSee('Autres villes du Bénin');
        $response->assertSee('1 000 FCFA');
        $response->assertSee('Livraison offerte dès 25 000 FCFA');
        $response->assertSee('Nouvelle zone');
    }

    public function test_owner_can_create_and_update_a_zone(): void
    {
        $this->actingAs($this->owner())
            ->post(route('admin.zones.store'), [
                'name' => 'Parakou',
                'fee' => 4000,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.zones.index'))
            ->assertSessionHas('success');

        $zone = $this->zone('Parakou');
        $this->assertSame(4000, $zone->fee);
        $this->assertTrue($zone->is_active);

        $this->actingAs($this->owner())
            ->put(route('admin.zones.update', $zone), [
                'name' => 'Parakou et environs',
                'fee' => 4500,
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.zones.index'));

        $zone->refresh();
        $this->assertSame('Parakou et environs', $zone->name);
        $this->assertSame(4500, $zone->fee);
        $this->assertFalse($zone->is_active);
    }

    public function test_zone_form_is_validated(): void
    {
        $this->actingAs($this->owner())
            ->post(route('admin.zones.store'), [])
            ->assertSessionHasErrors(['name', 'fee']);

        $this->actingAs($this->owner())
            ->post(route('admin.zones.store'), ['name' => 'Porto-Novo', 'fee' => 1000])
            ->assertSessionHasErrors('name');

        $this->actingAs($this->owner())
            ->post(route('admin.zones.store'), ['name' => 'Abomey', 'fee' => -5])
            ->assertSessionHasErrors('fee');
    }

    public function test_zone_can_be_deactivated_and_reactivated(): void
    {
        $zone = $this->zone('Cotonou');

        $this->actingAs($this->owner())
            ->post(route('admin.zones.toggle', $zone))
            ->assertSessionHas('success');

        $this->assertFalse($zone->refresh()->is_active);

        // La zone désactivée n'est plus proposée à la commande.
        $this->assertSame(0, Zone::query()->active()->whereKey($zone->id)->count());

        $this->actingAs($this->owner())
            ->post(route('admin.zones.toggle', $zone))
            ->assertSessionHas('success');

        $this->assertTrue($zone->refresh()->is_active);
    }

    public function test_zone_used_by_an_order_cannot_be_deleted(): void
    {
        $zone = $this->zone('Porto-Novo');

        Order::query()->create([
            'reference' => 'CMD-20261223-0001',
            'customer_name' => 'Adjoa Sossou',
            'phone' => '0197000000',
            'mode' => 'delivery',
            'zone_id' => $zone->id,
            'subtotal' => 12000,
            'delivery_fee' => 1000,
            'total' => 13000,
            'payment_method' => 'mtn_momo',
            'payment_status' => 'en_attente',
            'status' => 'nouvelle',
        ]);

        $this->actingAs($this->owner())
            ->delete(route('admin.zones.destroy', $zone))
            ->assertRedirect(route('admin.zones.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('zones', ['id' => $zone->id]);
    }

    public function test_unused_zone_can_be_deleted(): void
    {
        $zone = Zone::query()->create(['name' => 'Temporaire', 'fee' => 500, 'is_active' => true]);

        $this->actingAs($this->owner())
            ->delete(route('admin.zones.destroy', $zone))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('zones', ['id' => $zone->id]);
    }

    public function test_reader_cannot_manage_zones(): void
    {
        $reader = User::query()->create([
            'name' => 'Lecteur Test',
            'email' => 'lecteur@mixora.bj',
            'password' => 'Mixora2026!',
            'role' => UserRole::Lecteur,
            'is_active' => true,
        ]);

        $zone = $this->zone('Cotonou');

        $this->actingAs($reader)->get(route('admin.zones.index'))->assertForbidden();
        $this->actingAs($reader)->post(route('admin.zones.store'), ['name' => 'Test', 'fee' => 1])->assertForbidden();
        $this->actingAs($reader)->post(route('admin.zones.toggle', $zone))->assertForbidden();
    }
}
