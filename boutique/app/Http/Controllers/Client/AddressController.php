<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\AddressRequest;
use App\Models\Address;
use App\Models\Zone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Carnet d'adresses de la cliente.
 */
class AddressController extends Controller
{
    public function index(Request $request): View
    {
        return view('client.account.addresses', [
            'addresses' => $request->user()->addresses()->with('zone')->latest()->get(),
            'zones' => Zone::query()->active()->orderBy('id')->get(),
        ]);
    }

    public function store(AddressRequest $request): RedirectResponse
    {
        $request->user()->addresses()->create($request->addressData());

        return back()->with('success', 'Adresse ajoutée à votre carnet.');
    }

    public function edit(Request $request, Address $address): View
    {
        abort_unless($address->user_id === $request->user()->id, 404);

        return view('client.account.address-edit', [
            'address' => $address,
            'zones' => Zone::query()->active()->orderBy('id')->get(),
        ]);
    }

    public function update(AddressRequest $request, Address $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 404);

        $address->update($request->addressData());

        return back()->with('success', 'Adresse mise à jour.');
    }

    public function destroy(Request $request, Address $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 404);

        $address->delete();

        return back()->with('success', 'Adresse supprimée.');
    }
}
