<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function owner(): User
    {
        return User::query()->where('email', 'irene@mixora.bj')->firstOrFail();
    }

    public function test_categories_index_lists_the_six_rayons(): void
    {
        $response = $this->actingAs($this->owner())->get(route('admin.categories.index'));

        $response->assertOk();
        $response->assertSee('Beauté');
        $response->assertSee('Mode');
        $response->assertSee('Nouveau rayon');
    }

    public function test_owner_can_create_a_category(): void
    {
        $response = $this->actingAs($this->owner())->post(route('admin.categories.store'), [
            'name' => 'Bijoux & Montres',
            'sort_order' => 7,
            'is_visible' => '1',
        ]);

        $response->assertRedirect(route('admin.categories.index'));
        $response->assertSessionHas('success');

        $category = Category::query()->where('name', 'Bijoux & Montres')->firstOrFail();

        $this->assertSame('bijoux-montres', $category->slug);
        $this->assertSame(7, $category->sort_order);
        $this->assertTrue($category->is_visible);
    }

    public function test_category_name_is_required_and_unique(): void
    {
        $this->actingAs($this->owner())
            ->post(route('admin.categories.store'), ['name' => '', 'sort_order' => 1])
            ->assertSessionHasErrors('name');

        $this->actingAs($this->owner())
            ->post(route('admin.categories.store'), ['name' => 'Beauté', 'sort_order' => 1])
            ->assertSessionHasErrors('name');
    }

    public function test_category_can_be_hidden(): void
    {
        $category = Category::query()->where('slug', 'kids')->firstOrFail();
        $this->assertTrue($category->is_visible);

        $response = $this->actingAs($this->owner())->put(route('admin.categories.update', $category), [
            'name' => 'Kids',
            'sort_order' => 5,
            'is_visible' => '0',
        ]);

        $response->assertRedirect(route('admin.categories.index'));

        $category->refresh();
        $this->assertFalse($category->is_visible);
        $this->assertSame('kids', $category->slug);

        // Le rayon masqué n'apparaît plus sur l'accueil.
        $this->get(route('home'))->assertOk()->assertDontSee('?rayon=kids', false);
    }

    public function test_category_name_can_be_updated_without_breaking_its_slug(): void
    {
        $category = Category::query()->where('slug', 'beaute')->firstOrFail();

        $this->actingAs($this->owner())->put(route('admin.categories.update', $category), [
            'name' => 'Beauté & Soins',
            'sort_order' => 1,
            'is_visible' => '1',
        ])->assertRedirect(route('admin.categories.index'));

        $category->refresh();
        $this->assertSame('Beauté & Soins', $category->name);
        $this->assertSame('beaute', $category->slug);
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $category = Category::query()->where('slug', 'beaute')->firstOrFail();

        $response = $this->actingAs($this->owner())->delete(route('admin.categories.destroy', $category));

        $response->assertRedirect(route('admin.categories.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_empty_category_can_be_deleted(): void
    {
        $category = Category::query()->create([
            'name' => 'Temporaire',
            'slug' => 'temporaire',
            'sort_order' => 8,
            'is_visible' => true,
        ]);

        $response = $this->actingAs($this->owner())->delete(route('admin.categories.destroy', $category));

        $response->assertRedirect(route('admin.categories.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_reader_cannot_modify_categories(): void
    {
        $reader = User::query()->create([
            'name' => 'Lecteur Test',
            'email' => 'lecteur@mixora.bj',
            'password' => 'Mixora2026!',
            'role' => \App\Enums\UserRole::Lecteur,
            'is_active' => true,
        ]);

        $category = Category::query()->where('slug', 'kids')->firstOrFail();

        $this->actingAs($reader)->post(route('admin.categories.store'), ['name' => 'Test'])->assertForbidden();
        $this->actingAs($reader)->put(route('admin.categories.update', $category), ['name' => 'Test'])->assertForbidden();
        $this->actingAs($reader)->delete(route('admin.categories.destroy', $category))->assertForbidden();
    }
}
