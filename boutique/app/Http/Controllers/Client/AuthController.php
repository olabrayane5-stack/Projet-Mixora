<?php

namespace App\Http\Controllers\Client;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Mail\WelcomeMail;
use App\Models\Order;
use App\Models\User;
use App\Support\Format;
use App\Support\SafeMail;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Connexion / inscription des clientes (le compte reste facultatif pour commander).
 */
class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('client.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'Indiquez votre email ou votre téléphone.',
            'password.required' => 'Indiquez votre mot de passe.',
        ], [
            'login' => 'email ou téléphone',
            'password' => 'mot de passe',
        ]);

        $login = trim($validated['login']);
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $value = $field === 'email' ? mb_strtolower($login) : (Format::normalizePhone($login) ?? $login);

        $user = User::query()->where($field, $value)->first();

        // Messages distincts : compte inexistant, compte désactivé ou mot de passe erroné.
        if ($user === null) {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Aucun compte ne correspond à cet email ou ce numéro. Vérifiez votre saisie ou créez un compte.']);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Ce compte est désactivé. Contactez le magasin pour le réactiver.']);
        }

        $authenticated = Auth::attempt([
            $field => $value,
            'password' => $validated['password'],
            'is_active' => true,
        ], $request->boolean('remember'));

        if (! $authenticated) {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Mot de passe incorrect. Utilisez « Mot de passe oublié ? » pour le retrouver.']);
        }

        $request->session()->regenerate();
        $this->attachGuestOrders($request->user());

        return redirect()
            ->intended(route('account.index'))
            ->with('success', 'Bonjour '.Str::before($request->user()->name, ' ').' !');
    }

    public function showRegister(): View
    {
        return view('client.auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $normalizedPhone = filled($request->input('phone'))
            ? (Format::normalizePhone((string) $request->input('phone')) ?? trim((string) $request->input('phone')))
            : null;
        $request->merge(['phone' => $normalizedPhone]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ], [
            'name.required' => 'Indiquez votre nom complet.',
            'name.min' => 'Le nom complet doit contenir au moins 3 caractères.',
            'name.max' => 'Le nom complet est trop long (120 caractères maximum).',
            'email.required' => 'Indiquez votre adresse email.',
            'email.email' => 'Adresse email invalide.',
            'email.unique' => 'Un compte existe déjà avec cette adresse email. Connectez-vous plutôt.',
            'phone.unique' => 'Ce numéro de téléphone est déjà utilisé par un autre compte.',
            'password.required' => 'Choisissez un mot de passe.',
            'password.confirmed' => 'La confirmation ne correspond pas au mot de passe.',
        ], [
            'name' => 'nom complet',
            'email' => 'email',
            'phone' => 'téléphone',
            'password' => 'mot de passe',
        ]);

        $user = User::query()->create([
            'name' => trim($validated['name']),
            'email' => mb_strtolower(trim($validated['email'])),
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
            'role' => UserRole::Client->value,
            'is_active' => true,
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $this->attachGuestOrders($user);
        SafeMail::send($user->email, new WelcomeMail($user), 'bienvenue '.$user->email);

        return redirect()
            ->route('account.index')
            ->with('success', 'Votre compte a été créé. Bonjour '.Str::before($user->name, ' ').' !');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('info', 'Vous êtes déconnectée.');
    }

    /**
     * Rattache les commandes invitées au compte cliente uniquement quand
     * l'email ET le téléphone correspondent à ceux du compte : sans
     * vérification d'email, le seul email permettrait à un tiers de
     * réclamer les commandes d'une autre personne.
     */
    private function attachGuestOrders(User $user): void
    {
        if ($user->role !== UserRole::Client || ! $user->email || ! $user->phone) {
            return;
        }

        $phone = Format::normalizePhone($user->phone);

        if ($phone === null) {
            return;
        }

        $orders = Order::query()
            ->whereNull('user_id')
            ->where('email', mb_strtolower(trim($user->email)))
            ->whereNotNull('phone')
            ->get();

        foreach ($orders as $order) {
            if (Format::normalizePhone($order->phone) === $phone) {
                $order->update(['user_id' => $user->id]);
            }
        }
    }
}
