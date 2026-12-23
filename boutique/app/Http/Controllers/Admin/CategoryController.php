<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Support\ImageUpload;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::query()
            ->withCount('products')
            ->ordered()
            ->paginate(15);

        return view('admin.categories.index', [
            'categories' => $categories,
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', [
            'category' => new Category(['sort_order' => 0, 'is_visible' => true]),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $data = $request->categoryData();
        $data['slug'] = $this->uniqueSlug($data['name']);

        if ($request->hasFile('image')) {
            $data['image'] = ImageUpload::store($request->file('image'), 'categories');
        }

        Category::query()->create($data);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Le rayon « {$data['name']} » a été créé.");
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', [
            'category' => $category,
        ]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->categoryData();

        if ($request->hasFile('image')) {
            if ($category->image) {
                Storage::disk('public')->delete($category->image);
            }

            $data['image'] = ImageUpload::store($request->file('image'), 'categories');
        }

        $category->update($data);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Le rayon « {$category->name} » a été mis à jour.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return redirect()
                ->route('admin.categories.index')
                ->with('error', "Impossible de supprimer le rayon « {$category->name} » : il contient encore des produits.");
        }

        if ($category->image) {
            Storage::disk('public')->delete($category->image);
        }

        $name = $category->name;
        $category->delete();

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Le rayon « {$name} » a été supprimé.");
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'rayon';
        $slug = $base;
        $counter = 2;

        while (Category::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
