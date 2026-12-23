<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function user(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    public function test_owner_can_access_every_admin_section(): void
    {
        $owner = $this->user('irene@mixora.bj');

        $this->actingAs($owner)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($owner)->get(route('admin.categories.index'))->assertOk();
        $this->actingAs($owner)->get(route('admin.categories.create'))->assertOk();
        $this->actingAs($owner)->get(route('admin.settings.edit'))->assertOk();
    }

    public function test_manager_can_manage_categories_but_not_settings(): void
    {
        $manager = $this->user('gestion@mixora.bj');

        $this->assertSame(UserRole::Gestionnaire, $manager->role);

        $this->actingAs($manager)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($manager)->get(route('admin.categories.index'))->assertOk();
        $this->actingAs($manager)->get(route('admin.settings.edit'))->assertForbidden();
        $this->actingAs($manager)->put(route('admin.settings.update'), [])->assertForbidden();
    }

    public function test_reader_can_only_view_dashboard(): void
    {
        $reader = User::query()->create([
            'name' => 'Lecteur Test',
            'email' => 'lecteur@mixora.bj',
            'password' => 'Mixora2026!',
            'role' => UserRole::Lecteur,
            'is_active' => true,
        ]);

        $this->actingAs($reader)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($reader)->get(route('admin.categories.index'))->assertForbidden();
        $this->actingAs($reader)->get(route('admin.settings.edit'))->assertForbidden();
    }

    public function test_client_is_rejected_from_admin_and_logged_out(): void
    {
        $client = User::query()->create([
            'name' => 'Cliente Test',
            'email' => 'cliente@example.com',
            'password' => 'Secret123!',
            'role' => UserRole::Client,
            'is_active' => true,
        ]);

        $this->actingAs($client)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }

    public function test_admin_navigation_hides_sections_without_permission(): void
    {
        $reader = User::query()->create([
            'name' => 'Lecteur Test',
            'email' => 'lecteur@mixora.bj',
            'password' => 'Mixora2026!',
            'role' => UserRole::Lecteur,
            'is_active' => true,
        ]);

        $response = $this->actingAs($reader)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('Tableau de bord')
            ->assertSee('Dernières commandes')
            ->assertDontSee(route('admin.settings.edit'))
            ->assertDontSee(route('admin.categories.index'))
            ->assertDontSee(route('admin.categories.create'));
    }
}
