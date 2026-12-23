<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Mail\WelcomeMail;
use App\Models\Order;
use App\Models\User;
use App\Models\Zone;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AccountAuthTest extends TestCase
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

    private function guestOrder(string $email): Order
    {
        $zone = Zone::query()->where('name', 'Porto-Novo')->firstOrFail();

        return Order::query()->create([
            'reference' => 'CMD-20261223-0001',
            'customer_name' => 'Adjoa Invitée',
            'phone' => '0197000000',
            'email' => $email,
            'mode' => 'delivery',
            'zone_id' => $zone->id,
            'subtotal' => 12000,
            'delivery_fee' => 1000,
            'total' => 13000,
            'payment_method' => 'mtn_momo',
            'payment_status' => 'en_attente',
            'status' => 'nouvelle',
        ]);
    }

    public function test_login_page_is_displayed_with_guest_checkout_option(): void
    {
        $this->get(route('account.login'))
            ->assertOk()
            ->assertSee('Email ou téléphone')
            ->assertSee('Mot de passe oublié ?')
            ->assertSee('Continuer sans compte (invitée)')
            ->assertSee(route('account.register'), false);
    }

    public function test_client_can_register_and_is_logged_in(): void
    {
        Mail::fake();

        $this->post(route('account.register.submit'), [
            'name' => 'Adjoa Sossou',
            'email' => 'Adjoa@Example.bj',
            'phone' => '+229 01 97 00 00 00',
            'password' => 'Mixora2026!',
            'password_confirmation' => 'Mixora2026!',
        ])
            ->assertRedirect(route('account.index'))
            ->assertSessionHas('success');

        $user = User::query()->where('email', 'adjoa@example.bj')->firstOrFail();

        $this->assertSame(UserRole::Client, $user->role);
        $this->assertSame('0197000000', $user->phone);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('Mixora2026!', $user->password));
        $this->assertAuthenticatedAs($user);

        Mail::assertSent(WelcomeMail::class, fn (WelcomeMail $mail) => $mail->hasTo('adjoa@example.bj'));
    }

    public function test_registration_is_validated(): void
    {
        $this->customer();

        $this->post(route('account.register.submit'), [])
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->post(route('account.register.submit'), [
            'name' => 'Adjoa Bis',
            'email' => 'adjoa@example.bj',
            'phone' => '0197000000',
            'password' => 'Mixora2026!',
            'password_confirmation' => 'Mixora2026!',
        ])
            ->assertSessionHasErrors(['email', 'phone']);

        $this->post(route('account.register.submit'), [
            'name' => 'Adjoa Bis',
            'email' => 'adjoa.bis@example.bj',
            'password' => 'Mixora2026!',
            'password_confirmation' => 'Autre2026!',
        ])
            ->assertSessionHasErrors('password');

        $this->assertSame(1, User::query()->where('role', UserRole::Client->value)->count());
    }

    public function test_client_can_login_with_email_or_phone(): void
    {
        $customer = $this->customer();

        $this->post(route('account.login.submit'), [
            'login' => 'adjoa@example.bj',
            'password' => 'Mixora2026!',
        ])->assertRedirect(route('account.index'));

        $this->assertAuthenticatedAs($customer);

        $this->post(route('account.logout'));

        $this->post(route('account.login.submit'), [
            'login' => '+229 01 97 00 00 00',
            'password' => 'Mixora2026!',
        ])->assertRedirect(route('account.index'));

        $this->assertAuthenticatedAs($customer);
    }

    public function test_login_rejects_wrong_password_and_inactive_accounts(): void
    {
        $this->customer();

        $this->post(route('account.login.submit'), [
            'login' => 'adjoa@example.bj',
            'password' => 'MauvaisMotDePasse!',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();

        $this->customer(['email' => 'inactive@example.bj', 'phone' => null, 'is_active' => false]);

        $this->post(route('account.login.submit'), [
            'login' => 'inactive@example.bj',
            'password' => 'Mixora2026!',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_logged_in_customer_is_redirected_away_from_the_login_page(): void
    {
        $this->actingAs($this->customer())
            ->get(route('account.login'))
            ->assertRedirect(route('account.index'));
    }

    public function test_guest_orders_with_the_same_email_are_attached_on_registration_and_login(): void
    {
        $registrationOrder = $this->guestOrder('adjoa@example.bj');

        $this->post(route('account.register.submit'), [
            'name' => 'Adjoa Sossou',
            'email' => 'adjoa@example.bj',
            'password' => 'Mixora2026!',
            'password_confirmation' => 'Mixora2026!',
        ])->assertRedirect(route('account.index'));

        $this->assertSame(auth()->id(), $registrationOrder->refresh()->user_id);

        // Nouvelle commande invitée, puis connexion avec le même email.
        $this->post(route('account.logout'));

        $loginOrder = Order::query()->create([
            'reference' => 'CMD-20261223-0002',
            'customer_name' => 'Adjoa Invitée',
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

        $this->post(route('account.login.submit'), [
            'login' => 'adjoa@example.bj',
            'password' => 'Mixora2026!',
        ]);

        $this->assertNotNull($loginOrder->refresh()->user_id);
    }

    public function test_password_reset_link_is_sent_and_password_can_be_reset(): void
    {
        Notification::fake();

        $customer = $this->customer();

        $this->post(route('password.email'), ['email' => 'adjoa@example.bj'])
            ->assertSessionHas('success');

        Notification::assertSentTo($customer, ResetPasswordNotification::class);

        // Lien de réinitialisation.
        $token = Password::createToken($customer);

        $this->get(route('password.reset', ['token' => $token, 'email' => $customer->email]))
            ->assertOk()
            ->assertSee('Nouveau mot de passe');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $customer->email,
            'password' => 'Nouveau2026!',
            'password_confirmation' => 'Nouveau2026!',
        ])
            ->assertRedirect(route('account.index'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('Nouveau2026!', $customer->refresh()->password));
        $this->assertAuthenticatedAs($customer);
    }

    public function test_password_reset_rejects_unknown_email_and_invalid_token(): void
    {
        Notification::fake();

        $this->customer();

        $this->post(route('password.email'), ['email' => 'inconnu@example.bj'])
            ->assertSessionHasErrors('email');

        $this->post(route('password.update'), [
            'token' => 'jeton-invalide',
            'email' => 'adjoa@example.bj',
            'password' => 'Nouveau2026!',
            'password_confirmation' => 'Nouveau2026!',
        ])->assertSessionHasErrors('email');
    }

    public function test_account_area_requires_authentication(): void
    {
        $this->get(route('account.index'))->assertRedirect(route('account.login'));
        $this->get(route('account.orders'))->assertRedirect(route('account.login'));
        $this->get(route('account.addresses.index'))->assertRedirect(route('account.login'));
    }

    public function test_client_can_logout(): void
    {
        $this->actingAs($this->customer())
            ->post(route('account.logout'))
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }
}
