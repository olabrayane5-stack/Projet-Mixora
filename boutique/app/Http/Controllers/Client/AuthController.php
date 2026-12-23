<?php

namespace App\Http\Controllers\Client;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Mail\WelcomeMail;
use App\Models\Order;
use App\Models\User;
use App\Support\Format;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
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

        $authenticated = Auth::attempt([
            $field => $value,
            'password' => $validated['password'],
            'is_active' => true,
        ], $request->boolean('remember'));

        if (! $authenticated) {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Email/téléphone ou mot de passe incorrect.']);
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
        Mail::to($user->email)->send(new WelcomeMail($user));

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
     * Rattache les commandes passées en invité avec le même email au compte cliente.
     */
    private function attachGuestOrders(User $user): void
    {
        if ($user->role !== UserRole::Client || ! $user->email) {
            return;
        }

        Order::query()
            ->whereNull('user_id')
            ->where('email', $user->email)
            ->update(['user_id' => $user->id]);
    }
}
