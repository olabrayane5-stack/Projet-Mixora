<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAdminUserTest extends TestCase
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

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Nouvel Admin',
            'email' => 'nouvel.admin@mixora.bj',
            'phone' => '',
            'role' => UserRole::Gestionnaire->value,
            'is_active' => '1',
            'password' => 'Nouveau2026!',
            'password_confirmation' => 'Nouveau2026!',
        ], $overrides);
    }

    public function test_admins_index_lists_admin_accounts_without_customers(): void
    {
        User::query()->create([
            'name' => 'Cliente Test',
            'email' => 'cliente@example.bj',
            'password' => 'Mixora2026!',
            'role' => UserRole::Client,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->owner())->get(route('admin.admins.index'));

        $response->assertOk();
        $response->assertSee('Irène TOMEGAH');
        $response->assertSee('Gestionnaire boutique');
        $response->assertDontSee('cliente@example.bj');
        $response->assertSee('Inviter un administrateur');
    }

    public function test_owner_can_invite_a_new_admin(): void
    {
        $this->actingAs($this->owner())
            ->post(route('admin.admins.store'), $this->payload())
            ->assertRedirect(route('admin.admins.index'))
            ->assertSessionHas('success');

        $admin = User::query()->where('email', 'nouvel.admin@mixora.bj')->firstOrFail();

        $this->assertSame('Nouvel Admin', $admin->name);
        $this->assertSame(UserRole::Gestionnaire, $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertTrue(Hash::check('Nouveau2026!', $admin->password));

        // Le nouveau gestionnaire peut se connecter à l'admin.
        $this->post(route('admin.logout'));

        $this->post(route('admin.login.submit'), [
            'email' => 'nouvel.admin@mixora.bj',
            'password' => 'Nouveau2026!',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_form_is_validated(): void
    {
        $this->actingAs($this->owner())
            ->post(route('admin.admins.store'), [])
            ->assertSessionHasErrors(['name', 'email', 'role', 'password']);

        $this->actingAs($this->owner())
            ->post(route('admin.admins.store'), $this->payload(['email' => 'irene@mixora.bj']))
            ->assertSessionHasErrors('email');

        $this->actingAs($this->owner())
            ->post(route('admin.admins.store'), $this->payload(['password_confirmation' => 'Autre2026!']))
            ->assertSessionHasErrors('password');

        $this->actingAs($this->owner())
            ->post(route('admin.admins.store'), $this->payload(['role' => UserRole::Client->value]))
            ->assertSessionHasErrors('role');
    }

    public function test_admin_can_be_updated_and_password_changed(): void
    {
        $admin = User::query()->where('email', 'gestion@mixora.bj')->firstOrFail();

        $this->actingAs($this->owner())
            ->put(route('admin.admins.update', $admin), $this->payload([
                'name' => 'Gestionnaire Renommé',
                'email' => 'gestion@mixora.bj',
                'role' => UserRole::Lecteur->value,
                'is_active' => '0',
                'password' => 'MotDePasse2026!',
                'password_confirmation' => 'MotDePasse2026!',
            ]))
            ->assertRedirect(route('admin.admins.index'))
            ->assertSessionHas('success');

        $admin->refresh();
        $this->assertSame('Gestionnaire Renommé', $admin->name);
        $this->assertSame(UserRole::Lecteur, $admin->role);
        $this->assertFalse($admin->is_active);
        $this->assertTrue(Hash::check('MotDePasse2026!', $admin->password));

        // Sans mot de passe, il est conservé.
        $this->actingAs($this->owner())
            ->put(route('admin.admins.update', $admin), $this->payload([
                'name' => 'Gestionnaire Renommé',
                'email' => 'gestion@mixora.bj',
                'role' => UserRole::Gestionnaire->value,
                'is_active' => '1',
                'password' => '',
                'password_confirmation' => '',
            ]));

        $this->assertTrue(Hash::check('MotDePasse2026!', $admin->refresh()->password));
    }

    public function test_admin_can_be_activated_and_deactivated(): void
    {
        $admin = User::query()->where('email', 'gestion@mixora.bj')->firstOrFail();

        $this->actingAs($this->owner())
            ->post(route('admin.admins.toggle', $admin))
            ->assertSessionHas('success');

        $this->assertFalse($admin->refresh()->is_active);

        $this->actingAs($this->owner())
            ->post(route('admin.admins.toggle', $admin));

        $this->assertTrue($admin->refresh()->is_active);
    }

    public function test_owner_cannot_deactivate_or_demote_their_own_account(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)
            ->post(route('admin.admins.toggle', $owner))
            ->assertSessionHas('error');

        $this->assertTrue($owner->refresh()->is_active);

        $this->actingAs($owner)
            ->put(route('admin.admins.update', $owner), $this->payload([
                'name' => $owner->name,
                'email' => $owner->email,
                'role' => UserRole::Lecteur->value,
            ]))
            ->assertSessionHas('error');

        $this->assertSame(UserRole::Proprietaire, $owner->refresh()->role);
    }

    public function test_only_owner_can_manage_admins(): void
    {
        $manager = User::query()->where('email', 'gestion@mixora.bj')->firstOrFail();
        $target = User::query()->where('email', 'irene@mixora.bj')->firstOrFail();

        $this->actingAs($manager)->get(route('admin.admins.index'))->assertForbidden();
        $this->actingAs($manager)->post(route('admin.admins.store'), $this->payload())->assertForbidden();
        $this->actingAs($manager)->post(route('admin.admins.toggle', $target))->assertForbidden();
    }
}
