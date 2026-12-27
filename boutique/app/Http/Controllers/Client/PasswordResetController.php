<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Throwable;

/**
 * Mot de passe oublié côté cliente (lien envoyé par email, MAIL_MAILER=log en local).
 */
class PasswordResetController extends Controller
{
    public function showForgot(): View
    {
        return view('client.auth.forgot-password');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
        ], [
            'email.required' => 'Indiquez votre adresse email.',
            'email.email' => 'Adresse email invalide.',
        ], [
            'email' => 'email',
        ]);

        try {
            $status = Password::sendResetLink($request->only('email'));
        } catch (Throwable $exception) {
            // Transport email en panne : message clair au lieu d'une erreur 500.
            Log::error('Échec de l\'envoi du lien de réinitialisation.', [
                'email' => (string) $request->input('email'),
                'error' => $exception->getMessage(),
            ]);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Le service d\'email est momentanément indisponible. Réessayez plus tard ou contactez le magasin sur WhatsApp.']);
        }

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('success', 'Un lien de réinitialisation vous a été envoyé par email.');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => 'Aucun compte ne correspond à cette adresse email.']);
    }

    public function showReset(Request $request, string $token): View
    {
        return view('client.auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ], [
            'email.required' => 'Indiquez votre adresse email.',
            'email.email' => 'Adresse email invalide.',
            'password.required' => 'Choisissez un nouveau mot de passe.',
            'password.confirmed' => 'La confirmation ne correspond pas au mot de passe.',
        ], [
            'email' => 'email',
            'password' => 'mot de passe',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
                Auth::login($user);
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))->withErrors([
                'email' => 'Ce lien de réinitialisation est invalide ou expiré. Demandez-en un nouveau.',
            ]);
        }

        return redirect()
            ->route('account.index')
            ->with('success', 'Votre mot de passe a été réinitialisé. Vous êtes connectée.');
    }
}
