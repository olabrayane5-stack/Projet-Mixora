<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Page;
use App\Models\Zone;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class PageController extends Controller
{
    public function show(Page $page): View
    {
        $legalSlugs = ['mentions-legales', 'cgv', 'politique-confidentialite', 'retours-remboursements'];

        return view('client.pages.show', [
            'page' => $page,
            'content' => $page->displayContent(),
            'isLegal' => in_array($page->slug, $legalSlugs, true),
            'faqSections' => $page->slug === 'faq' ? $page->faqSections() : [],
            'categories' => $page->slug === 'a-propos'
                ? Category::query()
                    ->visible()
                    ->ordered()
                    ->withCount(['products' => fn (Builder $query) => $query->available()])
                    ->get()
                : collect(),
            'zones' => $page->slug === 'a-propos'
                ? Zone::query()->active()->orderBy('fee')->get()
                : collect(),
        ]);
    }
}
