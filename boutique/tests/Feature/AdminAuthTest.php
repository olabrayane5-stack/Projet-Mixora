<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthTest extends TestCase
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

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.login'))->assertOk()->assertSee('Administration');
    }

    public function test_admin_can_login_and_reach_dashboard(): void
    {
        $response = $this->post(route('admin.login.submit'), [
            'email' => 'irene@mixora.bj',
            'password' => 'Mixora2026!',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->owner());

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Tableau de bord')
            ->assertSee('Nouvelles commandes')
            ->assertSee('Irène TOMEGAH');
    }

    public function test_admin_can_logout(): void
    {
        $this->actingAs($this->owner());

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->post(route('admin.login.submit'), [
            'email' => 'irene@mixora.bj',
            'password' => 'mauvais-mot-de-passe',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_client_account_cannot_login_to_admin(): void
    {
        $client = User::query()->create([
            'name' => 'Cliente Test',
            'email' => 'cliente@example.com',
            'password' => 'Secret123!',
            'role' => UserRole::Client,
            'is_active' => true,
        ]);

        $this->post(route('admin.login.submit'), [
            'email' => $client->email,
            'password' => 'Secret123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_admin_cannot_login(): void
    {
        $owner = $this->owner();
        $owner->update(['is_active' => false]);

        $this->post(route('admin.login.submit'), [
            'email' => $owner->email,
            'password' => 'Mixora2026!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_locked_after_five_failed_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.login.submit'), [
                'email' => 'irene@mixora.bj',
                'password' => 'mauvais',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->post(route('admin.login.submit'), [
            'email' => 'irene@mixora.bj',
            'password' => 'Mixora2026!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Trop de tentatives', session('errors')->first('email'));
        $this->assertGuest();
    }
}
