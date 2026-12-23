<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Format;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Suivi de commande sans compte (maquette 08) : référence + téléphone utilisé.
 */
class OrderTrackingController extends Controller
{
    public function index(Request $request): View
    {
        return view('client.orders.track', [
            'order' => null,
            'notFound' => null,
            'reference' => (string) $request->query('reference', ''),
            'phone' => '',
        ]);
    }

    public function search(Request $request): View
    {
        $validated = $request->validate([
            'reference' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:24'],
        ], [
            'reference.required' => 'Indiquez la référence de votre commande.',
            'reference.max' => 'La référence est trop longue.',
            'phone.required' => 'Indiquez le téléphone utilisé pour la commande.',
            'phone.max' => 'Le numéro de téléphone est trop long.',
        ], [
            'reference' => 'référence',
            'phone' => 'téléphone',
        ]);

        $reference = mb_strtoupper(trim($validated['reference']));
        $phone = Format::normalizePhone($validated['phone']);

        $order = Order::query()
            ->with(['items', 'statusHistories', 'zone'])
            ->where('reference', $reference)
            ->first();

        // Message identique que la référence existe ou non : on ne divulgue rien sans le bon téléphone.
        $notFound = 'Aucune commande ne correspond à cette référence et ce téléphone. Vérifiez les informations reçues à la commande.';

        if ($order === null || $phone === null || $order->phone !== $phone) {
            return view('client.orders.track', [
                'order' => null,
                'notFound' => $notFound,
                'reference' => $reference,
                'phone' => $validated['phone'],
            ]);
        }

        return view('client.orders.track', [
            'order' => $order,
            'notFound' => null,
            'reference' => $reference,
            'phone' => $validated['phone'],
            'receiptUrl' => URL::temporarySignedRoute('orders.receipt', now()->addDays(30), ['order' => $order->reference]),
        ]);
    }
}
