<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * Page Contact / magasin (maquette 11) : coordonnées, horaires, WhatsApp et réseaux.
 */
class ContactController extends Controller
{
    public function index(): View
    {
        return view('client.contact');
    }
}
