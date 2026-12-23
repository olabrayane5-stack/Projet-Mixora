<?php

namespace App\Http\Controllers\Client;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Zone;
use App\Support\Store;
use Illuminate\Contracts\View\View;

/**
 * Page Contact / magasin (maquette 11) : coordonnées, horaires, WhatsApp, réseaux,
 * zones de livraison et moyens de paiement actifs.
 */
class ContactController extends Controller
{
    public function index(): View
    {
        $activePayments = Store::info()['payment_methods'];

        return view('client.contact', [
            'zones' => Zone::query()->active()->orderBy('fee')->get(),
            'paymentMethods' => array_values(array_filter(
                PaymentMethod::cases(),
                fn (PaymentMethod $method) => in_array($method->value, $activePayments, true)
            )),
        ]);
    }
}
