<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Support\ImageUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageVariantsTest extends TestCase
{
    use RefreshDatabase;

    public function test_upload_generates_webp_variants_and_srcset(): void
    {
        Storage::fake('public');

        $path = ImageUpload::store(UploadedFile::fake()->image('photo.jpg', 1200, 900), 'products');

        $this->assertStringEndsWith('.webp', $path);
        $thumb = ImageUpload::variantPath($path, 480);
        $medium = ImageUpload::variantPath($path, 1000);

        Storage::disk('public')->assertExists($path);
        Storage::disk('public')->assertExists($thumb);
        Storage::disk('public')->assertExists($medium);

        $image = new ProductImage(['path' => $path]);

        $this->assertStringContainsString($thumb, $image->thumbUrl());
        $this->assertStringContainsString($thumb.' 480w', $image->srcset());
        $this->assertStringContainsString($medium.' 1000w', $image->srcset());
        $this->assertStringContainsString($path.' 1200w', $image->srcset());

        ImageUpload::delete($path);

        Storage::disk('public')->assertMissing($path);
        Storage::disk('public')->assertMissing($thumb);
        Storage::disk('public')->assertMissing($medium);
    }

    public function test_command_generates_missing_variants_for_existing_images(): void
    {
        Storage::fake('public');

        $category = Category::query()->create([
            'name' => 'Beauté',
            'slug' => 'beaute',
            'sort_order' => 1,
            'is_visible' => true,
        ]);

        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Savon karité',
            'slug' => 'savon-karite',
            'price' => 3500,
            'stock' => 10,
            'unit' => 'pièce',
            'is_visible' => true,
        ]);

        $source = imagecreatetruecolor(1200, 900);
        ob_start();
        imagewebp($source, null, 82);
        $contents = (string) ob_get_clean();
        imagedestroy($source);

        Storage::disk('public')->put('products/ancienne.webp', $contents);
        $product->images()->create(['path' => 'products/ancienne.webp', 'sort_order' => 1]);

        $this->artisan('images:variants')->assertSuccessful();

        Storage::disk('public')->assertExists('products/ancienne.webp');
        Storage::disk('public')->assertExists('products/ancienne-480.webp');
        Storage::disk('public')->assertExists('products/ancienne-1000.webp');
    }

    public function test_product_page_uses_thumbnail_and_srcset(): void
    {
        Storage::fake('public');

        $path = ImageUpload::store(UploadedFile::fake()->image('photo.jpg', 1200, 900), 'products');

        $category = Category::query()->create([
            'name' => 'Beauté',
            'slug' => 'beaute',
            'sort_order' => 1,
            'is_visible' => true,
        ]);

        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Savon karité',
            'slug' => 'savon-karite',
            'price' => 3500,
            'stock' => 10,
            'unit' => 'pièce',
            'is_visible' => true,
        ]);

        $product->images()->create(['path' => $path, 'sort_order' => 1]);

        $response = $this->get(route('product.show', $product));

        $response->assertOk();
        $response->assertSee('-480.webp 480w', false);
        $response->assertSee('-1000.webp 1000w', false);
        $response->assertSee('sizes="(min-width: 1024px) 560px, 100vw"', false);
    }
}
