<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Format;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Espace « Mon compte » de la cliente (compte facultatif pour commander).
 */
class AccountController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        return view('client.account.index', [
            'user' => $user,
            'lastOrder' => $user->orders()->latest()->first(),
            'ordersCount' => $user->orders()->count(),
            'addressesCount' => $user->addresses()->count(),
        ]);
    }

    public function orders(): View
    {
        return view('client.account.orders', [
            'orders' => auth()->user()->orders()->withCount('items')->latest()->paginate(10),
        ]);
    }

    /**
     * Détail d'une commande de la cliente (propriétaire du compte ou même email).
     */
    public function order(Request $request, Order $order): View
    {
        $user = $request->user();

        $owns = $order->user_id === $user->id
            || ($order->email !== null && mb_strtolower($order->email) === mb_strtolower((string) $user->email));

        abort_unless($owns, 404);

        $order->load(['items', 'zone', 'statusHistories']);

        return view('client.account.order', [
            'order' => $order,
            'receiptUrl' => URL::temporarySignedRoute('orders.receipt', now()->addDays(30), ['order' => $order->reference]),
        ]);
    }

    public function editInfo(): View
    {
        return view('client.account.info', [
            'user' => auth()->user(),
        ]);
    }

    public function updateInfo(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->merge([
            'phone' => filled($request->input('phone'))
                ? (Format::normalizePhone((string) $request->input('phone')) ?? trim((string) $request->input('phone')))
                : null,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($user->id)],
        ], [
            'name.required' => 'Indiquez votre nom complet.',
            'name.min' => 'Le nom complet doit contenir au moins 3 caractères.',
            'name.max' => 'Le nom complet est trop long (120 caractères maximum).',
            'email.required' => 'Indiquez votre adresse email.',
            'email.email' => 'Adresse email invalide.',
            'email.unique' => 'Un autre compte utilise déjà cette adresse email.',
            'phone.unique' => 'Ce numéro de téléphone est déjà utilisé par un autre compte.',
        ], [
            'name' => 'nom complet',
            'email' => 'email',
            'phone' => 'téléphone',
        ]);

        $user->update([
            'name' => trim($validated['name']),
            'email' => mb_strtolower(trim($validated['email'])),
            'phone' => $validated['phone'] ?? null,
        ]);

        return redirect()
            ->route('account.info.edit')
            ->with('success', 'Vos informations ont été mises à jour.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ], [
            'current_password.required' => 'Indiquez votre mot de passe actuel.',
            'current_password.current_password' => 'Le mot de passe actuel est incorrect.',
            'password.required' => 'Indiquez le nouveau mot de passe.',
            'password.confirmed' => 'La confirmation ne correspond pas au nouveau mot de passe.',
        ], [
            'current_password' => 'mot de passe actuel',
            'password' => 'nouveau mot de passe',
        ]);

        $request->user()->update(['password' => $validated['password']]);

        return redirect()
            ->route('account.info.edit')
            ->with('success', 'Votre mot de passe a été modifié.');
    }
}
