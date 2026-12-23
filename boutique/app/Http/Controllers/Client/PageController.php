<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function show(Page $page): View
    {
        $legalSlugs = ['mentions-legales', 'cgv', 'politique-confidentialite', 'retours-remboursements'];

        return view('client.pages.show', [
            'page' => $page,
            'isLegal' => in_array($page->slug, $legalSlugs, true),
        ]);
    }
}
