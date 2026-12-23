<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPasswordTest extends TestCase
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

    public function test_admin_can_open_the_password_page(): void
    {
        $this->actingAs($this->owner())
            ->get(route('admin.password.edit'))
            ->assertOk()
            ->assertSee('Mot de passe actuel')
            ->assertSee('Nouveau mot de passe')
            ->assertSee('Confirmer le nouveau mot de passe');
    }

    public function test_guest_cannot_open_the_password_page(): void
    {
        $this->get(route('admin.password.edit'))->assertRedirect(route('admin.login'));
    }

    public function test_current_password_must_be_correct(): void
    {
        $this->actingAs($this->owner())
            ->put(route('admin.password.update'), [
                'current_password' => 'MauvaisMotDePasse!',
                'password' => 'NouveauMotDePasse2026!',
                'password_confirmation' => 'NouveauMotDePasse2026!',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('Mixora2026!', $this->owner()->password));
    }

    public function test_new_password_must_be_confirmed(): void
    {
        $this->actingAs($this->owner())
            ->put(route('admin.password.update'), [
                'current_password' => 'Mixora2026!',
                'password' => 'NouveauMotDePasse2026!',
                'password_confirmation' => 'AutreChose2026!',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('Mixora2026!', $this->owner()->password));
    }

    public function test_admin_can_change_their_password(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)
            ->put(route('admin.password.update'), [
                'current_password' => 'Mixora2026!',
                'password' => 'NouveauMotDePasse2026!',
                'password_confirmation' => 'NouveauMotDePasse2026!',
            ])
            ->assertRedirect(route('admin.password.edit'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('NouveauMotDePasse2026!', $owner->refresh()->password));
        $this->assertFalse(Hash::check('Mixora2026!', $owner->password));
    }
}
