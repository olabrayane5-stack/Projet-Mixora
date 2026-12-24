<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Support\Format;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_product_page_displays_details_and_meta_tags(): void
    {
        $product = Product::query()->where('slug', 'creme-eclat-visage')->firstOrFail();

        $response = $this->get(route('product.show', $product));

        $response->assertOk();
        $response->assertSee('Crème éclat visage');
        $response->assertSee('MIXORA Beauté');
        $response->assertSee('12 000 FCFA');
        $response->assertSee('15 000 FCFA');
        $response->assertSee('-20 %');
        $response->assertSee('Unité : pot');
        $response->assertSee('En stock (14)');
        $response->assertSee('Ajouter au panier');
        $response->assertSee('Commander sur WhatsApp');
        $response->assertSee('Description');
        $response->assertSee('Crème hydratante pour un teint lumineux au quotidien.');

        // Référencement : titre, description, Open Graph.
        $response->assertSee('<title>Crème éclat visage — Beauté | MIXORA</title>', false);
        $response->assertSee('<meta name="description" content="Crème hydratante pour un teint lumineux au quotidien.', false);
        $response->assertSee('<meta property="og:type" content="product">', false);
        $response->assertSee('<meta property="og:title" content="Crème éclat visage — MIXORA">', false);
        $response->assertSee('<meta property="og:url" content="'.route('product.show', $product).'">', false);
        // Le visuel de démonstration sert d'image Open Graph.
        $response->assertSee('<meta property="og:image" content="http://localhost/storage/products/demo-creme-eclat-visage.webp">', false);

        // Quantité limitée au stock.
        $response->assertSee('id="quantity"', false);
        $response->assertSee('max="14"', false);
        $response->assertSee('Quantité maximale : 14', false);
    }

    public function test_whatsapp_button_has_a_prefilled_message_with_the_product_name(): void
    {
        $product = Product::query()->where('slug', 'creme-eclat-visage')->firstOrFail();

        $expected = Format::whatsapp(
            '22990000000',
            'Bonjour MIXORA, je souhaite commander « Crème éclat visage » (12 000 FCFA). '.route('product.show', $product)
        );

        $this->get(route('product.show', $product))->assertSee($expected, false);
    }

    public function test_similar_products_come_from_the_same_category_and_exclude_out_of_stock(): void
    {
        $product = Product::query()->where('slug', 'creme-eclat-visage')->firstOrFail();

        $response = $this->get(route('product.show', $product));

        $similar = $response->viewData('similarProducts')->pluck('name')->all();
        $this->assertEqualsCanonicalizing(['Savon karité', 'Huile de coco'], $similar);

        $response->assertSee('Vous aimerez aussi');
        $response->assertSee('Savon karité');
        $response->assertSee('Huile de coco');
        $response->assertDontSee('Baume à lèvres');
        $response->assertDontSee('Bougie vanille');

        // Maquette 03 : les cartes « Vous aimerez aussi » mènent à la fiche, sans bouton « Ajouter ».
        $response->assertSee(route('product.show', 'savon-karite'), false);
        $response->assertDontSee('Ajouter Savon karité au panier');
        $response->assertDontSee('Ajouter Huile de coco au panier');
    }

    public function test_low_stock_is_highlighted(): void
    {
        // Ventilateur : stock 4, seuil de stock faible = 5.
        $this->get(route('product.show', 'ventilateur-rechargeable'))
            ->assertOk()
            ->assertSee('Plus que 4 en stock');
    }

    public function test_out_of_stock_product_disappears_from_the_shop_until_restocked(): void
    {
        $product = Product::query()->where('slug', 'baume-a-levres')->firstOrFail();

        // Stock 0 : fiche introuvable, absent de la boutique, du rayon et du plan du site.
        $this->get(route('product.show', $product))->assertNotFound();

        $this->get(route('shop.category', 'beaute'))
            ->assertOk()
            ->assertDontSee('Baume à lèvres')
            ->assertDontSee('Épuisé');

        $this->get(route('shop.index'))
            ->assertOk()
            ->assertDontSee('Baume à lèvres')
            ->assertDontSee('Épuisé');

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertDontSee(route('product.show', $product), false);

        // Consulté puis tombé en rupture : il disparaît aussi des « Vus récemment ».
        $this->get(route('product.show', 'savon-karite'))->assertOk();
        Product::query()->where('slug', 'savon-karite')->update(['stock' => 0]);
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Vus récemment');

        // Réapprovisionné : il réapparaît automatiquement avec son formulaire de commande.
        $product->update(['stock' => 8]);

        $this->get(route('product.show', $product))
            ->assertOk()
            ->assertSee('Baume à lèvres')
            ->assertSee('En stock (8)')
            ->assertSee('Ajouter au panier');

        $this->get(route('shop.index'))
            ->assertOk()
            ->assertSee('Baume à lèvres')
            ->assertSee('Ajouter Baume à lèvres au panier');
    }

    public function test_hidden_products_and_products_of_hidden_categories_return_404(): void
    {
        $beaute = Category::query()->where('slug', 'beaute')->firstOrFail();

        $hiddenProduct = Product::query()->create([
            'category_id' => $beaute->id,
            'name' => 'Produit masqué',
            'slug' => 'produit-masque',
            'price' => 5000,
            'stock' => 5,
            'unit' => 'pièce',
            'description' => 'Masqué.',
            'is_visible' => false,
            'is_new' => false,
        ]);

        $hiddenCategory = Category::query()->create([
            'name' => 'Rayon Invisible',
            'slug' => 'rayon-invisible',
            'sort_order' => 99,
            'is_visible' => false,
        ]);

        $productInHiddenCategory = Product::query()->create([
            'category_id' => $hiddenCategory->id,
            'name' => 'Produit caché',
            'slug' => 'produit-cache',
            'price' => 5000,
            'stock' => 5,
            'unit' => 'pièce',
            'description' => 'Caché.',
            'is_visible' => true,
            'is_new' => false,
        ]);

        $this->get(route('product.show', $hiddenProduct))->assertNotFound();
        $this->get(route('product.show', $productInHiddenCategory))->assertNotFound();
        $this->get(route('product.show', 'produit-inexistant'))->assertNotFound();
    }

    public function test_product_can_be_shared_on_whatsapp(): void
    {
        $this->get(route('product.show', 'creme-eclat-visage'))
            ->assertOk()
            ->assertSee('Partager ce produit sur WhatsApp')
            ->assertSee('wa.me/?text=', false)
            ->assertSee(rawurlencode('Crème éclat visage'), false);
    }

    public function test_promotion_savings_are_shown_on_the_product_page(): void
    {
        // Crème : 15 000 → 12 000.
        $this->get(route('product.show', 'creme-eclat-visage'))
            ->assertOk()
            ->assertSee('Vous économisez 3 000 FCFA');
    }

    public function test_recently_viewed_products_are_shown(): void
    {
        $this->get(route('product.show', 'creme-eclat-visage'))->assertOk();

        // Sur une fiche d'un autre rayon : la crème est rappelée, la fiche courante exclue.
        $this->get(route('product.show', 'robe-pagne-elegante'))
            ->assertOk()
            ->assertSee('Vus récemment')
            ->assertSee('Crème éclat visage');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Vus récemment')
            ->assertSee('Robe pagne élégante');
    }

    public function test_hidden_recently_viewed_products_are_not_shown(): void
    {
        $savon = Product::query()->where('slug', 'savon-karite')->firstOrFail();

        $this->get(route('product.show', $savon))->assertOk();

        $savon->update(['is_visible' => false]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Vus récemment');
    }

    public function test_product_page_shows_delivery_payment_info_and_structured_data(): void
    {
        $product = Product::query()->where('slug', 'creme-eclat-visage')->firstOrFail();

        $response = $this->get(route('product.show', $product));

        $response->assertOk();
        // Zones réelles des réglages.
        $response->assertSee('Porto-Novo 1 000 FCFA', false);
        $response->assertSee('Cotonou 1 500 FCFA', false);
        // Moyens de paiement actifs uniquement.
        $response->assertSee('MTN MoMo');
        $response->assertSee('Celtis Money');
        $response->assertSee('À la livraison');
        $response->assertSee('En magasin');
        $response->assertDontSee('PayPal');
        // Données structurées schema.org du produit.
        $response->assertSee('"@type":"Product"', false);
        $response->assertSee('"priceCurrency":"XOF"', false);
        $response->assertSee('"availability":"https://schema.org/InStock"', false);
    }

    public function test_gallery_shows_at_most_five_images_and_sets_the_open_graph_image(): void
    {
        $product = Product::query()->where('slug', 'bougie-vanille')->firstOrFail();
        $product->images()->delete(); // on teste la galerie seule, sans le visuel de démonstration

        for ($i = 1; $i <= 6; $i++) {
            ProductImage::query()->create([
                'product_id' => $product->id,
                'path' => 'products/bougie-'.$i.'.jpg',
                'sort_order' => $i,
            ]);
        }

        $response = $this->get(route('product.show', $product));

        $response->assertOk();
        $response->assertViewHas('images', fn ($images) => $images->count() === 5);

        // La première photo sert d'image principale et d'image Open Graph.
        $response->assertSee('storage/products/bougie-1.jpg', false);
        $response->assertSee('<meta property="og:image" content="http://localhost/storage/products/bougie-1.jpg">', false);
        $response->assertSee('Afficher la photo 5');
        $response->assertDontSee('Afficher la photo 6');
        $response->assertDontSee('storage/products/bougie-6.jpg', false);
        // Les cartes « similaires » affichent le visuel de démonstration du produit.
        $response->assertSee('storage/products/demo-coussin-decoratif.webp', false);
        $response->assertDontSee('Photo à venir');

        // La photo principale est affichée en premier, sans x-cloak ; les autres sont masquées au départ.
        $response->assertSee('alt="Bougie vanille — photo 1"', false);
        $response->assertSee('alt="Bougie vanille — photo 5"', false);
        $response->assertSee('x-cloak', false);
    }

    public function test_demo_visuals_are_attached_to_every_seeded_product_once(): void
    {
        $this->assertSame(14, Product::query()->has('images')->count());

        // Rejouer le seeder ne crée pas de doublon.
        $this->seed(\Database\Seeders\ProductSeeder::class);

        $product = Product::query()->where('slug', 'robe-pagne-elegante')->firstOrFail();
        $this->assertCount(1, $product->images);
        $this->assertSame('products/demo-robe-pagne-elegante.webp', $product->images->first()->path);
        $this->assertTrue(Storage::disk('public')->exists('products/demo-robe-pagne-elegante.webp'));

        $this->get(route('product.show', $product))
            ->assertOk()
            ->assertSee('storage/products/demo-robe-pagne-elegante.webp', false);

        // Un produit qui a déjà ses vraies photos ne reçoit pas de visuel de démonstration.
        $savon = Product::query()->where('slug', 'savon-karite')->firstOrFail();
        $savon->images()->delete();
        $savon->images()->create(['path' => 'products/vraie-photo.jpg', 'sort_order' => 1]);

        $this->seed(\Database\Seeders\ProductSeeder::class);

        $this->assertSame(['products/vraie-photo.jpg'], $savon->fresh()->images->pluck('path')->all());
    }
}
