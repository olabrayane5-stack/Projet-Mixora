<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Store;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

/**
 * Reçu de commande en PDF (accès par URL signée uniquement, générée depuis
 * la confirmation ou le suivi après vérification référence + téléphone).
 */
class OrderReceiptController extends Controller
{
    public function show(Order $order): Response
    {
        $order->load(['items', 'zone']);

        $pdf = Pdf::loadView('pdf.receipt', [
            'order' => $order,
            'store' => Store::info(),
        ])->setPaper('a4');

        return $pdf->download('recu-'.$order->reference.'.pdf');
    }
}
