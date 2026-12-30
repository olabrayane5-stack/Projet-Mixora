<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
        // Les tests admin partent d'un catalogue sans photos (les visuels de démonstration sont testés à part).
        ProductImage::query()->delete();
    }

    private function owner(): User
    {
        return User::query()->where('email', 'irene@mixora.bj')->firstOrFail();
    }

    private function product(string $slug): Product
    {
        return Product::query()->where('slug', $slug)->firstOrFail();
    }

    private function category(string $slug): Category
    {
        return Category::query()->where('slug', $slug)->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function productPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Produit de test',
            'category_id' => $this->category('beaute')->id,
            'price' => 5000,
            'old_price' => 7000,
            'stock' => 8,
            'unit' => 'flacon',
            'description' => 'Une description de test.',
            'is_visible' => '1',
            'is_new' => '1',
        ], $overrides);
    }

    public function test_products_index_lists_and_filters_products(): void
    {
        $response = $this->actingAs($this->owner())->get(route('admin.products.index'));

        $response->assertOk();
        $response->assertSee('Crème éclat visage');
        $response->assertSee('Nouveau produit');
        $response->assertSee('Importer des produits (CSV)');
        $response->assertSee(route('admin.products.export'), false);
        $response->assertSee(route('admin.products.template'), false);

        // Recherche par nom.
        $this->actingAs($this->owner())
            ->get(route('admin.products.index', ['q' => 'Baume']))
            ->assertOk()
            ->assertSee('Baume à lèvres')
            ->assertDontSee('Crème éclat visage');

        // Filtre rayon.
        $this->actingAs($this->owner())
            ->get(route('admin.products.index', ['rayon' => $this->category('mode')->id]))
            ->assertOk()
            ->assertSee('Robe pagne élégante')
            ->assertDontSee('Baume à lèvres');

        // Filtre statut : rupture.
        $this->actingAs($this->owner())
            ->get(route('admin.products.index', ['statut' => 'rupture']))
            ->assertOk()
            ->assertSee('Baume à lèvres')
            ->assertDontSee('Crème éclat visage');

        // Filtre « Visible » : uniquement les produits en ligne ET en stock (comme sur la boutique).
        $this->actingAs($this->owner())
            ->get(route('admin.products.index', ['statut' => 'visible']))
            ->assertOk()
            ->assertSee('Crème éclat visage')
            ->assertDontSee('Baume à lèvres');

        // Filtre sans résultat.
        $this->actingAs($this->owner())
            ->get(route('admin.products.index', ['statut' => 'masque']))
            ->assertOk()
            ->assertSee('Aucun produit ne correspond');
    }

    public function test_owner_can_create_a_product_with_images(): void
    {
        $response = $this->actingAs($this->owner())->post(route('admin.products.store'), $this->productPayload([
            'name' => 'Nouveau produit test',
            'images' => [
                UploadedFile::fake()->image('photo-1.jpg', 600, 600),
                UploadedFile::fake()->image('photo-2.png', 600, 600),
            ],
        ]));

        $response->assertRedirect(route('admin.products.index'));
        $response->assertSessionHas('success');

        $product = Product::query()->where('slug', 'nouveau-produit-test')->firstOrFail();

        $this->assertSame('Nouveau produit test', $product->name);
        $this->assertSame(5000, $product->price);
        $this->assertSame(7000, $product->old_price);
        $this->assertSame(8, $product->stock);
        $this->assertSame('flacon', $product->unit);
        $this->assertTrue($product->is_visible);
        $this->assertTrue($product->is_new);
        $this->assertCount(2, $product->images);

        foreach ($product->images as $image) {
            Storage::disk('public')->assertExists($image->path);
            // Les photos envoyées sont converties en WebP compressé (J19).
            $this->assertStringEndsWith('.webp', $image->path);
        }
    }

    public function test_product_form_is_validated(): void
    {
        $this->actingAs($this->owner())
            ->post(route('admin.products.store'), [])
            ->assertSessionHasErrors(['name', 'category_id', 'price', 'stock', 'unit']);

        // Ancien prix inférieur au prix.
        $this->actingAs($this->owner())
            ->post(route('admin.products.store'), $this->productPayload(['price' => 5000, 'old_price' => 4000]))
            ->assertSessionHasErrors('old_price');

        // Slug déjà utilisé.
        $this->actingAs($this->owner())
            ->post(route('admin.products.store'), $this->productPayload(['slug' => 'creme-eclat-visage']))
            ->assertSessionHasErrors('slug');

        // Plus de 5 photos.
        $this->actingAs($this->owner())
            ->post(route('admin.products.store'), $this->productPayload([
                'images' => array_map(fn (int $i) => UploadedFile::fake()->image("photo-{$i}.jpg"), range(1, 6)),
            ]))
            ->assertSessionHasErrors('images');

        // Fichier non image.
        $this->actingAs($this->owner())
            ->post(route('admin.products.store'), $this->productPayload([
                'images' => [UploadedFile::fake()->create('document.pdf', 10, 'application/pdf')],
            ]))
            ->assertSessionHasErrors('images.0');

        $this->assertDatabaseCount('products', 14);
    }

    public function test_product_can_be_updated_without_breaking_its_slug_and_images_managed(): void
    {
        $product = $this->product('creme-eclat-visage');

        $oldImage = $product->images()->create(['path' => 'products/ancienne.jpg', 'sort_order' => 1]);
        $keptImage = $product->images()->create(['path' => 'products/gardee.jpg', 'sort_order' => 2]);
        Storage::disk('public')->put($oldImage->path, 'image');
        Storage::disk('public')->put($keptImage->path, 'image');

        $response = $this->actingAs($this->owner())->put(route('admin.products.update', $product), $this->productPayload([
            'name' => 'Crème éclat visage premium',
            'slug' => '',
            'old_price' => '',
            'remove_images' => [$oldImage->id],
            'images' => [UploadedFile::fake()->image('nouvelle.jpg', 600, 600)],
        ]));

        $response->assertRedirect(route('admin.products.index'));
        $response->assertSessionHas('success');

        $product->refresh();
        $this->assertSame('Crème éclat visage premium', $product->name);
        $this->assertSame('creme-eclat-visage', $product->slug);
        $this->assertNull($product->old_price);

        $this->assertDatabaseMissing('product_images', ['id' => $oldImage->id]);
        Storage::disk('public')->assertMissing($oldImage->path);
        Storage::disk('public')->assertExists($keptImage->path);
        $this->assertCount(2, $product->images()->get());
    }

    public function test_a_product_cannot_exceed_five_images_on_update(): void
    {
        $product = $this->product('savon-karite');

        for ($i = 1; $i <= 4; $i++) {
            $product->images()->create(['path' => "products/photo-{$i}.jpg", 'sort_order' => $i]);
        }

        $this->actingAs($this->owner())
            ->put(route('admin.products.update', $product), $this->productPayload([
                'images' => [
                    UploadedFile::fake()->image('a.jpg'),
                    UploadedFile::fake()->image('b.jpg'),
                ],
            ]))
            ->assertSessionHasErrors('images');

        $this->actingAs($this->owner())
            ->put(route('admin.products.update', $product), $this->productPayload([
                'images' => [UploadedFile::fake()->image('a.jpg')],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertCount(5, $product->images()->get());
    }

    public function test_product_can_be_hidden_and_duplicated(): void
    {
        $product = $this->product('savon-karite');
        $product->images()->create(['path' => 'products/savon.jpg', 'sort_order' => 1]);
        Storage::disk('public')->put('products/savon.jpg', 'image');

        $this->actingAs($this->owner())
            ->post(route('admin.products.toggle', $product))
            ->assertSessionHas('success');

        $this->assertFalse($product->refresh()->is_visible);

        $this->actingAs($this->owner())
            ->post(route('admin.products.toggle', $product))
            ->assertSessionHas('success');

        $this->assertTrue($product->refresh()->is_visible);

        $this->actingAs($this->owner())
            ->post(route('admin.products.duplicate', $product))
            ->assertRedirect();

        $copy = Product::query()->where('id', '!=', $product->id)->latest('id')->firstOrFail();

        $this->assertSame('Savon karité (copie)', $copy->name);
        $this->assertSame('savon-karite-copie', $copy->slug);
        $this->assertFalse($copy->is_visible);
        $this->assertFalse($copy->is_new);
        $this->assertCount(1, $copy->images);
        Storage::disk('public')->assertExists($copy->images->first()->path);
    }

    public function test_products_in_orders_cannot_be_deleted_but_others_can(): void
    {
        $ordered = $this->product('savon-karite');

        $order = Order::query()->create([
            'reference' => 'CMD-20261223-0001',
            'customer_name' => 'Adjoa Sossou',
            'phone' => '0197000000',
            'mode' => 'delivery',
            'subtotal' => 3500,
            'delivery_fee' => 1000,
            'total' => 4500,
            'payment_method' => 'cash_on_delivery',
            'payment_status' => 'en_attente',
            'status' => 'nouvelle',
        ]);
        $order->items()->create([
            'product_id' => $ordered->id,
            'product_name' => $ordered->name,
            'unit_price' => 3500,
            'qty' => 1,
            'line_total' => 3500,
        ]);

        $this->actingAs($this->owner())
            ->delete(route('admin.products.destroy', $ordered))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('products', ['id' => $ordered->id]);

        // Produit sans commande : suppression + photos effacées.
        $free = Product::query()->create([
            'category_id' => $this->category('kids')->id,
            'name' => 'Produit jetable',
            'slug' => 'produit-jetable',
            'price' => 1000,
            'stock' => 2,
            'unit' => 'pièce',
        ]);
        $image = $free->images()->create(['path' => 'products/jetable.jpg', 'sort_order' => 1]);
        Storage::disk('public')->put($image->path, 'image');

        $this->actingAs($this->owner())
            ->delete(route('admin.products.destroy', $free))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('products', ['id' => $free->id]);
        Storage::disk('public')->assertMissing('products/jetable.jpg');
    }

    public function test_products_can_be_exported_and_imported(): void
    {
        $export = $this->actingAs($this->owner())->get(route('admin.products.export'));

        $export->assertOk();
        $content = $export->streamedContent();
        $this->assertStringContainsString('id,name,category,slug,price,old_price,stock,unit,visible,created_at', $content);
        $this->assertStringContainsString('Crème éclat visage', $content);

        $template = $this->actingAs($this->owner())->get(route('admin.products.template'));
        $template->assertOk();
        $this->assertStringContainsString('name,category,price,old_price,stock,unit,description,visible,is_new', $template->streamedContent());

        $csv = "name,category,price,old_price,stock,unit,description,visible,is_new\n"
            ."Produit importé,Beauté,4500,,7,pièce,Description importée,1,0\n"
            ."Produit invalide,Rayon inconnu,1000,,1,pièce,,1,0\n";

        $response = $this->actingAs($this->owner())->post(route('admin.products.import'), [
            'file' => UploadedFile::fake()->createWithContent('produits.csv', $csv),
        ]);

        $response->assertRedirect(route('admin.products.index'));
        $response->assertSessionHas('success');
        $response->assertSessionHas('warning');

        $imported = Product::query()->where('slug', 'produit-importe')->firstOrFail();
        $this->assertSame(4500, $imported->price);
        $this->assertSame(7, $imported->stock);
        $this->assertTrue($imported->is_visible);
        $this->assertFalse($imported->is_new);
        $this->assertDatabaseMissing('products', ['slug' => 'produit-invalide']);

        // Deuxième import : le produit existe déjà, il est ignoré.
        $this->actingAs($this->owner())
            ->post(route('admin.products.import'), [
                'file' => UploadedFile::fake()->createWithContent('produits.csv', $csv),
            ])
            ->assertSessionHas('success');

        $this->assertSame(1, Product::query()->where('slug', 'produit-importe')->count());

        // Troisième import avec mise à jour : prix, ancien prix, stock et
        // description du produit existant sont remplacés, sans doublon.
        $updatedCsv = "name,category,price,old_price,stock,unit,description,visible,is_new\n"
            ."Produit importé,Beauté,3900,5200,9,pièce,Description mise à jour,1,1\n";

        $this->actingAs($this->owner())
            ->post(route('admin.products.import'), [
                'file' => UploadedFile::fake()->createWithContent('produits.csv', $updatedCsv),
                'update_existing' => '1',
            ])
            ->assertSessionHas('success');

        $this->assertSame(1, Product::query()->where('slug', 'produit-importe')->count());
        $imported->refresh();
        $this->assertSame(3900, $imported->price);
        $this->assertSame(5200, $imported->old_price);
        $this->assertSame(9, $imported->stock);
        $this->assertSame('Description mise à jour', $imported->description);
        $this->assertTrue($imported->is_new);
    }

    public function test_bulk_photo_import_matches_files_to_product_slugs_and_replaces_placeholders(): void
    {
        $savon = $this->product('savon-karite');

        // Visuel provisoire emoji (SVG au nom du slug) sur un produit de test.
        $placeholder = Product::query()->create([
            'category_id' => $this->category('beaute')->id,
            'name' => 'Produit Emoji',
            'slug' => 'produit-emoji',
            'price' => 1000,
            'stock' => 3,
            'unit' => 'pièce',
            'is_visible' => true,
        ]);
        Storage::disk('public')->put('products/produit-emoji.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');
        $placeholder->images()->create(['path' => 'products/produit-emoji.svg', 'sort_order' => 1]);

        $this->actingAs($this->owner())
            ->post(route('admin.products.photos.import'), [
                'photos' => [
                    UploadedFile::fake()->image('savon-karite.jpg'),
                    UploadedFile::fake()->image('produit-emoji.jpg'),
                    UploadedFile::fake()->image('produit-inconnu.jpg'),
                ],
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('warning');

        // Photo rattachée au savon par son nom de fichier.
        $this->assertSame(1, $savon->images()->count());
        Storage::disk('public')->assertExists($savon->images()->first()->path);

        // Le visuel emoji provisoire est remplacé par la vraie photo.
        $placeholder->refresh();
        $this->assertSame(1, $placeholder->images()->count());
        $this->assertStringEndsWith('.webp', $placeholder->images()->first()->path);
        Storage::disk('public')->assertMissing('products/produit-emoji.svg');
        Storage::disk('public')->assertExists($placeholder->images()->first()->path);
    }

    public function test_import_file_is_required_and_must_be_csv(): void
    {
        $this->actingAs($this->owner())
            ->post(route('admin.products.import'), [])
            ->assertSessionHasErrors('file');

        $this->actingAs($this->owner())
            ->post(route('admin.products.import'), [
                'file' => UploadedFile::fake()->create('produits.pdf', 10, 'application/pdf'),
            ])
            ->assertSessionHasErrors('file');
    }

    public function test_reader_cannot_manage_products(): void
    {
        $reader = User::query()->create([
            'name' => 'Lecteur Test',
            'email' => 'lecteur@mixora.bj',
            'password' => 'Mixora2026!',
            'role' => UserRole::Lecteur,
            'is_active' => true,
        ]);

        $product = $this->product('savon-karite');

        $this->actingAs($reader)->get(route('admin.products.index'))->assertForbidden();
        $this->actingAs($reader)->post(route('admin.products.store'), $this->productPayload())->assertForbidden();
        $this->actingAs($reader)->put(route('admin.products.update', $product), $this->productPayload())->assertForbidden();
        $this->actingAs($reader)->delete(route('admin.products.destroy', $product))->assertForbidden();
    }
}
