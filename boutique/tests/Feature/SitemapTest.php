<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_sitemap_lists_public_urls(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/xml; charset=UTF-8');

        $response->assertSee(route('home'), false);
        $response->assertSee(route('shop.index'), false);
        $response->assertSee(route('shop.categories'), false);
        $response->assertSee(route('contact'), false);
        $response->assertSee(route('shop.category', 'beaute'), false);
        $response->assertSee(route('product.show', 'creme-eclat-visage'), false);
        // Produit en rupture (stock 0) : absent du sitemap.
        $response->assertDontSee(route('product.show', 'baume-a-levres'), false);
        $response->assertSee(route('pages.show', 'cgv'), false);
        $response->assertSee('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', false);
    }

    public function test_hidden_products_and_categories_are_not_in_the_sitemap(): void
    {
        $creme = Product::query()->where('slug', 'creme-eclat-visage')->firstOrFail();
        $creme->update(['is_visible' => false]);

        $hidden = Category::query()->create([
            'name' => 'Rayon Invisible',
            'slug' => 'rayon-invisible',
            'sort_order' => 99,
            'is_visible' => false,
        ]);

        Product::query()->create([
            'category_id' => $hidden->id,
            'name' => 'Produit caché',
            'slug' => 'produit-cache-sitemap',
            'price' => 1000,
            'stock' => 1,
            'unit' => 'pièce',
            'is_visible' => true,
            'is_new' => false,
        ]);

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertDontSee(route('product.show', $creme), false);
        $response->assertDontSee(route('shop.category', $hidden), false);
        $response->assertDontSee(route('product.show', 'produit-cache-sitemap'), false);
    }

    public function test_robots_txt_points_to_the_sitemap(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/plain; charset=UTF-8');
        $response->assertSee('User-agent: *', false);
        $response->assertSee('Disallow: /'.config('mixora.admin_path', 'admin'), false);
        $response->assertSee('Sitemap: '.url('/sitemap.xml'), false);
    }
}
