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

    private function guestOrder(string $email, string $reference = 'CMD-20261223-0001', string $phone = '0197000000'): Order
    {
        $zone = Zone::query()->where('name', 'Porto-Novo')->firstOrFail();

        return Order::query()->create([
            'reference' => $reference,
            'customer_name' => 'Adjoa Invitée',
            'phone' => $phone,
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
        ])->assertSessionHasErrors(['login' => 'Mot de passe incorrect. Utilisez « Mot de passe oublié ? » pour le retrouver.']);

        $this->assertGuest();

        $this->post(route('account.login.submit'), [
            'login' => 'inconnu@example.bj',
            'password' => 'Mixora2026!',
        ])->assertSessionHasErrors(['login' => 'Aucun compte ne correspond à cet email ou ce numéro. Vérifiez votre saisie ou créez un compte.']);

        $this->assertGuest();

        $this->customer(['email' => 'inactive@example.bj', 'phone' => null, 'is_active' => false]);

        $this->post(route('account.login.submit'), [
            'login' => 'inactive@example.bj',
            'password' => 'Mixora2026!',
        ])->assertSessionHasErrors(['login' => 'Ce compte est désactivé. Contactez le magasin pour le réactiver.']);

        $this->assertGuest();
    }

    public function test_logged_in_customer_is_redirected_away_from_the_login_page(): void
    {
        $this->actingAs($this->customer())
            ->get(route('account.login'))
            ->assertRedirect(route('account.index'));
    }

    public function test_guest_orders_with_the_same_email_and_phone_are_attached_on_registration_and_login(): void
    {
        $registrationOrder = $this->guestOrder('adjoa@example.bj');

        $this->post(route('account.register.submit'), [
            'name' => 'Adjoa Sossou',
            'email' => 'adjoa@example.bj',
            'phone' => '+229 01 97 00 00 00',
            'password' => 'Mixora2026!',
            'password_confirmation' => 'Mixora2026!',
        ])->assertRedirect(route('account.index'));

        $this->assertSame(auth()->id(), $registrationOrder->refresh()->user_id);

        // Nouvelle commande invitée, puis connexion avec le même email et le même téléphone.
        $this->post(route('account.logout'));

        $loginOrder = $this->guestOrder('adjoa@example.bj', 'CMD-20261223-0002');

        $this->post(route('account.login.submit'), [
            'login' => 'adjoa@example.bj',
            'password' => 'Mixora2026!',
        ]);

        $this->assertNotNull($loginOrder->refresh()->user_id);
    }

    public function test_guest_orders_without_matching_phone_are_not_attached(): void
    {
        // Même email mais téléphone d'une autre personne : la commande reste protégée.
        $otherPhoneOrder = $this->guestOrder('adjoa@example.bj', 'CMD-20261223-0001', '0197554433');

        $this->post(route('account.register.submit'), [
            'name' => 'Adjoa Sossou',
            'email' => 'adjoa@example.bj',
            'phone' => '+229 01 97 00 00 00',
            'password' => 'Mixora2026!',
            'password_confirmation' => 'Mixora2026!',
        ])->assertRedirect(route('account.index'));

        $this->assertNull($otherPhoneOrder->refresh()->user_id);

        // Compte sans téléphone : aucun rattachement possible.
        $this->post(route('account.logout'));

        $noPhoneOrder = $this->guestOrder('sans-telephone@example.bj', 'CMD-20261223-0002');
        $noPhoneCustomer = $this->customer([
            'name' => 'Sans Téléphone',
            'email' => 'sans-telephone@example.bj',
            'phone' => null,
        ]);

        $this->post(route('account.login.submit'), [
            'login' => $noPhoneCustomer->email,
            'password' => 'Mixora2026!',
        ])->assertRedirect(route('account.index'));

        $this->assertNull($noPhoneOrder->refresh()->user_id);
    }

    public function test_guest_orders_with_wrong_phone_are_not_attached_on_login(): void
    {
        $customer = $this->customer();
        $order = $this->guestOrder('adjoa@example.bj', 'CMD-20261223-0003', '0197554433');

        $this->post(route('account.login.submit'), [
            'login' => $customer->email,
            'password' => 'Mixora2026!',
        ])->assertRedirect(route('account.index'));

        $this->assertNull($order->refresh()->user_id);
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
