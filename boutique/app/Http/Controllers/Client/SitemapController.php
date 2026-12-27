<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Http\Response;

/**
 * Plan du site (sitemap.xml) et robots.txt pour les moteurs de recherche.
 */
class SitemapController extends Controller
{
    public function index(): Response
    {
        $urls = [
            ['loc' => route('home'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => route('shop.index'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => route('shop.categories'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('contact'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['loc' => route('orders.track'), 'priority' => '0.5', 'changefreq' => 'monthly'],
        ];

        foreach (Category::query()->visible()->ordered()->get() as $category) {
            $urls[] = [
                'loc' => route('shop.category', $category),
                'lastmod' => $category->updated_at?->toAtomString(),
                'priority' => '0.8',
                'changefreq' => 'weekly',
            ];
        }

        foreach (Product::query()->available()->whereHas('category', fn ($query) => $query->visible())->orderByDesc('updated_at')->get() as $product) {
            $urls[] = [
                'loc' => route('product.show', $product),
                'lastmod' => $product->updated_at?->toAtomString(),
                'priority' => '0.7',
                'changefreq' => 'weekly',
            ];
        }

        foreach (Page::query()->orderBy('id')->get() as $page) {
            $urls[] = [
                'loc' => route('pages.show', $page),
                'lastmod' => $page->updated_at?->toAtomString(),
                'priority' => '0.4',
                'changefreq' => 'monthly',
            ];
        }

        return response()
            ->view('sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $content = implode("\n", [
            'User-agent: *',
            'Disallow: /'.config('mixora.admin_path', 'admin'),
            'Disallow: /compte',
            'Disallow: /panier',
            'Disallow: /commander',
            '',
            'Sitemap: '.url('/sitemap.xml'),
            '',
        ]);

        return response($content)->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
