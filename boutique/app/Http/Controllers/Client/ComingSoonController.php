<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * Pages du parcours client pas encore développées (compte J12).
 * Chaque méthode sera remplacée par le vrai contrôleur au moment prévu du plan.
 */
class ComingSoonController extends Controller
{
    public function account(): View
    {
        return $this->soon(
            'Votre compte arrive bientôt',
            "La commande invité reste possible : le compte cliente sera disponible à l'étape J12 du plan de développement."
        );
    }

    private function soon(string $title, string $message): View
    {
        return view('client.soon', [
            'title' => $title,
            'message' => $message,
        ]);
    }
}
